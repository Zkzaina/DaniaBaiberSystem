<?php

namespace App\Support;

/**
 * Amounts in Jordanian dinars (FSD §7.3, CMP-07). Every amount is stored as whole fils
 * (1 د.أ = 1000 fils, ERD T-02), so no floating-point number ever holds money.
 */
final class Money
{
    public const UNIT = 'د.أ';

    /** Largest amount accepted from a field: 999,999,999.999 د.أ. */
    private const MAX_DINARS_DIGITS = 9;

    /**
     * What the user typed («1500.5», «1,500.500») as fils, or null when it is not
     * an amount with at most three decimals. Arabic-Indic digits are read as 0-9.
     */
    public static function parse(?string $input): ?int
    {
        $v = str_replace([',', '٬', ' '], '', Digits::latin(trim((string) $input)));
        $v = str_replace('٫', '.', $v);

        if (! preg_match('/^(\d{1,'.self::MAX_DINARS_DIGITS.'})(?:\.(\d{1,3}))?$/', $v, $m)) {
            return null;
        }

        return (int) $m[1] * 1000 + (int) str_pad($m[2] ?? '', 3, '0');
    }

    /** 1500500 → «1,500.500 د.أ»; 150000 → «150 د.أ» (three decimals only when there are fils). */
    public static function format(int $fils): string
    {
        return self::number($fils).' '.self::UNIT;
    }

    /** The number alone, without «د.أ»: «1,500.500». A minus sign (−) marks a negative amount. */
    public static function number(int $fils): string
    {
        $sign = $fils < 0 ? '−' : '';
        $fils = abs($fils);
        $dinars = intdiv($fils, 1000);
        $rest = $fils % 1000;

        return $sign.number_format($dinars).($rest ? '.'.str_pad((string) $rest, 3, '0', STR_PAD_LEFT) : '');
    }

    /** The value to put back in an amount field when editing: 1500500 → «1500.5». */
    public static function forInput(?int $fils): string
    {
        if ($fils === null) {
            return '';
        }

        $rest = $fils % 1000;

        return intdiv($fils, 1000).($rest ? '.'.rtrim(str_pad((string) $rest, 3, '0', STR_PAD_LEFT), '0') : '');
    }
}
