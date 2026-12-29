<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CreditDirection;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a customer payment on a booking (BKG-10 #2, BR-086, BR-090): the payment, its revenue entry
 * «بانتظار التأكيد» (A-104; also for «رصيد العميل» until the team decides UC-02), the use of the customer's
 * credit, the booking's paid amount, and for a draft the confirmation (6.1.1). One transaction, with the
 * booking row locked (SELECT … FOR UPDATE) while the remaining amount is checked, so two payments at the same
 * moment cannot pass it.
 *
 * Rules that need the locked row throw a ValidationException on the field they belong to:
 * amount (E-102), method (E-103), box or paid_at (E-401), booking (E-124).
 */
final class PaymentRecorder
{
    public const CREDIT_NOTE = 'استخدام في الحجز {الرقم}';

    /** The kind named automatically (A-34): the first payment, the one that makes the remaining 0, or another. */
    public static function kindFor(Booking $b, int $amount, ?int $remaining = null): PaymentKind
    {
        $hasActive = $b->payments()
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))
            ->exists();
        if (! $hasActive) {
            return match ($b->type) {
                BookingType::Henna => PaymentKind::Henna,
                BookingType::Sale => PaymentKind::Sale,
                default => PaymentKind::Deposit,
            };
        }

        $remaining ??= BookingBalance::remaining($b);
        // a payment that settles the fines still owed is named «غرامة» (US-039 AC-1, A-34)
        if ($amount === $remaining && $remaining <= BookingFines::unpaid($b)) {
            return PaymentKind::Fine;
        }

        return $amount === $remaining ? PaymentKind::Completion : PaymentKind::Payment;
    }

    /**
     * The checks of a «نقاط الولاء» payment (US-084, BR-193, E-127 to E-129). Locks the customer row first, so the balance
     * read here is the one the deduction uses. Returns the points used and the points per dinar.
     *
     * @return array{0: int, 1: int}
     */
    private static function redeemPoints(Booking $b, int $amount): array
    {
        $customer = $b->customer_id ? Customer::query()->whereKey($b->customer_id)->lockForUpdate()->first() : null;
        if ($problem = LoyaltyPoints::problem($customer?->id, $amount)) {
            throw ValidationException::withMessages([$problem['field'] => msg($problem['code'], $problem['vars'])]);
        }

        $perJod = LoyaltyPoints::pointsPerJod();

        return [LoyaltyPoints::pointsFor($amount, $perJod), $perJod];
    }

    /** The customer's credit available now (BR-080): the sum of the credit book, never below 0. */
    public static function creditOf(?int $customerId): int
    {
        if (! $customerId) {
            return 0;
        }
        $sum = (int) CreditEntry::query()->where('customer_id', $customerId)
            ->selectRaw('COALESCE(SUM(CASE WHEN direction = ? THEN amount_fils ELSE -amount_fils END), 0) AS s', [CreditDirection::In->value])
            ->value('s');

        return max(0, $sum);
    }

    /**
     * @param  array{amount: int, method: PaymentMethod, branch_id: ?int, paid_at: CarbonImmutable, received_by: int, reference_no: ?string, note: ?string}  $data
     * @return array{0: BookingPayment, 1: bool} the payment, and whether the booking was confirmed by it
     */
    public static function record(int $bookingId, array $data, User $actor): array
    {
        return DB::transaction(function () use ($bookingId, $data, $actor) {
            $b = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            if ($b->status === BookingStatus::Cancelled) {   // cancelled while the payment window was open
                throw ValidationException::withMessages(['booking' => msg('E-904')]);
            }

            $wasDraft = $b->status === BookingStatus::Draft;
            if ($wasDraft && ($missing = BookingConfirmation::missing($b))) {
                throw ValidationException::withMessages(['booking' => msg('E-124', ['الحقول' => implode('، ', $missing)])]);
            }

            $amount = $data['amount'];
            $remaining = BookingBalance::remaining($b);
            if ($amount > $remaining) {
                throw ValidationException::withMessages(['amount' => msg('E-102', ['المتبقي' => Money::number($remaining)])]);
            }

            $method = $data['method'];
            if ($method === PaymentMethod::CustomerCredit) {
                // the customer row is locked first: two payments at the same moment cannot spend the same credit
                Customer::query()->whereKey((int) $b->customer_id)->lockForUpdate()->first();
                $credit = self::creditOf($b->customer_id);
                if (! $b->customer_id || $credit < $amount) {
                    throw ValidationException::withMessages(['method' => msg('E-103', ['الرصيد' => Money::number($credit)])]);
                }
            }

            // «نقاط الولاء» (US-084): the customer row is locked, then the amount, the minimum and the balance are checked
            $points = null;
            $perJod = null;
            if ($method === PaymentMethod::LoyaltyPoints) {
                [$points, $perJod] = self::redeemPoints($b, $amount);
            }

            // «رصيد العميل» is outside the boxes (FSD §6.8): no box is chosen, the booking's branch is stored.
            $branchId = $method->movesBox() ? (int) $data['branch_id'] : (int) $b->branch_id;
            if ($method->movesBox() && CashClosing::lockDay($branchId, $data['paid_at'])) {
                throw ValidationException::withMessages([
                    'paid_date' => msg('E-401', ['الفرع' => Branch::query()->whereKey($branchId)->value('name')]),
                ]);
            }

            $kind = $data['kind'] ?? self::kindFor($b, $amount, $remaining);

            $tx = Transaction::create([
                'number' => TransactionNumbers::next(),
                'direction' => TransactionDirection::In,
                'kind' => $kind->value,
                'method' => $method,
                'amount_fils' => $amount,
                'branch_id' => $branchId,
                'tx_at' => $data['paid_at'],
                'box_date' => $data['paid_at']->toDateString(),
                'booking_id' => $b->id,
                'status' => TransactionStatus::Pending,
                'created_by' => $actor->id,
            ]);

            $payment = BookingPayment::create([
                'booking_id' => $b->id,
                'branch_id' => $branchId,
                'kind' => $kind,
                'method' => $method,
                'amount_fils' => $amount,
                'paid_at' => $data['paid_at'],
                'received_by' => $data['received_by'],
                'transaction_id' => $tx->id,
                'points_used' => $points,
                'points_per_jod' => $perJod,
                'reference_no' => $data['reference_no'] ?: null,
                'note' => $data['note'] ?: null,
            ]);

            // the points leave the customer's book in this same transaction (team review): two payments cannot spend them twice
            if ($points !== null) {
                PointsEntry::create([
                    'customer_id' => $b->customer_id,
                    'kind' => PointsKind::Redeemed,
                    'points' => -$points,
                    'booking_id' => $b->id,
                    'payment_id' => $payment->id,
                    'transaction_id' => $tx->id,
                    'points_per_jod' => $perJod,
                    'note' => __('loyalty.used', ['number' => $b->number]),
                    'created_by' => $actor->id,
                ]);
            }

            if ($method === PaymentMethod::CustomerCredit) {
                CreditEntry::create([
                    'customer_id' => $b->customer_id,
                    'booking_id' => $b->id,
                    'direction' => CreditDirection::Out,
                    'amount_fils' => $amount,
                    'payment_id' => $payment->id,
                    'note' => strtr(self::CREDIT_NOTE, ['{الرقم}' => $b->number]),
                    'created_by' => $actor->id,
                ]);
            }

            BookingBalance::refresh($b);

            // «إنشاء دفعة» with every value, on the booking's «السجل» (BKG-10 audit)
            Audit::log(Audit::PAYMENT, $b, array_values(array_filter([
                Audit::row('النوع', null, $kind->label()),
                Audit::row('المبلغ', null, Money::format($amount)),
                Audit::row('طريقة الدفع', null, $method->label()),
                $method->movesBox() ? Audit::row('الصندوق', null, Branch::query()->whereKey($branchId)->value('name')) : null,
                Audit::row('تاريخ ووقت القبض', null, AmmanTime::dateTime($data['paid_at'])),
                Audit::row('المستلم', null, User::query()->whereKey($data['received_by'])->value('name')),
                $points !== null ? Audit::row('النقاط المستخدمة', null, (string) $points) : null,
                $payment->reference_no ? Audit::row('رقم المرجع', null, $payment->reference_no) : null,
                $payment->note ? Audit::row('ملاحظة', null, $payment->note) : null,
                Audit::row('رقم القيد', null, $tx->number),
            ])));

            if ($wasDraft) {
                BookingConfirmation::confirm($b, $actor);
            }

            return [$payment, $wasDraft];
        });
    }
}
