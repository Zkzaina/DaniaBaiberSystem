<?php

namespace App\Models\Concerns;

use App\Casts\Fils;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Phone;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Writes an audit line for every create, edit, delete and restore of the model (FSD §7.5, NFR-11),
 * in the form the «السجل» tab shows (CMP-15), as the prototype does:
 *   create:  «إنشاء»  — —  {auditTitle()}
 *   edit:    «تعديل»  one row per changed field: label, old value, new value
 *   delete:  «حذف»    — {auditTitle()}  سلة المحذوفات
 *   restore: «استعادة» — سلة المحذوفات  {auditTitle()}
 *
 * The model lists the fields to follow and their labels. Other columns (passwords, tokens, counters) are never written.
 *
 *     protected function auditFields(): array
 *     {
 *         return ['name' => 'الاسم', 'phone' => 'رقم الهاتف', 'branch_id' => 'الفرع التعريفي', 'price_fils' => 'السعر'];
 *     }
 *
 * Values are written as the screens show them: amounts «1,500.000 د.أ» (Fils cast or a *_fils column), phone
 * numbers «079 123 4567», dates dd/mm/yyyy, yes/no, enum labels, and the name of the record behind a *_id column.
 * Override auditValue() for anything else.
 */
trait Audited
{
    /** Columns that are never written, even when listed. */
    private static array $auditNever = ['password', 'remember_token'];

    /** @return array<string, string> column => label */
    abstract protected function auditFields(): array;

    public static function bootAudited(): void
    {
        // A model may list more than its title on creation (for example «إنشاء حجز» with every value): auditCreateRows().
        static::created(fn (self $m) => Audit::log(Audit::CREATE, $m, method_exists($m, 'auditCreateRows')
            ? $m->auditCreateRows()
            : [Audit::row(Audit::NONE, null, $m->auditTitle())]));

        static::updated(function (self $m) {
            $rows = $m->auditChangedRows();
            if ($rows) {
                Audit::log(Audit::UPDATE, $m, $rows);
            }
        });

        static::deleted(fn (self $m) => Audit::log(Audit::DELETE, $m, [Audit::row(Audit::NONE, $m->auditTitle(), 'سلة المحذوفات')]));

        if (method_exists(static::class, 'restore')) {
            static::registerModelEvent('restored', fn (self $m) => Audit::log(Audit::RESTORE, $m, [Audit::row(Audit::NONE, 'سلة المحذوفات', $m->auditTitle())]));
        }
    }

    /** How the record is named in its create, delete and restore lines. */
    public function auditTitle(): string
    {
        return (string) ($this->getAttribute('name') ?? $this->getKey());
    }

    /** The rows of an edit: only followed fields whose value really changed. */
    protected function auditChangedRows(): array
    {
        $rows = [];
        foreach ($this->auditFields() as $key => $label) {
            if (in_array($key, self::$auditNever, true) || ! array_key_exists($key, $this->getChanges())) {
                continue;
            }
            $from = $this->auditValue($key, $this->getOriginal($key));
            $to = $this->auditValue($key, $this->getAttribute($key));
            if ($from !== $to) {
                $rows[] = Audit::row($label, $from, $to);
            }
        }

        return $rows;
    }

    /** One value as the screens show it. */
    protected function auditValue(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return Audit::NONE;
        }

        if (str_ends_with($key, '_id') && method_exists($this, $relation = Str::camel(substr($key, 0, -3)))) {
            $rel = $this->{$relation}();
            if ($rel instanceof BelongsTo) {
                $related = $rel->getRelated()->newQueryWithoutScopes()->find($value);

                return $related
                    ? (method_exists($related, 'auditTitle') ? $related->auditTitle() : (string) ($related->getAttribute('name') ?? $value))
                    : (string) $value;
            }
        }

        if (str_ends_with($key, '_fils') || ($this->getCasts()[$key] ?? null) === Fils::class) {
            return money((int) $value);
        }

        if ($key === 'phone' || str_ends_with($key, '_phone')) {
            return Phone::format((string) $value);
        }

        if ($value instanceof BackedEnum) {
            return method_exists($value, 'label') ? $value->label() : (string) $value->value;
        }

        if (is_bool($value)) {
            return $value ? 'نعم' : 'لا';
        }

        if ($value instanceof DateTimeInterface) {
            $cast = (string) ($this->getCasts()[$key] ?? '');

            return str_starts_with($cast, 'date') && ! str_starts_with($cast, 'datetime')
                ? AmmanTime::date($value)
                : AmmanTime::dateTime($value);
        }

        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
    }
}
