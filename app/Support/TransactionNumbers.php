<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Revenue and expense entry numbers (FSD §10 transactions.number), RV-YYYY-NNNNN as the prototype's «RV-»
 * numbers with the year of creation in Amman. The year's counter row is locked by YearCounter, as
 * BookingNumbers does. Call inside the transaction that saves the entry.
 */
final class TransactionNumbers
{
    public static function next(?CarbonImmutable $at = null, string $prefix = 'RV'): string
    {
        $year = ($at ?? CarbonImmutable::now(AmmanTime::ZONE))->setTimezone(AmmanTime::ZONE)->year;

        return sprintf('%s-%d-%05d', $prefix, $year, YearCounter::next('transaction_number_counters', $year));
    }
}
