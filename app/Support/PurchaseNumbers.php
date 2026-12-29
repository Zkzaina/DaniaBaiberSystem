<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Purchase order numbers PO-YYYY-NNNN (A-80; the shipment has the same number), with the year of creation in
 * Amman. The year's counter row is locked by YearCounter, as BookingNumbers does, so two users never
 * get the same number (US-033 review). Call inside the transaction that saves the order.
 */
final class PurchaseNumbers
{
    public static function next(?CarbonImmutable $at = null): string
    {
        $year = ($at ?? CarbonImmutable::now(AmmanTime::ZONE))->setTimezone(AmmanTime::ZONE)->year;

        return sprintf('PO-%d-%04d', $year, YearCounter::next('purchase_number_counters', $year));
    }
}
