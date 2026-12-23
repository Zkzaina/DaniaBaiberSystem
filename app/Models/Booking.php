<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A booking of any type (FSD §10 bookings). Started by US-005 with the follow-up and commission owner;
 * the shared columns and relations come from FOUNDATION. Rules, validation and status changes belong to
 * each booking story. event_type_id has no relation yet: event_types comes with US-009.
 */
class Booking extends Model
{
    use HasFactory, SoftDeletes, Versioned;

    /** «مفتوحة»: the statuses whose follow-up is handed over when the follower is disabled (BR-005). */
    public const OPEN = ['draft', 'confirmed', 'postponed', 'delivered', 'returned'];

    /** venue_search: the folded venue the general search compares (US-007). */
    protected $hidden = ['venue_search'];

    protected $fillable = [
        'number', 'type', 'status', 'branch_id', 'customer_id', 'event_type_id',
        'starts_at', 'ends_at', 'postponed_without_date', 'venue', 'map_url',
        'delivery_method', 'delivery_address', 'delivery_at', 'return_at', 'final_price_fils', 'notes',
        'responsible_user_id', 'created_by', 'cancel_reason', 'cancelled_at', 'cancelled_by', 'completed_at',
        'review_token', 'contract_terms_snapshot', 'contract_terms_snapshot_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => BookingType::class,
            'status' => BookingStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'postponed_without_date' => 'boolean',
            'delivery_at' => 'datetime',
            'return_at' => 'datetime',
            'final_price_fils' => Fils::class,
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'contract_terms_snapshot_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $q): void
    {
        $q->whereIn('status', self::OPEN);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** BR-020. A disabled type still shows on the bookings that use it (A-58). */
    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }
}
