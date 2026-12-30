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
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * الخدمات (CAT-01, CAT-02 · US-023): فرقة، زفة، تصوير، ضيافة… with a price per branch (BR-011), photos (media
 * collection «photos») and the website settings (FSD 6.7). A used service is deactivated, not deleted (A-81).
 */
class Service extends Model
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
        'name', 'name_en', 'description_ar', 'description_en',
        'show_on_website', 'price_display', 'display_price_fils', 'is_active',
    ];

    /** The database defaults, so a new model reads them before it is reloaded. */
    protected $attributes = ['show_on_website' => false, 'price_display' => 'from', 'is_active' => true];

    protected $hidden = ['name_search'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** What the booking forms offer (BKG-03 · US-034-a): active services only (A-58), by name. */
    public static function selectable(): Builder
    {
        return static::query()->where('is_active', true)->orderBy('name')->orderBy('id');
    }

    /**
     * Whether «حذف» is refused with E-651 (A-81): a line of any booking, the trash included. US-025 adds the
     * package lines (package_items) here.
     */
    public function isUsed(): bool
    {
        return BookingItem::withTrashed()->where('line_type', LineType::Service->value)->where('ref_id', $this->id)->exists()
            || PackageItem::holds(LineType::Service->value, $this->id);   // US-025
    }

    /** E-014: another service outside the trash with this Arabic name, after the CMP-02 folding. */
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
