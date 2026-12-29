<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The next number of a year's counter row (bookings, entries, purchase orders). The UPDATE comes first and locks the row
 * until the caller's transaction ends. An INSERT IGNORE on a row that exists takes a shared lock before it, and two users
 * saving at the same moment then stop each other (MySQL deadlock 1213, E-900): it runs only for the first number of a year.
 */
final class YearCounter
{
    public static function next(string $table, int $year): int
    {
        return DB::transaction(function () use ($table, $year) {
            $up = fn () => DB::table($table)->where('year', $year)->update(['last_number' => DB::raw('last_number + 1')]);
            if ($up() === 0) {
                DB::table($table)->insertOrIgnore(['year' => $year, 'last_number' => 0]);
                $up();
            }

            return (int) DB::table($table)->where('year', $year)->value('last_number');
        });
    }
}
