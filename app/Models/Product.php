<?php

namespace App\Models;

use App\Enums\LineType;
use App\Enums\ProductKind;
use App\Models\Concerns\Audited;
use App\Models\Concerns\AuditsExtraRows;
use App\Models\Concerns\HasBranchPrices;
use App\Models\Concerns\HasWebsiteSettings;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use App\Support\ArabicText;
use App\Support\Audit;
use App\Support\AverageCost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * المنتجات (INV-03, INV-04 · US-027): ready products (a quantity that sales deduct, BR-066) and made-to-order ones
 * (a lead time, A-72), a location, a moving average cost (BR-161, A-71), a price per branch (BR-011), photos and
 * the website settings (FSD 6.7). A used product is deactivated, not deleted (A-81). WH never reads products.
 */
class Product extends Model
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

    protected $fillable = [
        'name', 'name_en', 'description_ar', 'description_en', 'kind', 'location_id', 'quantity',
        'opening_cost_fils', 'avg_cost_fils', 'lead_days', 'notes',
        'show_on_website', 'price_display', 'display_price_fils', 'is_active',
    ];

    /** The database defaults, so a new model reads them before it is reloaded. */
    protected $attributes = [
        'kind' => 'ready', 'quantity' => 0, 'avg_cost_fils' => 0,
        'show_on_website' => false, 'price_display' => 'from', 'is_active' => true,
    ];

    protected $hidden = ['name_search'];

    protected function casts(): array
    {
        return [
            'kind' => ProductKind::class, 'quantity' => 'integer', 'avg_cost_fils' => 'integer',
            'opening_cost_fils' => 'integer', 'last_purchase_cost_fils' => 'integer', 'lead_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(InventoryMovement::class, 'movable');
    }

    public function isReady(): bool
    {
        return $this->kind === ProductKind::Ready;
    }

    /** What BKG-06 (US-047) and SUP-05 (US-033) offer: active products only (A-58), by name. */
    public static function selectable(): Builder
    {
        return static::query()->where('is_active', true)->orderBy('name')->orderBy('id');
    }

    /** INV-03 «الكمية صفر» (AC-1): ready products with nothing in stock. */
    public function scopeOutOfStock(Builder $q): void
    {
        $q->where($this->qualifyColumn('kind'), ProductKind::Ready->value)->where($this->qualifyColumn('quantity'), 0);
    }

    /**
     * Whether «حذف» is refused with E-501 (A-81): a line of any booking, the trash included. US-033 adds the
     * purchase lines and US-025 the package lines here.
     */
    public function isUsed(): bool
    {
        return BookingItem::withTrashed()->where('line_type', LineType::Product->value)->where('ref_id', $this->id)->exists()
            || PurchaseLine::query()->where('product_id', $this->id)->exists()   // US-033
            || PackageItem::holds(LineType::Product->value, $this->id);   // US-025
    }

    /** E-014: another product outside the trash with this Arabic name, after the CMP-02 folding. */
    public static function nameTaken(string $name, ?int $except = null): bool
    {
        return static::query()->where('name_search', ArabicText::normalize($name))
            ->when($except, fn (Builder $q, int $id) => $q->whereKeyNot($id))->exists();
    }

    /** The movement line of a quantity change (A-69): «opening», «manual», «receipt»… */
    public function recordMovement(int $change, string $reason, ?int $userId, ?string $reference = null): void
    {
        $this->movements()->create(['qty_change' => $change, 'reason' => $reason, 'reference' => $reference, 'user_id' => $userId]);
    }

    /**
     * A shipment received (WH-05 · US-059 calls this): the quantity goes up, the average cost moves
     * (AverageCost::after), the last purchase cost is kept, and a «receipt» movement is written.
     */
    public function receive(int $qty, int $unitCostFils, ?int $userId, ?string $reference = null): void
    {
        DB::transaction(function () use ($qty, $unitCostFils, $userId, $reference) {
            $p = static::query()->lockForUpdate()->findOrFail($this->id);
            // a current quantity below 0 counts as 0 for the average (US-059 review change)
            $avg = AverageCost::after(max(0, $p->quantity), $p->avg_cost_fils, $qty, $unitCostFils);
            static::query()->whereKey($p->id)->update([
                'quantity' => $p->quantity + $qty, 'avg_cost_fils' => $avg, 'last_purchase_cost_fils' => $unitCostFils,
                'version' => DB::raw('version + 1'), 'updated_at' => now(),
            ]);
            $p->recordMovement($qty, InventoryMovement::RECEIPT, $userId, $reference);
        });
        $this->refresh();
    }

    /** The quantity has its own audit line «تعديل كمية» (FSD 7.5), and the cost is never edited, so neither is here. */
    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم بالعربية', 'name_en' => 'الاسم بالإنجليزية',
            'description_ar' => 'الوصف بالعربية', 'description_en' => 'الوصف بالإنجليزية',
            'kind' => 'نوع المنتج', 'location_id' => 'الموقع', 'lead_days' => 'مدة التجهيز بالأيام', 'notes' => 'ملاحظات',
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
            'kind' => ($value instanceof ProductKind ? $value : ProductKind::tryFrom((string) $value))?->label() ?? Audit::NONE,
            'location_id' => $value ? (StockLocation::find($value)?->name ?? Audit::NONE) : Audit::NONE,
            default => $this->auditValueOf($key, $value),
        };
    }
}
