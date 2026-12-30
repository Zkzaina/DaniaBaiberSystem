<?php

namespace App\Models;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Models\Concerns\Audited;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use App\Support\ArabicText;
use App\Support\Audit;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * الموردون (FSD §10 suppliers; SUP-01, SUP-02 · US-031). Who rents us external stock for bookings (BKG-08,
 * US-034-c) and sells us purchases (SUP-05, US-033). Phone and WhatsApp are stored as 962… and are optional
 * (W-601). A disabled supplier keeps his balance, history, booking lines and orders, and is only left out of new
 * selections (C-603, A-58): every pick list uses active().
 */
class Supplier extends Model
{
    use Audited { auditValue as auditValueOf; }
    use HasFactory, SoftDeletes, Versioned;
    use MarksDemo;

    /** The payable types that make up a supplier's balance (BR-160): external stock and purchases. */
    public const BALANCE_TYPES = [PayableType::ExternalStock, PayableType::Purchase];

    protected $fillable = ['name', 'supplies', 'phone', 'whatsapp', 'notes', 'is_active'];

    protected $hidden = ['name_search'];

    /** Factory models lack the database defaults. */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    /** Who may be chosen in BKG-08 (US-034-c) and SUP-05 (US-033): active and not in the trash (A-58, AC-3). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('suppliers.is_active', true);
    }

    /** E-014: the name is used once outside the trash, after the CMP-02 folding. */
    public static function nameTaken(string $name, ?int $except = null): bool
    {
        return static::query()->where('name_search', ArabicText::normalize($name))
            ->when($except, fn (Builder $q, int $id) => $q->whereKeyNot($id))->exists();
    }

    /**
     * Whether «حذف» is refused with E-601 (SUP-01 #8, A-81): any supplier line on a booking (the trash included)
     * or any payable. US-033 adds purchase orders and US-066 payments when they build those tables.
     */
    public function hasMovements(): bool
    {
        return BookingItem::withTrashed()->where('supplier_id', $this->id)->exists()
            || Payable::withTrashed()->where('supplier_id', $this->id)->exists()
            || Purchase::query()->where('supplier_id', $this->id)->exists();   // US-033
    }

    /**
     * The sums of the balance (BR-160) for the row's supplier, as a subquery: total due, paid, or what is left.
     * Non-cancelled payables of type external stock and purchase. Payables come with US-034-c, US-033 and US-066:
     * until then every supplier has 0.
     */
    public static function balanceSub(string $expr): QueryBuilder
    {
        return Payable::query()->toBase()
            ->selectRaw("coalesce(sum({$expr}), 0)")
            ->whereColumn('payables.supplier_id', 'suppliers.id')
            ->whereNull('payables.deleted_at')
            ->where('payables.status', '!=', PayableStatus::Cancelled->value)
            ->whereIn('payables.type', array_map(fn ($t) => $t->value, self::BALANCE_TYPES));
    }

    /** The list query's three sums: due_fils, paid_fils and remaining_fils. */
    public static function withBalance(Builder $query): Builder
    {
        return $query->selectSub(self::balanceSub('amount_fils'), 'due_fils')
            ->selectSub(self::balanceSub('paid_fils'), 'paid_fils')
            ->selectSub(self::balanceSub('amount_fils - paid_fils'), 'remaining_fils');
    }

    /** «المتبقي المستحق له» in fils: the one balance every screen reads (SUP-01, SUP-03, FIN-02). */
    public function balance(): int
    {
        if (isset($this->attributes['remaining_fils'])) {
            return (int) $this->attributes['remaining_fils'];
        }

        return (int) static::withBalance(static::query()->select('suppliers.id'))->whereKey($this->id)->value('remaining_fils');
    }

    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم', 'supplies' => 'ما يورّده', 'phone' => 'رقم الهاتف', 'whatsapp' => 'رقم واتساب',
            'notes' => 'ملاحظات', 'is_active' => 'الحالة',
        ];
    }

    protected function auditValue(string $key, mixed $value): string
    {
        return match ($key) {
            'phone', 'whatsapp' => filled($value) ? Phone::format((string) $value) : Audit::NONE,
            'is_active' => $value ? 'نشط' : 'معطّل',
            default => $this->auditValueOf($key, $value),
        };
    }
}
