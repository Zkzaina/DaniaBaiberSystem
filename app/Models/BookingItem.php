<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\LineType;
use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A line of a booking (FSD §10 booking_items). ref_id is the catalogue row of line_type (no relation yet:
 * the catalogue tables come with US-023 to US-027); supplier_id has its relation since US-031.
 * Prices are a snapshot in fils, never recomputed from the catalogue.
 */
class BookingItem extends Model
{
    use HasFactory, SoftDeletes, Versioned;

    protected $fillable = [
        'booking_id', 'parent_line_id', 'line_type', 'ref_id', 'name_snapshot', 'qty',
        'unit_price_fils', 'total_fils', 'price_edited', 'kosha_options', 'delivery_due_at',
        'supplier_id', 'cost_fils', 'supplier_receive_at', 'supplier_return_at', 'supplier_confirmed_at', 'supplier_confirmed_by',
        'supplier_return_status', 'payable_id', 'notes', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'line_type' => LineType::class,
            'qty' => 'integer',
            'unit_price_fils' => Fils::class,
            'total_fils' => Fils::class,
            'cost_fils' => Fils::class,
            'price_edited' => 'boolean',
            'delivery_due_at' => 'datetime',
            'supplier_receive_at' => 'datetime',
            'supplier_return_at' => 'datetime',
            'supplier_confirmed_at' => 'datetime',
            'received_from_supplier_at' => 'datetime',
            'returned_to_supplier_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The package line this line belongs to («ضمن الباقة»). */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_line_id');
    }

    /** The contents of a package line. */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_line_id');
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }

    /** The supplier of an external stock line (US-031; the lines come with US-034-c). */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }
}
