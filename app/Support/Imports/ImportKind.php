<?php

namespace App\Support\Imports;

use App\Models\User;
use App\Support\ArabicText;

/**
 * One kind of SET-08 import (US-015-a): the template columns and instructions, the check of one row and the
 * creation of its record. Customers come first; freelancers, items and products add their own kind.
 */
abstract class ImportKind
{
    /** The user who runs the import (set by Importer, which runs in a queued job with no signed-in user). */
    public ?User $user = null;

    /** @var list<int> the records made so far, when SET-08 step 5 opens them one by one (the bookings) */
    public array $created = [];

    abstract public function label(): string;

    /** The screen that lists this kind, opened after the import. */
    abstract public function screen(): string;

    /** @return list<string> the columns of the template's first sheet, in order */
    abstract public function columns(): array;

    /** @return list<array{0: string, 1: string}> the instructions sheet: column, instruction */
    abstract public function help(): array;

    /**
     * The errors of one row (cells as trimmed text, in column order). $seen carries what earlier rows of the same
     * file already used (a number repeated in the file is «مكرر»).
     *
     * @param  list<string>  $row
     * @return list<array{0: int, 1: string}> [column index from 0, message]
     */
    abstract public function check(array $row, array &$seen): array;

    /**
     * The records of this kind that exist now, in the template's columns, for «تصدير» of SET-08: the file can be
     * filled in and uploaded again.
     *
     * @return iterable<list<string|int>>
     */
    abstract public function rows(): iterable;

    /** Creates the record of a row that passed the check. */
    abstract public function commit(array $row): void;

    /* ---------- reading what people really type (Leen, 30-12-2026) ---------- */

    /**
     * The id of the name typed, letters folded; a branch is found without the word «فرع» too («السوق»), when only one
     * name fits.
     *
     * @param  array<int, string>  $names  id => name
     */
    protected static function byName(array $names, string $name): ?int
    {
        $short = fn (string $n) => preg_replace('/^فرع\s+/u', '', ArabicText::normalize($n));
        foreach ([ArabicText::normalize(...), $short] as $read) {
            $found = $name === '' ? [] : array_keys(array_map($read, $names), $read($name), true);
            if (count($found) === 1 || ($found && $read !== $short)) {
                return (int) $found[0];
            }
        }

        return null;
    }

    /** An amount without its currency: «800دينار» and «800 د.أ» are 800. */
    protected static function amount(string $cell): string
    {
        return trim(preg_replace('/(دينار أردني|دينار|دنانير|د\.\s?أ\.?|JOD|JD)\s*$/iu', '', $cell));
    }

    /** An empty cell is E-001; a value that is not one of these says which ones are. */
    protected static function notOneOf(string $value, array $choices): string
    {
        return $value === '' ? msg('E-001') : msg('IMP-ONEOF', ['القيمة' => mb_substr($value, 0, 40), 'الخيارات' => implode('، ', $choices)]);
    }
}
