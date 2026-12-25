<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Revenue and expense entry numbers (FSD §10 transactions.number), RV-YYYY-NNNNN as the prototype's «RV-»
 * numbers with the year of creation in Amman. The year's counter row is locked with SELECT … FOR UPDATE, as
 * BookingNumbers does. Call inside the transaction that saves the entry.
 */
final class TransactionNumbers
{
    public static function next(?CarbonImmutable $at = null, string $prefix = 'RV'): string
    {
        $year = ($at ?? CarbonImmutable::now(AmmanTime::ZONE))->setTimezone(AmmanTime::ZONE)->year;

        return DB::transaction(function () use ($year, $prefix) {
            DB::table('transaction_number_counters')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            $last = (int) DB::table('transaction_number_counters')->where('year', $year)->lockForUpdate()->value('last_number');
            DB::table('transaction_number_counters')->where('year', $year)->update(['last_number' => $last + 1]);

            return sprintf('%s-%d-%05d', $prefix, $year, $last + 1);
        });
    }
}
