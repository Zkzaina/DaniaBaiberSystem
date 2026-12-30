<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Dates and times as the system shows and reads them (FSD §7.3, CMP-09): Gregorian calendar
 * with the month names used in Jordan, week starting Saturday, dd/mm/yyyy, 12-hour time
 * (ص/م) in 15-minute steps, everything in Amman time.
 */
final class AmmanTime
{
    public const ZONE = 'Asia/Amman';

    public const MONTHS = ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];

    /** A day from a page address («2026-12-29») when it is a real day, else null: «2026-13-45» opens the page with its default. */
    public static function ymd(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : null;
    }

    /** Indexed by PHP's day of week (0 = Sunday). */
    public const DAYS = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    /** Calendar columns: the week starts on Saturday. */
    public const WEEK = ['السبت', 'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'];

    /** «26/12/2026» → the date at midnight in Amman, or null when it is not a real date (E-005). */
    public static function parseDate(?string $input): ?CarbonImmutable
    {
        if (! preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', Digits::latin(trim((string) $input)), $m)) {
            return null;
        }

        [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];

        return checkdate($mo, $d, $y) ? CarbonImmutable::create($y, $mo, $d, 0, 0, 0, self::ZONE) : null;
    }

    /** «26/12/2026» */
    public static function date(\DateTimeInterface $d): string
    {
        return CarbonImmutable::instance($d)->setTimezone(self::ZONE)->format('d/m/Y');
    }

    /** «26/12/2026 7:30 م», in Amman time. */
    public static function dateTime(\DateTimeInterface $d): string
    {
        $a = CarbonImmutable::instance($d)->setTimezone(self::ZONE);

        return $a->format('d/m/Y').' '.self::time($a->format('H:i'));
    }

    /** «السبت 26/12/2026», where the day name is needed. */
    public static function dayLabel(\DateTimeInterface $d): string
    {
        $d = CarbonImmutable::instance($d)->setTimezone(self::ZONE);

        return self::DAYS[$d->dayOfWeek].' '.$d->format('d/m/Y');
    }

    /** «كانون الأول 2026», the title of a month in the calendar. */
    public static function monthTitle(\DateTimeInterface $d): string
    {
        $d = CarbonImmutable::instance($d)->setTimezone(self::ZONE);

        return self::MONTHS[$d->month - 1].' '.$d->year;
    }

    /**
     * What the user typed as a time («7:30 م», «7 م», «19:30») in 24-hour form «19:30»,
     * or null when it is not a time (E-006). Any minute may be typed; the list offers 15-minute steps.
     */
    public static function parseTime(?string $input): ?string
    {
        $s = trim(Digits::latin((string) $input));

        if (! preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(ص|م)?$/u', $s, $m)) {
            return null;
        }

        $h = (int) $m[1];
        $min = (int) ($m[2] ?? 0);
        $half = $m[3] ?? '';

        if ($min > 59) {
            return null;
        }

        if ($half !== '') {
            if ($h < 1 || $h > 12) {
                return null;
            }
            $h = $h % 12 + ($half === 'م' ? 12 : 0);
        } elseif ($h > 23) {
            return null;
        }

        return sprintf('%02d:%02d', $h, $min);
    }

    /**
     * A moment from what the user typed in the date and time fields (CMP-09): the Amman day and the time on it,
     * or null when either is not valid. Use parseDate() and parseTime() to tell which one is wrong (E-005, E-006).
     */
    public static function parseMoment(?string $date, ?string $time): ?CarbonImmutable
    {
        $day = self::parseDate($date);
        $hhmm = self::parseTime($time);
        if (! $day || ! $hhmm) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d H:i', $day->toDateString().' '.$hhmm, self::ZONE);
    }

    /** «19:30» → «7:30 م», «00:15» → «12:15 ص». */
    public static function time(string $hhmm): string
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return ($h % 12 ?: 12).':'.sprintf('%02d', $m).' '.($h >= 12 ? 'م' : 'ص');
    }

    /** The choices of a time field: every 15 minutes of the day, «12:00 ص» to «11:45 م». */
    public static function timeSteps(): array
    {
        $out = [];
        for ($i = 0; $i < 24 * 60; $i += 15) {
            $out[] = self::time(sprintf('%02d:%02d', intdiv($i, 60), $i % 60));
        }

        return $out;
    }

    /**
     * An end time not after its start: the screen asks C-004 «هل تنتهي المناسبة بعد منتصف الليل؟»
     * (CMP-09, ASSUMPTION A-22). The prototype asks for equal times too. «نعم، في اليوم التالي»
     * sets $endsNextDay for checkEnd(); «تعديل الوقت» leaves E-007 on the end field.
     */
    public static function asksNextDay(string $start, string $end): bool
    {
        return $end <= $start;
    }

    /**
     * On saving: 'E-007' when the end is not after the start and the user did not say the event
     * ends the next day, otherwise null. Times are «HH:MM» from parseTime().
     */
    public static function checkEnd(string $start, string $end, bool $endsNextDay = false): ?string
    {
        return $end > $start || $endsNextDay ? null : 'E-007';
    }

    /** «منذ 5 دقائق» (NTF-01), as the prototype counts: minutes, then hours, then days. */
    public static function ago(\DateTimeInterface $at): string
    {
        $m = (int) round((time() - $at->getTimestamp()) / 60);
        if ($m < 1) {
            return 'الآن';
        }
        if ($m < 60) {
            return $m === 1 ? 'منذ دقيقة' : 'منذ '.$m.' '.($m <= 10 ? 'دقائق' : 'دقيقة');
        }
        $h = (int) round($m / 60);
        if ($h < 24) {
            return $h === 1 ? 'منذ ساعة' : 'منذ '.$h.' '.($h <= 10 ? 'ساعات' : 'ساعة');
        }
        $d = (int) round($h / 24);

        return $d === 1 ? 'منذ يوم' : 'منذ '.$d.' '.($d <= 10 ? 'أيام' : 'يوماً');
    }
}
