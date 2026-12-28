<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\FineCollection;
use App\Enums\FineStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingFine;
use App\Models\BookingPayment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * US-039 · the fines of a booking (BKG-12, BKG-07 #40–#41; BR-082, BR-084, A-42, A-49, A-50, A-55).
 *
 * - A fine counts in the total due while it is active (BookingBalance::activeFines) and in the profit (BookingProfit).
 * - «قُبضت الآن» records its payment at once, named «غرامة»; «خصم من التأمين» is paid from the held deposit (kind «غرامة»,
 *   method from_security, no box) and its entry is confirmed at once; «تُقبض لاحقاً» only raises the remaining.
 * - A fine is never edited (A-55). It is cancelled with a reason (C-111) and added again. A fine whose entry is confirmed
 *   cannot be cancelled (E-121, A-50); a pending entry is cancelled with it.
 */
final class BookingFines
{
    /** The fines of the booking that no «غرامة» payment has covered yet (the remaining that a fine payment would settle). */
    public static function unpaid(Booking $b): int
    {
        $paid = (int) BookingPayment::query()->where('booking_id', $b->id)->where('kind', PaymentKind::Fine->value)
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))
            ->sum('amount_fils');

        return max(0, BookingBalance::activeFines($b) - $paid);
    }

    /**
     * BKG-12 «حفظ»: adds the fine and, for «قُبضت الآن» or «خصم من التأمين», its payment. Refused (Refusal) on a draft or a
     * cancelled booking (E-118), an amount not above 0 (E-003) and a deduction above the deposit left (E-114). A payment
     * refused by PaymentRecorder (E-102, E-103, E-401) is a ValidationException and rolls the fine back with it.
     *
     * @param  array{violation_type_id: int, amount: int, note: ?string, collection: FineCollection, method: ?PaymentMethod, branch_id: ?int}  $data
     */
    public static function add(Booking $b, array $data, User $by): BookingFine
    {
        $fresh = Booking::query()->lockForUpdate()->find($b->id);
        if ($fresh === null) {
            throw new Refusal(['E-904', []]);
        }
        if (in_array($fresh->status, [BookingStatus::Draft, BookingStatus::Cancelled], true)) {
            throw new Refusal(['E-118', []]);
        }
        $amount = (int) $data['amount'];
        if ($amount <= 0) {
            throw new Refusal(['E-003', []]);
        }
        $collection = $data['collection'];
        if ($collection === FineCollection::FromSecurity) {
            $deposit = SecurityDeposits::current($fresh);
            $left = $deposit ? SecurityDeposits::available($deposit) : 0;
            if ($amount > $left) {
                throw new Refusal(['E-114', ['المتاح' => Money::number($left)]]);
            }
        }

        $fine = BookingFine::create([
            'booking_id' => $fresh->id,
            'violation_type_id' => $data['violation_type_id'],
            'amount_fils' => $amount,
            'note' => $data['note'] ?: null,
            'collection' => $collection,
            'status' => FineStatus::Active,
            'created_by' => $by->id,
        ]);
        BookingBalance::refresh($fresh);

        $rows = [
            Audit::row('النوع', null, $fine->violationType?->name ?? (string) $data['violation_type_id']),
            Audit::row('المبلغ', null, Money::format($amount)),
            Audit::row('طريقة التحصيل', null, $collection->label()),
        ];
        if ($collection !== FineCollection::Later) {
            $method = $collection === FineCollection::FromSecurity ? PaymentMethod::FromSecurity : $data['method'];
            [$payment] = PaymentRecorder::record($fresh->id, [
                'amount' => $amount,
                'method' => $method,
                'branch_id' => $method->movesBox() ? (int) $data['branch_id'] : $fresh->branch_id,   // outside the boxes: the booking's branch
                'paid_at' => CarbonImmutable::now(AmmanTime::ZONE),
                'received_by' => $by->id,
                'reference_no' => null,
                'note' => $fine->note,
                'kind' => PaymentKind::Fine,
            ], $by);
            if ($collection === FineCollection::FromSecurity) {
                // taken from the deposit: confirmed at once, with no box (BKG-12 action #1)
                $payment->transaction->update(['status' => TransactionStatus::Confirmed, 'confirmed_by' => $by->id, 'confirmed_at' => now()]);
            }
            $fine->update(['payment_id' => $payment->id]);
            $rows[] = Audit::row('رقم القيد', null, $payment->transaction->number);
        }

        Audit::log('fine_create', $fresh, $rows, $by);

        return $fine;
    }

    /** A fine can be cancelled while its entry is not confirmed (A-50); the list shows the button only then. */
    public static function cancellable(BookingFine $f): bool
    {
        return $f->payment?->transaction?->status !== TransactionStatus::Confirmed;
    }

    /**
     * BKG-07 #41 «إلغاء الغرامة» (C-111, A-50): refused with E-121 when its entry is confirmed; a pending entry is cancelled
     * with the fine. The reason is required (E-001). Refused with E-904 when the fine is not active any more.
     */
    public static function cancel(BookingFine $f, string $reason, User $by): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new Refusal(['E-001', []]);
        }

        DB::transaction(function () use ($f, $reason, $by) {
            $fine = BookingFine::query()->find($f->id);
            $b = $fine ? Booking::query()->lockForUpdate()->find($fine->booking_id) : null;
            $fine = $fine ? BookingFine::query()->lockForUpdate()->find($fine->id) : null;
            if ($fine === null || $b === null || $fine->status !== FineStatus::Active) {
                throw new Refusal(['E-904', []]);
            }

            $tx = $fine->payment?->transaction;
            if ($tx && $tx->status === TransactionStatus::Confirmed) {
                throw new Refusal(['E-121', []]);
            }
            if ($tx && $tx->status === TransactionStatus::Pending) {
                $refusal = RevenueEntries::cancel($tx->id, $reason, $by);
                if ($refusal !== null) {
                    throw new Refusal($refusal);
                }
            }

            $fine->update(['status' => FineStatus::Cancelled, 'cancel_reason' => $reason, 'cancelled_by' => $by->id, 'cancelled_at' => now()]);
            BookingBalance::refresh($b);
            $difference = BookingDifference::rows($b);   // a fine already paid with another payment: its money is hers again
            BookingDifference::move($b, $by);
            Audit::log('fine_cancel', $b, [
                Audit::row('الغرامة', FineStatus::Active->label(), FineStatus::Cancelled->label()),
                Audit::row('المبلغ', null, Money::format((int) $fine->amount_fils)),
                Audit::row('سبب الإلغاء', null, $reason),
                ...$difference,
            ], $by);
        });
    }
}
