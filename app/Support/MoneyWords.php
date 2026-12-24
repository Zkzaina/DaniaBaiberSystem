<?php

namespace App\Support;

/**
 * An amount in Arabic words, as the receipt prints it (DOC-02, US-053): «خمسون ديناراً أردنياً فقط لا غير».
 * Ported from the prototype's BK.words and BK.moneyWords. Millions are added, in the same pattern as the thousands,
 * so every amount an amount field accepts (Money::parse, up to 999,999,999.999 د.أ) can be printed.
 */
final class MoneyWords
{
    private const ONES = [
        '', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة',
        'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر',
    ];

    private const TENS = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];

    private const HUNDREDS = ['', 'مئة', 'مئتان', 'ثلاثمئة', 'أربعمئة', 'خمسمئة', 'ستمئة', 'سبعمئة', 'ثمانمئة', 'تسعمئة'];

    /** unit => [one, two, 3 to 10, 11 and more] */
    private const UNITS = [
        1_000_000 => ['مليون', 'مليونان', ' ملايين', ' مليوناً'],
        1_000 => ['ألف', 'ألفان', ' آلاف', ' ألفاً'],
    ];

    /** 150250 (fils) → «مئة وخمسون ديناراً أردنياً ومئتان وخمسون فلساً فقط لا غير». */
    public static function of(int $fils): string
    {
        $dinars = intdiv($fils, 1000);
        $rest = $fils % 1000;
        $last = $dinars % 100;

        $words = match (true) {
            $dinars === 0 => '',
            $dinars === 1 => 'دينار أردني واحد',
            $dinars === 2 => 'ديناران أردنيان',
            $last >= 3 && $last <= 10 => self::number($dinars).' دنانير أردنية',
            $last >= 11 || $last === 0 => self::number($dinars).' ديناراً أردنياً',
            default => self::number($dinars).' دينار أردني',   // 101, 102, 201 …
        };
        if ($rest > 0) {
            $words .= ($words === '' ? '' : ' و').self::number($rest).' فلساً';
        }

        return $words.' فقط لا غير';
    }

    private static function number(int $n): string
    {
        $parts = [];
        foreach (self::UNITS as $unit => [$one, $two, $few, $many]) {
            $count = intdiv($n, $unit);
            $n %= $unit;
            if ($count > 0) {
                $parts[] = match (true) {
                    $count === 1 => $one,
                    $count === 2 => $two,
                    $count <= 10 => self::below1000($count).$few,
                    default => self::below1000($count).$many,
                };
            }
        }
        if ($n > 0) {
            $parts[] = self::below1000($n);
        }

        return implode(' و', $parts);
    }

    private static function below1000(int $n): string
    {
        $r = $n % 100;
        $two = $r < 20 ? self::ONES[$r] : ($r % 10 ? self::ONES[$r % 10].' و' : '').self::TENS[intdiv($r, 10)];

        return implode(' و', array_filter([self::HUNDREDS[intdiv($n, 100)], $two]));
    }
}
