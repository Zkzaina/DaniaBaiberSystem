<?php

namespace App\Models;

use App\Enums\LineType;
use App\Models\Concerns\Audited;
use App\Models\Concerns\AuditsExtraRows;
use App\Models\Concerns\HasBranchPrices;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * أغراض التأجير (INV-01, INV-02 · US-026): a location (a branch or «المستودع», A-70), a total quantity kept through
 * inventory_movements (A-69), «يُؤجَّر», a price per branch (BR-011) and photos. A used item is deactivated, not
 * deleted (A-81).
 */
class InventoryItem extends Model
{
    use Audited, AuditsExtraRows {
        Audited::auditValue as auditValueOf;
        Audited::auditChangedRows as auditFieldRows;
        AuditsExtraRows::auditChangedRows insteadof Audited;
    }
    use HasBranchPrices, HasFactory, SoftDeletes, Versioned;
    use MarksDemo;

    /** The media collection of its photos (the first is the thumbnail). */
    public const PHOTOS = 'photos';

    protected $fillable = ['name', 'name_en', 'location_id', 'quantity', 'is_rentable', 'notes', 'is_active'];

    /** The database defaults, so a new model reads them before it is reloaded. */
    protected $attributes = ['quantity' => 0, 'is_rentable' => true, 'is_active' => true];

    protected $hidden = ['name_search'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'is_rentable' => 'boolean', 'is_active' => 'boolean'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(InventoryMovement::class, 'movable');
    }

    /** What BKG-08 (US-034-b) offers: active items only (A-58), by name. */
    public static function selectable(): Builder
    {
        return static::query()->where('is_active', true)->orderBy('name')->orderBy('id');
    }

    /** What BKG-05 (US-046) offers: active items with «يُؤجَّر» on. */
    public static function rentable(): Builder
    {
        return static::selectable()->where('is_rentable', true);
    }

    /**
     * Whether «حذف» is refused with E-501 (A-81): a line of any booking, the trash included. US-025 adds the
     * package lines (package_items) here.
     */
    public function isUsed(): bool
    {
        return BookingItem::withTrashed()->where('line_type', LineType::InventoryItem->value)->where('ref_id', $this->id)->exists()
            || PackageItem::holds(LineType::InventoryItem->value, $this->id);   // US-025
    }

    /** E-014: another item outside the trash with this Arabic name, after the CMP-02 folding. */
    public static function nameTaken(string $name, ?int $except = null): bool
    {
        return static::query()->where('name_search', ArabicText::normalize($name))
            ->when($except, fn (Builder $q, int $id) => $q->whereKeyNot($id))->exists();
    }

    /** The movement line of a quantity change (A-69): «opening» for a new item, «manual» for a change in INV-02. */
    public function recordMovement(int $change, string $reason, ?int $userId): void
    {
        $this->movements()->create(['qty_change' => $change, 'reason' => $reason, 'user_id' => $userId]);
    }

    /** The quantity has its own audit line «تعديل كمية» (FSD 7.5), so it is not in the «تعديل» line. */
    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم بالعربية', 'name_en' => 'الاسم بالإنجليزية', 'location_id' => 'الموقع',
            'is_rentable' => 'يُؤجَّر', 'notes' => 'ملاحظات', 'is_active' => 'الحالة',
        ];
    }

    protected function auditValue(string $key, mixed $value): string
    {
        return match ($key) {
            'is_active' => $value ? 'نشط' : 'معطّل',
            default => $this->auditValueOf($key, $value),
        };
    }
}
