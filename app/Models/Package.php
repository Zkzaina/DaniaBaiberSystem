<?php

namespace App\Models;

use App\Enums\LineType;
use App\Models\Concerns\Audited;
use App\Models\Concerns\AuditsExtraRows;
use App\Models\Concerns\HasBranchPrices;
use App\Models\Concerns\HasWebsiteSettings;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use App\Support\ArabicText;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * الباقات (CAT-05, CAT-06 · US-025): services, koshas, rental items and products with their quantities, a package
 * price per branch (BR-011), a note copied to the booking, photos and the website settings (FSD 6.7). Choosing it
 * in BKG-03 (US-034-a) adds the package line at its branch price and its active lines under it «ضمن الباقة»
 * (BR-013); inactive lines are left out (W-651). A package never holds another package, so «حذف» checks bookings
 * only (A-81).
 */
class Package extends Model
{
    use Audited, AuditsExtraRows {
        Audited::auditValue as auditValueOf;
        Audited::auditChangedRows as auditFieldRows;
        AuditsExtraRows::auditChangedRows insteadof Audited;
    }
    use HasBranchPrices, HasFactory, HasWebsiteSettings, SoftDeletes, Versioned;
    use MarksDemo;

    public const PHOTOS = 'photos';

    /** CAT-06 field 11 «النوع»: LineType value => [label, model], in the prototype's order. */
    public const ITEM_TYPES = [
        'service' => ['خدمة', Service::class],
        'kosha' => ['كوشة', Kosha::class],
        'inventory_item' => ['غرض تأجير', InventoryItem::class],
        'product' => ['منتج', Product::class],
    ];

    protected $fillable = [
        'name', 'name_en', 'description_ar', 'description_en', 'booking_note',
        'show_on_website', 'price_display', 'display_price_fils', 'is_active',
    ];

    protected $attributes = ['show_on_website' => false, 'price_display' => 'from', 'is_active' => true];

    protected $hidden = ['name_search'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PackageItem::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * The lines as the form and the audit compare them: a list of [type, id, qty].
     *
     * @return list<array{0: string, 1: int, 2: int}>
     */
    public function itemList(): array
    {
        return $this->items->map(fn (PackageItem $i) => [$i->item_type, (int) $i->item_id, (int) $i->qty])->values()->all();
    }

    /** Replaces the lines with the given ones, in that order. */
    public function saveItems(array $lines): void
    {
        $this->items()->delete();
        foreach (array_values($lines) as $i => [$type, $id, $qty]) {
            $this->items()->create(['item_type' => $type, 'item_id' => $id, 'qty' => $qty, 'sort' => $i + 1]);
        }
        $this->unsetRelation('items');
    }

    /**
     * The rows of each line, loaded with one query per type: list of [type, id, qty, row or null].
     *
     * @param  list<array{0: string, 1: int, 2: int}>  $lines
     */
    public static function resolve(array $lines): array
    {
        $rows = [];
        foreach (self::ITEM_TYPES as $type => [, $class]) {
            $ids = array_column(array_filter($lines, fn ($l) => $l[0] === $type), 1);
            $rows[$type] = $ids ? $class::withTrashed()->whereIn('id', $ids)->get()->keyBy('id') : collect();
        }

        return array_map(fn ($l) => [$l[0], $l[1], $l[2], $rows[$l[0]][$l[1]] ?? null], $lines);
    }

    /** The names of the lines that are inactive or deleted (W-651 «{الأسماء}»). */
    public static function inactiveNames(array $lines): array
    {
        return array_values(array_map(fn ($r) => $r[3]?->name ?? '—', array_filter(self::resolve($lines),
            fn ($r) => ! $r[3] || ! $r[3]->is_active || $r[3]->trashed())));
    }

    /** W-651 for this package, or null when every line is active. */
    public function inactiveWarning(): ?string
    {
        $names = self::inactiveNames($this->itemList());

        return $names ? msg('W-651', ['الأسماء' => implode('، ', $names)]) : null;
    }

    /**
     * «مجموع أسعار المحتوى» per branch (US-025 review): each line's branch price × its quantity.
     *
     * @param  list<array{0: string, 1: int, 2: int}>  $lines
     * @return array<int, int> branch id => fils
     */
    public static function contentSums(array $lines, iterable $branches): array
    {
        $resolved = self::resolve($lines);
        $sums = [];
        foreach ($branches as $b) {
            $sums[$b->id] = array_sum(array_map(fn ($r) => $r[3] ? (int) ($r[3]->priceFor($b->id) ?? 0) * $r[2] : 0, $resolved));
        }

        return $sums;
    }

    /** The lines as the audit shows them: «النوع: الاسم × الكمية»، … */
    public static function itemsText(array $lines): string
    {
        $parts = array_map(fn ($r) => self::ITEM_TYPES[$r[0]][0].': '.($r[3]?->name ?? '—').' × '.$r[2], self::resolve($lines));

        return $parts ? implode('، ', $parts) : Audit::NONE;
    }

    /** What the booking forms offer (BKG-03 · US-034-a): active packages only (A-58), by name. */
    public static function selectable(): Builder
    {
        return static::query()->where('is_active', true)->orderBy('name')->orderBy('id');
    }

    /** E-651 (A-81): a package line of any booking, the trash included. Packages never hold packages. */
    public function isUsed(): bool
    {
        return BookingItem::withTrashed()->where('line_type', LineType::Package->value)->where('ref_id', $this->id)->exists();
    }

    /** E-014: another package outside the trash with this Arabic name, after the CMP-02 folding. */
    public static function nameTaken(string $name, ?int $except = null): bool
    {
        return static::query()->where('name_search', ArabicText::normalize($name))
            ->when($except, fn (Builder $q, int $id) => $q->whereKeyNot($id))->exists();
    }

    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم بالعربية', 'name_en' => 'الاسم بالإنجليزية',
            'description_ar' => 'الوصف بالعربية', 'description_en' => 'الوصف بالإنجليزية',
            'booking_note' => 'ملاحظة تُنسخ للحجز',
            'show_on_website' => 'يظهر على الموقع', 'price_display' => 'طريقة عرض السعر',
            'display_price_fils' => 'السعر المعروض', 'is_active' => 'الحالة',
        ];
    }

    protected function auditValue(string $key, mixed $value): string
    {
        return match ($key) {
            'is_active' => $value ? 'نشط' : 'معطّل',
            'show_on_website' => $value ? 'نعم' : 'لا',
            'price_display' => self::PRICE_DISPLAYS[$value] ?? Audit::NONE,
            default => $this->auditValueOf($key, $value),
        };
    }
}
