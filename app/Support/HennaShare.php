<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\User;

/**
 * The henna share (BR-151, A-31) of a staff member for one day: the henna bookings she created with that event date,
 * not cancelled. At or above SET-07 henna_threshold (31 د.أ) she gets henna_rate (30%) of the whole day's total, else 0.
 * The share is recalculated at once on every save, edit and cancellation of a henna booking (FSD §1 timing table, review
 * change), never by a scheduled job. It is stored as one commissions row per staff member per day (kind henna, no booking).
 */
final class HennaShare
{
    /** The day's total of her henna bookings that count (not cancelled, not deleted), in fils. */
    public static function total(int $userId, string $day): int
    {
        return (int) Booking::query()
            ->where('type', BookingType::Henna->value)
            ->where('created_by', $userId)
            ->whereDate('event_date', $day)
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->sum('final_price_fils');
    }

    /** The share of a day's total, in fils (rounded to the nearest fil): 0 below the threshold. */
    public static function share(int $total): int
    {
        $threshold = Settings::int('henna_threshold');
        if ($total < $threshold) {
            return 0;
        }

        return intdiv($total * Settings::int('henna_rate') + 5000, 10000);
    }

    /**
     * One henna save at a time for each staff member: two at the same moment would each miss the other's booking and write
     * two lines for the day. Call it first in the transaction, before the booking is written.
     */
    public static function lock(int $userId): void
    {
        User::query()->whereKey($userId)->lockForUpdate()->first(['id']);
    }

    /**
     * Recalculates and stores the share of one staff member for one day. Call inside the transaction that changes a booking.
     * A change is written to the audit trail with the previous and new amounts.
     */
    public static function refresh(int $userId, string $day): void
    {
        self::lock($userId);
        $total = self::total($userId, $day);
        $share = self::share($total);
        $rate = Settings::int('henna_rate');

        $row = Commission::query()->where('user_id', $userId)->where('kind', CommissionKind::Henna->value)
            ->whereDate('source_date', $day)->whereNull('booking_id')->lockForUpdate()->first();

        if ($row === null) {
            if ($total === 0) {
                return;   // nothing to record for a day with no henna
            }
            Commission::create([
                'user_id' => $userId,
                // a day of a month already paid shows in the month still open (A-90)
                'month' => Commissions::isPaid($userId, substr($day, 0, 7)) ? Commissions::openMonth($userId) : substr($day, 0, 7),
                'kind' => CommissionKind::Henna,
                'booking_id' => null,
                'source_date' => $day,
                'base_fils' => $total,
                'rate' => $rate,
                'amount_fils' => $share,
            ]);

            return;
        }

        // a paid month stays as it was paid: the difference is an adjustment in the month still open (A-90)
        if (Commissions::isPaid($userId, (string) $row->month)) {
            $sums = Commission::query()->where('user_id', $userId)->where('kind', CommissionKind::Adjustment->value)
                ->whereNull('booking_id')->whereDate('source_date', $day)
                ->selectRaw('COALESCE(SUM(amount_fils), 0) AS amount, COALESCE(SUM(base_fils), 0) AS base')->toBase()->first();
            $was = (int) $row->amount_fils + (int) $sums->amount;
            if ($was !== $share) {
                $line = Commission::create([
                    'user_id' => $userId, 'month' => Commissions::openMonth($userId), 'kind' => CommissionKind::Adjustment, 'booking_id' => null,
                    'source_date' => $day, 'base_fils' => $total - (int) $row->base_fils - (int) $sums->base, 'rate' => $rate, 'amount_fils' => $share - $was,
                ]);
                Audit::log(Audit::UPDATE, $line, [Audit::row('نسبة الحنة', Money::number($was), Money::number($share))]);
            }

            return;
        }

        if ((int) $row->amount_fils === $share && (int) $row->base_fils === $total) {
            return;
        }

        $before = (int) $row->amount_fils;
        $row->update(['base_fils' => $total, 'rate' => $rate, 'amount_fils' => $share]);
        Audit::log(Audit::UPDATE, $row, [
            Audit::row('نسبة الحنة', Money::number($before), Money::number($share)),
        ]);
    }
}
