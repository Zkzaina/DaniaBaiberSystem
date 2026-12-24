<?php

namespace App\Support;

/**
 * Arabic text as the search compares it (GEN-01, BR-101), the same as the prototype's U.norm:
 * no diacritics or tatweel, أ/إ/آ → ا, ة → ه, ى → ي, lower case, and no spaces inside numbers.
 * MySQL does not treat these letters as equal, so the search columns store the same form (sqlExpression).
 */
final class ArabicText
{
    /** Letters folded to one form; diacritics (U+064B…U+0652) and tatweel (U+0640) are dropped. */
    private const FOLD = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي'];

    public static function normalize(?string $text): string
    {
        $text = mb_strtolower((string) $text);
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $text);
        $text = strtr($text, self::FOLD);
        $text = preg_replace('/(\d)\s+(?=\d)/u', '$1', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** The digits of a phone search, without a leading 0, so «079 123 4567» finds 962791234567. */
    public static function digits(string $text): string
    {
        return preg_replace('/^0/', '', preg_replace('/\D/', '', $text));
    }

    /** The same folding as normalize(), as a MySQL expression for a stored generated column. */
    public static function sqlExpression(string $column): string
    {
        $sql = "lower(`{$column}`)";
        foreach (array_merge(self::FOLD, self::dropped()) as $from => $to) {
            $sql = "replace({$sql}, '{$from}', '{$to}')";
        }

        return $sql;
    }

    /** A LIKE pattern that finds the text anywhere, with % and _ taken literally. */
    public static function contains(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }

    private static function dropped(): array
    {
        $chars = ['ـ'];
        for ($c = 0x064B; $c <= 0x0652; $c++) {
            $chars[] = mb_chr($c);
        }

        return array_fill_keys($chars, '');
    }
}
