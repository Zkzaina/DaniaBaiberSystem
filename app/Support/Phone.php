<?php

namespace App\Support;

/**
 * Phone numbers (FSD CMP-08, ASSUMPTION A-19). Accepted: a Jordanian mobile as 07XXXXXXXX,
 * 7XXXXXXXX, +9627XXXXXXXX or 009627XXXXXXXX, or an international number starting with +
 * (8 to 15 digits). Stored in international form without + (962791234567).
 */
final class Phone
{
    /** The stored form (962791234567), or null when the number is not valid. */
    public static function parse(?string $input): ?string
    {
        $s = preg_replace('/[\s\-()]/u', '', Digits::latin(trim((string) $input)));

        return match (true) {
            (bool) preg_match('/^07\d{8}$/', $s) => '962'.substr($s, 1),
            (bool) preg_match('/^7\d{8}$/', $s) => '962'.$s,
            (bool) preg_match('/^\+9627\d{8}$/', $s) => substr($s, 1),
            (bool) preg_match('/^009627\d{8}$/', $s) => substr($s, 2),
            (bool) preg_match('/^\+\d{8,15}$/', $s) => substr($s, 1),
            default => null,
        };
    }

    /** 962791234567 → «079 123 4567»; any other country → «+…». */
    public static function format(?string $stored): string
    {
        if (! $stored) {
            return '';
        }

        if (preg_match('/^9627\d{8}$/', $stored)) {
            $local = '0'.substr($stored, 3);

            return substr($local, 0, 3).' '.substr($local, 3, 3).' '.substr($local, 6);
        }

        return '+'.$stored;
    }

    /** Opens the call in the phone («اتصال»). */
    public static function telHref(string $stored): string
    {
        return 'tel:+'.$stored;
    }

    /** Opens a WhatsApp chat with the number («واتساب»). */
    public static function whatsappHref(string $stored): string
    {
        return 'https://wa.me/'.$stored;
    }
}
