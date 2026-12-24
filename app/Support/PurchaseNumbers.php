<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Purchase order numbers PO-YYYY-NNNN (A-80; the shipment has the same number), with the year of creation in
 * Amman. The year's counter row is locked with SELECT … FOR UPDATE, as BookingNumbers does, so two users never
 * get the same number (US-033 review). Call inside the transaction that saves the order.
 */
final class PurchaseNumbers
{
    public static function next(?CarbonImmutable $at = null): string
    {
        $year = ($at ?? CarbonImmutable::now(AmmanTime::ZONE))->setTimezone(AmmanTime::ZONE)->year;

        return DB::transaction(function () use ($year) {
            DB::table('purchase_number_counters')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            $last = (int) DB::table('purchase_number_counters')->where('year', $year)->lockForUpdate()->value('last_number');
            DB::table('purchase_number_counters')->where('year', $year)->update(['last_number' => $last + 1]);

            return sprintf('PO-%d-%04d', $year, $last + 1);
        });
    }
}
