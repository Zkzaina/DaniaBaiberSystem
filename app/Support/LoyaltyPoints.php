<?php

namespace App\Support;

use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;

/**
 * Loyalty points earned when a payment is confirmed (US-083; BR-190 to BR-194, A-103, A-107, A-108). RevenueEntries
 * calls confirmed() for every confirmed entry (FIN-01 #5 and #7), inside its transaction.
 *
 * A booking's points are floor(its confirmed qualifying payments in fils ÷ the earn amount in fils). Each confirmation
 * adds only the difference from the points the booking already earned (by any customer), and only when it is positive
 * (A-103, A-109). The difference goes to the booking's current customer (A-107). A payment that is cancelled gives no
 * points back here: reversals are US-086-a.
 */
final class LoyaltyPoints
{
    /** The payment kinds that earn: deposit, payment and top-up («عربون»، «دفعة»، «تكملة», team review). */
    public const EARNING_KINDS = [PaymentKind::Deposit, PaymentKind::Payment, PaymentKind::Completion];

    /** The methods that earn: cash, CliQ and bank transfer. Credit, points, security, opening and fines never earn. */
    public const EARNING_METHODS = [PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank];

    /**
     * The audit rows of the points this confirmation earned (none when it earns nothing).
     *
     * @return list<array{0: string, 1: ?string, 2: ?string}>
     */
    public static function confirmed(Transaction $tx, User $by): array
    {
        $payment = $tx->payment;   // the booking_payments row of this entry; null for a security, a fine of a later date, a standalone entry
        if ($payment === null || ! self::earns($payment)) {
            return [];
        }

        $booking = Booking::query()->whereKey($payment->booking_id)->lockForUpdate()->first();
        if ($booking === null || $booking->customer_id === null) {   // BR-190: a booking with no customer earns nothing
            return [];
        }
        Customer::query()->whereKey($booking->customer_id)->lockForUpdate()->first();

        $earnFils = Settings::int('points_earn_amount');
        if ($earnFils <= 0) {
            return [];
        }

        $target = intdiv(self::qualifyingFils($booking->id), $earnFils);
        $already = (int) PointsEntry::query()
            ->where('booking_id', $booking->id)->where('kind', PointsKind::Earned->value)->sum('points');
        $new = $target - $already;
        if ($new <= 0) {
            return [];
        }

        PointsEntry::create([
            'customer_id' => $booking->customer_id,
            'kind' => PointsKind::Earned,
            'points' => $new,
            'booking_id' => $booking->id,
            'payment_id' => $payment->id,
            'transaction_id' => $tx->id,
            'earn_amount_fils' => $earnFils,
            'points_per_jod' => Settings::int('points_per_jod'),
            'note' => __('loyalty.earned', ['number' => $booking->number]),
            'created_by' => $by->id,
        ]);

        return [Audit::row('نقاط الولاء', null, '+'.$new)];
    }

    /** Whether this booking payment is one that earns (kind, method and a booking). */
    public static function earns(BookingPayment $payment): bool
    {
        return $payment->booking_id !== null
            && in_array($payment->kind, self::EARNING_KINDS, true)
            && in_array($payment->method, self::EARNING_METHODS, true);
    }

    /** The confirmed qualifying payments of a booking, in fils (A-103: the booking total, not each payment). */
    public static function qualifyingFils(int $bookingId): int
    {
        return (int) BookingPayment::query()
            ->where('booking_id', $bookingId)
            ->whereIn('kind', array_map(fn (PaymentKind $k) => $k->value, self::EARNING_KINDS))
            ->whereIn('method', array_map(fn (PaymentMethod $m) => $m->value, self::EARNING_METHODS))
            ->whereHas('transaction', fn ($q) => $q->where('status', TransactionStatus::Confirmed->value))
            ->sum('amount_fils');
    }
}
