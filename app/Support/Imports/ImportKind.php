<?php

namespace App\Support\Imports;

use App\Models\User;

/**
 * One kind of SET-08 import (US-015-a): the template columns and instructions, the check of one row and the
 * creation of its record. Customers come first; freelancers, items and products add their own kind.
 */
abstract class ImportKind
{
    /** The user who runs the import (set by Importer, which runs in a queued job with no signed-in user). */
    public ?User $user = null;

    abstract public function label(): string;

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
}
