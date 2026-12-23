<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\Versioned;
use App\Support\ArabicSearch;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A branch: فرع السوق or فرع المول, with its box (BR-094) and its prices (BR-011) (FSD §10 branches; SET-03, US-008).
 * «name» is the Arabic name. Branches are never deleted; a disabled branch is not offered in new forms
 * but still shows on older records (choices()). Every branch has its own stock location, made with it.
 */
class Branch extends Model
{
    use Audited { auditValue as auditValueOf; }
    use Versioned;

    protected $fillable = [
        'name', 'name_en', 'address_ar', 'address_en', 'phone', 'whatsapp', 'map_url', 'hours_ar', 'hours_en', 'sort', 'is_active',
    ];

    protected static function booted(): void
    {
        static::created(fn (self $b) => $b->stockLocation()->create(['name' => mb_substr($b->name, 0, 60), 'sort' => max(1, (int) $b->sort), 'is_active' => $b->is_active ?? true]));
        static::updated(function (self $b) {
            // the branch's stock location keeps its name and status
            $changes = array_filter([
                'name' => $b->wasChanged('name') ? mb_substr($b->name, 0, 60) : null,
                'is_active' => $b->wasChanged('is_active') ? (bool) $b->is_active : null,
            ], fn ($v) => $v !== null);
            if ($changes) {
                $b->stockLocation()->update($changes);
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    /**
     * The branches a new form offers, in «الترتيب» order (price columns and filters too); $keep is the
     * branch an existing record already has, offered even when disabled.
     *
     * @return Collection<int, self>
     */
    public static function choices(?int $keep = null): Collection
    {
        return static::query()
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($keep, fn (Builder $q, int $id) => $q->orWhere('id', $id)))
            ->orderBy('sort')->orderBy('id')
            ->get();
    }

    /** Another branch with this Arabic name, after the CMP-02 normalisation (E-014). */
    public static function nameTaken(string $name, ?int $except = null): bool
    {
        return static::query()
            ->whereRaw(ArabicSearch::sql('name').' = ?', [ArabicSearch::fold($name)])
            ->when($except, fn (Builder $q, int $id) => $q->whereKeyNot($id))
            ->exists();
    }

    /** «الترتيب» of a new branch: the next number. */
    public static function nextSort(): int
    {
        return (int) static::max('sort') + 1;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** The money movements of this branch box. */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Customer payments received into this branch box. */
    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function stockLocation(): HasOne
    {
        return $this->hasOne(StockLocation::class);
    }

    public function auditTitle(): string
    {
        return (string) $this->name;
    }

    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم بالعربية', 'name_en' => 'الاسم بالإنجليزية', 'address_ar' => 'العنوان بالعربية', 'address_en' => 'العنوان بالإنجليزية',
            'phone' => 'رقم الهاتف', 'whatsapp' => 'رقم واتساب الفرع', 'map_url' => 'رابط الخريطة',
            'hours_ar' => 'ساعات العمل بالعربية', 'hours_en' => 'ساعات العمل بالإنجليزية', 'sort' => 'الترتيب', 'is_active' => 'الحالة',
        ];
    }

    protected function auditValue(string $key, mixed $value): string
    {
        return match (true) {
            $key === 'is_active' => $value ? 'نشط' : 'معطّل',
            $key === 'whatsapp' && filled($value) => Phone::format((string) $value),
            default => $this->auditValueOf($key, $value),
        };
    }
}
