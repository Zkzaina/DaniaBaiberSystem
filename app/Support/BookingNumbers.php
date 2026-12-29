<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Booking numbers DB-YYYY-NNNN (A-15): one sequence for both branches that restarts each year. The year is the
 * creation year in Amman time (the FSD does not say whether creation or event year; US-030 review).
 *
 * The year's row of booking_number_counters is locked by YearCounter, so two saves at the same moment
 * never get the same number (never MAX()+1). Call inside the transaction that saves the booking: a failed save
 * rolls the counter back too. Soft-deleted drafts keep their numbers.
 */
final class BookingNumbers
{
    public static function next(?CarbonImmutable $at = null): string
    {
        $year = ($at ?? CarbonImmutable::now(AmmanTime::ZONE))->setTimezone(AmmanTime::ZONE)->year;

        return sprintf('DB-%d-%04d', $year, YearCounter::next('booking_number_counters', $year));
    }
}
