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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * الكوشات (CAT-03, CAT-04 · US-024): one piece with option groups chosen at booking (BR-012), a location that puts
 * the «المستودع» ones in the warehouse tasks (A-68, A-70), a price per branch (BR-011), photos and the website
 * settings (FSD 6.7). A used kosha is deactivated, not deleted (A-81).
 */
class Kosha extends Model
{
    use Audited, AuditsExtraRows {
        Audited::auditValue as auditValueOf;
        Audited::auditChangedRows as auditFieldRows;
        AuditsExtraRows::auditChangedRows insteadof Audited;
    }
    use HasBranchPrices, HasFactory, HasWebsiteSettings, SoftDeletes, Versioned;
    use MarksDemo;

    /** The media collection of its photos (the first is the thumbnail). */
    public const PHOTOS = 'photos';

    /** The groups a new kosha opens with, each without options (US-024 review). */
    public const SUGGESTED_GROUPS = ['الثيمة', 'الألوان', 'الورد'];

    protected $fillable = [
        'name', 'name_en', 'description_ar', 'description_en', 'location_id',
        'show_on_website', 'price_display', 'display_price_fils', 'is_active',
    ];

    /** The database defaults, so a new model reads them before it is reloaded. */
    protected $attributes = ['show_on_website' => false, 'price_display' => 'from', 'is_active' => true];

    protected $hidden = ['name_search'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(KoshaOptionGroup::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * The option lists BKG-03 shows under a kosha line (US-034-a, AC-3 moved there): its own groups in their order,
     * each with its options in order. The choice is saved as text with its group name.
     *
     * @return array<string, list<string>> group name => options
     */
    public function optionLists(): array
    {
        return $this->groups()->with('values')->get()
            ->mapWithKeys(fn (KoshaOptionGroup $g) => [$g->name => $g->values->pluck('value')->all()])->all();
    }

    /** The groups as the form and the audit compare them: a list of [name, [options]]. */
    public function groupList(): array
    {
        $lists = $this->optionLists();

        return array_map(fn ($name, $values) => [$name, $values], array_keys($lists), $lists);
    }

    /**
     * Replaces the groups and their options with the given ones, in that order, and returns the audit rows of what
     * changed: one row per group added, removed or with other options, and one for a new order.
     *
     * @param  list<array{0: string, 1: list<string>}>  $groups
     */
    public function saveGroups(array $groups): array
    {
        $before = $this->exists ? $this->groupList() : [];
        $this->groups()->delete();   // their options go with them (cascade)
        foreach (array_values($groups) as $i => [$name, $values]) {
            $g = $this->groups()->create(['name' => $name, 'sort' => $i + 1]);
            foreach (array_values($values) as $j => $value) {
                $g->values()->create(['value' => $value, 'sort' => $j + 1]);
            }
        }

        return self::groupRows($before, $groups);
    }

    /** The audit rows between two group lists (CAT-04: «تعديل كل حقل ومجموعة وخيار»). */
    public static function groupRows(array $before, array $after): array
    {
        $old = array_column($before, 1, 0);
        $new = array_column($after, 1, 0);
        $text = fn (?array $values) => $values === null ? null : ($values === [] ? Audit::NONE : implode('، ', $values));

        $rows = [];
        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $name) {
            if (($old[$name] ?? null) !== ($new[$name] ?? null)) {
                $rows[] = Audit::row('مجموعة «'.$name.'»', $text($old[$name] ?? null) ?? Audit::NONE, $text($new[$name] ?? null) ?? Audit::NONE);
            }
        }
        $kept = array_values(array_intersect(array_keys($old), array_keys($new)));
        $keptAfter = array_values(array_intersect(array_keys($new), array_keys($old)));
        if ($kept !== $keptAfter) {
            $rows[] = Audit::row('ترتيب المجموعات', implode('، ', array_keys($old)), implode('، ', array_keys($new)));
        }

        return $rows;
    }

    /** What the booking forms offer (BKG-03 · US-034-a): active koshas only (A-58), by name. */
    public static function selectable(): Builder
    {
        return static::query()->where('is_active', true)->orderBy('name')->orderBy('id');
    }

    /** Whether «حذف» is refused with E-651 (A-81): a line of any booking, the trash included, or of a package (US-025). */
    public function isUsed(): bool
    {
        return BookingItem::withTrashed()->where('line_type', LineType::Kosha->value)->where('ref_id', $this->id)->exists()
            || PackageItem::holds(LineType::Kosha->value, $this->id);   // US-025
    }

    /** E-014: another kosha outside the trash with this Arabic name, after the CMP-02 folding. */
    public static function nameTaken(string $name, ?int $except = null): bool
    {
        return static::query()->where('name_search', ArabicText::normalize($name))
            ->when($except, fn (Builder $q, int $id) => $q->whereKeyNot($id))->exists();
    }

    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم بالعربية', 'name_en' => 'الاسم بالإنجليزية',
            'description_ar' => 'الوصف بالعربية', 'description_en' => 'الوصف بالإنجليزية', 'location_id' => 'الموقع',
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
            'location_id' => $value ? (StockLocation::find($value)?->name ?? Audit::NONE) : Audit::NONE,
            default => $this->auditValueOf($key, $value),
        };
    }
}
