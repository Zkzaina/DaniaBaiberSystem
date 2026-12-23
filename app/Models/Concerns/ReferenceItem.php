<?php

namespace App\Models\Concerns;

use App\Support\ArabicSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * An item of a SET-04 reference list (US-009). Each list model sets:
 *   LIST   the tab's name, used in audit lines («أنواع المناسبات: حنة»);
 *   USED_IN  the [table, column] pairs that point at the list. «حذف» is refused with E-807 while any row
 *            points at the item; the story that creates a new pointing table adds its pair here.
 * Every pick list in later stories uses choices(): active items in «الترتيب» order, plus the value an older
 * record already holds even when it was disabled since (A-58).
 */
trait ReferenceItem
{
    use Audited { auditValue as auditValueOf; }
    use HasFactory, SoftDeletes, Versioned;

    public function initializeReferenceItem(): void
    {
        $this->casts['is_active'] = 'boolean';
        $this->casts['sort'] = 'integer';
    }

    public function scopeOrdered(Builder $q): void
    {
        $q->orderBy('sort')->orderBy('id');
    }

    /**
     * What a pick list offers (BR-020, A-58): active items in «الترتيب» order.
     * $keep is the item an existing record already uses: it stays offered, in its place, even when disabled.
     *
     * @return Collection<int, static>
     */
    public static function choices(?int $keep = null): Collection
    {
        return static::query()
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($keep, fn (Builder $q, int $id) => $q->orWhere($q->getModel()->getKeyName(), $id)))
            ->ordered()
            ->get();
    }

    /** Another item of the same list with this Arabic name, after the CMP-02 normalisation (E-014). */
    public static function nameTaken(string $name, ?int $except = null): bool
    {
        return static::query()
            ->whereRaw(ArabicSearch::sql('name').' = ?', [ArabicSearch::fold($name)])
            ->when($except, fn (Builder $q, int $id) => $q->whereKeyNot($id))
            ->exists();
    }

    /** New items go to the end of the list (AC-1). */
    public static function nextSort(): int
    {
        return (int) static::withTrashed()->max('sort') + 1;
    }

    /** True when any record points at this item, so «حذف» shows E-807 (BR-006). */
    public function isInUse(): bool
    {
        foreach (static::USED_IN as [$table, $column]) {
            if (DB::table($table)->where($column, $this->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }

    public function auditTitle(): string
    {
        return static::LIST.': '.$this->name;
    }

    protected function auditValue(string $key, mixed $value): string
    {
        if ($key === 'is_active') {
            return $value ? 'نشط' : 'معطّل';
        }
        if ($key === 'auto_fill' && $value === null) {
            return 'لا شيء';
        }

        return $this->auditValueOf($key, $value);
    }
}
