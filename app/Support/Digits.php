<?php

namespace App\Support;

/** Phones with an Arabic keyboard may type ٠١٢٣…; the system works with 0-9 (FSD §7.3). */
final class Digits
{
    /** A quantity typed in a form, 1 to 999999, or null (E-008). The upper limit keeps a wrong number, such as a phone, out. */
    public static function quantity(?string $input): ?int
    {
        $s = trim(self::latin((string) $input));

        return preg_match('/^0*[1-9]\d{0,5}$/', $s) ? (int) $s : null;
    }

    public static function latin(string $s): string
    {
        return strtr($s, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }
}
