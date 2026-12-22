<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Search that ignores the hamza forms (أ، إ، آ ← ا), ة/ه, ى/ي, tashkeel and tatweel (FSD CMP-02).
 * Both sides are folded: the typed text in PHP, the column in SQL.
 * A number of 3 digits or more also matches phone numbers stored as 962791234567 («0791» finds them).
 */
final class ArabicSearch
{
    /** Pairs replaced on both sides, in this order. */
    private const FOLD = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي',
        'ـ' => '', 'ً' => '', 'ٌ' => '', 'ٍ' => '', 'َ' => '', 'ُ' => '', 'ِ' => '', 'ّ' => '', 'ْ' => '',
    ];

    /** Search starts from 2 characters (CMP-02). */
    public const MIN_LENGTH = 2;

    public static function fold(string $text): string
    {
        return trim(mb_strtolower(strtr(Digits::latin($text), self::FOLD)));
    }

    /** The SQL expression that folds a column the same way. $column comes from code, never from the user. */
    public static function sql(string $column): string
    {
        $expr = 'LOWER('.$column.')';
        foreach (self::FOLD as $from => $to) {
            $expr = "REPLACE({$expr}, '{$from}', '{$to}')";
        }

        return $expr;
    }

    /**
     * Keeps the rows where any of the columns contains the text. Less than 2 characters: no search.
     *
     * @param  list<string>  $columns
     */
    public static function apply(Builder $query, string $text, array $columns): Builder
    {
        $needle = self::fold($text);
        if (mb_strlen($needle) < self::MIN_LENGTH || ! $columns) {
            return $query;
        }

        $like = '%'.addcslashes($needle, '%_\\').'%';
        $digits = ltrim(preg_replace('/\D/', '', $needle), '0');

        return $query->where(function (Builder $q) use ($columns, $like, $digits) {
            foreach ($columns as $column) {
                $q->orWhereRaw(self::sql($column).' LIKE ?', [$like]);
                if (strlen($digits) >= 3) {
                    $q->orWhereRaw("REPLACE({$column}, ' ', '') LIKE ?", ['%'.$digits.'%']);
                }
            }
        });
    }
}
