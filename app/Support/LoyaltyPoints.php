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

    /** The points the customer has now: the sum of the points book (BR-195). Never negative. */
    public static function balanceOf(?int $customerId): int
    {
        if (! $customerId) {
            return 0;
        }

        return max(0, (int) PointsEntry::query()->where('customer_id', $customerId)->sum('points'));
    }

    /** Points worth 1 د.أ (SET-07 points_per_jod, BR-193). */
    public static function pointsPerJod(): int
    {
        return max(1, Settings::int('points_per_jod'));
    }

    /** The fewest points one payment may use (SET-07 points_min_redeem, BR-193). */
    public static function minRedeem(): int
    {
        return max(1, Settings::int('points_min_redeem'));
    }

    /** The points for an amount in fils, or null when they are not a whole number of points (E-129, no floats). */
    public static function pointsFor(int $fils, int $perJod): ?int
    {
        $raw = $fils * $perJod;

        return $raw % 1000 === 0 ? intdiv($raw, 1000) : null;
    }

    /** The value in fils of a points balance, rounded down to the fil. */
    public static function valueFils(int $points, int $perJod): int
    {
        return intdiv($points * 1000, $perJod);
    }

    /** Whether «نقاط الولاء» is offered: the booking has a customer whose balance reaches the minimum (A-106). */
    public static function offered(?int $customerId): bool
    {
        return $customerId !== null && self::balanceOf($customerId) >= self::minRedeem();
    }

    /**
     * Why a «نقاط الولاء» payment of this amount cannot be taken, or null when it can (US-084, BR-193): the field it
     * belongs to, and the message code with its values. It reads the balance as it is now; the recorder reads it under
     * the customer's row lock, so the check it makes is the one the deduction uses.
     *
     * @return array{field: string, code: string, vars: array<string, string|int>}|null
     */
    public static function problem(?int $customerId, int $fils): ?array
    {
        $perJod = self::pointsPerJod();
        if ($customerId === null) {
            return ['field' => 'method', 'code' => 'E-128', 'vars' => ['الرصيد' => 0, 'القيمة' => Money::number(0)]];
        }

        $balance = self::balanceOf($customerId);
        $points = self::pointsFor($fils, $perJod);
        if ($points === null) {
            return ['field' => 'amount', 'code' => 'E-129', 'vars' => ['قيمة_النقطة' => Money::number((int) round(1000 / $perJod))]];
        }

        $min = self::minRedeem();
        if ($points < $min) {
            return ['field' => 'amount', 'code' => 'E-127', 'vars' => ['الحد' => $min, 'الرصيد' => $balance]];
        }

        if ($points > $balance) {
            return ['field' => 'method', 'code' => 'E-128', 'vars' => [
                'الرصيد' => $balance,
                'القيمة' => Money::number(self::valueFils($balance, $perJod)),
            ]];
        }

        return null;
    }

    /** The balance as it is, negative included: CUS-03 and CMP-10 show it (BR-197). balanceOf() never goes below 0. */
    public static function signedBalanceOf(?int $customerId): int
    {
        if (! $customerId) {
            return 0;
        }

        return (int) PointsEntry::query()->where('customer_id', $customerId)->sum('points');
    }

    /**
     * The signed balances of several customers at once (CMP-10 results): customer id => points.
     *
     * @param  list<int>  $customerIds
     * @return array<int, int>
     */
    public static function signedBalances(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return PointsEntry::query()->whereIn('customer_id', $customerIds)->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(points) AS total')
            ->pluck('total', 'customer_id')->map(fn ($v) => (int) $v)->all();
    }

    /** A signed number of points with a real minus sign (NFR-14): 52, −5. */
    public static function signedNumber(int $points): string
    {
        return ($points < 0 ? '−' : '').number_format(abs($points));
    }

    /** The figure as the screens show it: «52 نقطة = 5.200 د.أ», «−5 نقطة = −0.500 د.أ». */
    public static function figure(int $points): string
    {
        return self::signedNumber($points).' نقطة = '.Money::format(self::valueFils($points, self::pointsPerJod()));
    }

    /** The label with the balance, as the prototype shows it: «نقاط الولاء (52 نقطة = 5.200 د.أ)». */
    public static function methodLabel(int $customerId): string
    {
        $balance = self::balanceOf($customerId);

        return PaymentMethod::LoyaltyPoints->label().' ('.$balance.' نقطة = '.Money::format(self::valueFils($balance, self::pointsPerJod())).')';
    }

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
        $new = $target - self::heldBy($booking->id);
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

    /** The points a booking earned and still holds: earned, less what its cancelled payments took back (US-086-a). */
    public static function heldBy(int $bookingId): int
    {
        return (int) PointsEntry::query()->where('booking_id', $bookingId)
            ->whereIn('kind', [PointsKind::Earned->value, PointsKind::Deducted->value])->sum('points');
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
