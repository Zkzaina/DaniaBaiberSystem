<?php

namespace App\Support\Lists;

use App\Support\AmmanTime;
use App\Support\Phone;
use Closure;
use DateTimeInterface;

/**
 * One column of a list: its title, how to sort it, and its value in the Excel export (CMP-11).
 * A screen gives only the columns the user's role may see, so the export never carries more (BR-004).
 *
 *     Column::make('name', 'الاسم')->sortable(),
 *     Column::make('total', 'المجموع')->money()->sortable('total_fils'),
 *     Column::make('created_at', 'تاريخ الإضافة')->date()->sortable(),
 */
final class Column
{
    public string $type = 'text';

    public ?string $sortBy = null;

    public bool $inList = true;

    private ?Closure $value = null;

    private function __construct(public readonly string $key, public readonly string $label) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    /** Header click sorts by this database column (default: the key). */
    public function sortable(?string $column = null): self
    {
        $this->sortBy = $column ?? $this->key;

        return $this;
    }

    /** The value for the export; by default the attribute with the column's key. */
    public function value(Closure $value): self
    {
        $this->value = $value;

        return $this;
    }

    /** Integer fils, exported as a number with three decimals (CMP-07, CMP-11). */
    public function money(): self
    {
        $this->type = 'money';

        return $this;
    }

    public function date(): self
    {
        $this->type = 'date';

        return $this;
    }

    public function phone(): self
    {
        $this->type = 'phone';

        return $this;
    }

    public function number(): self
    {
        $this->type = 'number';

        return $this;
    }

    /** An extra column the screen adds to the export only, not shown in the list (CMP-11). */
    public function exportOnly(): self
    {
        $this->inList = false;

        return $this;
    }

    public function raw(mixed $row): mixed
    {
        return $this->value ? ($this->value)($row) : data_get($row, $this->key);
    }

    /** What goes into the Excel cell. */
    public function export(mixed $row): string|int|float|null
    {
        $v = $this->raw($row);

        return match (true) {
            $v === null || $v === '' => null,
            $this->type === 'money' => round(((int) $v) / 1000, 3), // fils → dinars
            $this->type === 'number' => is_numeric($v) ? $v + 0 : (string) $v,
            $this->type === 'date' && $v instanceof DateTimeInterface => AmmanTime::date($v),
            $this->type === 'phone' => Phone::format((string) $v),
            $v instanceof \BackedEnum => (string) $v->value,
            is_bool($v) => $v ? 'نعم' : 'لا',
            default => (string) $v,
        };
    }
}
