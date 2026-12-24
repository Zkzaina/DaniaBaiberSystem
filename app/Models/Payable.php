<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An amount owed (FSD §10 payables; FIN-02): to a freelancer, an internal user, a supplier, for an external
 * payment, a purchase or a standalone expense. Payments are outgoing transactions; paid_fils is their total.
 * freelancer_id, supplier_id and purchase_id have their relations (US-021, US-031, US-033).
 */
class Payable extends Model
{
    use HasFactory, SoftDeletes, Versioned;

    protected $fillable = [
        'type', 'booking_id', 'freelancer_id', 'user_id', 'supplier_id', 'purchase_id', 'description',
        'amount_fils', 'paid_fils', 'due_date', 'status', 'cancel_reason', 'cancelled_by', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => PayableType::class,
            'status' => PayableStatus::class,
            'amount_fils' => Fils::class,
            'paid_fils' => Fils::class,
            'due_date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The freelancer (type freelancer · US-021). */
    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(Freelancer::class)->withTrashed();
    }

    /** The supplier (types external stock and purchase · US-031). */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /** The purchase order it pays the supplier for (type purchase · US-033). */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /** The internal user it is owed to (type user_assignment). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** Its payments (outgoing transactions). */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** The external booking line it pays the supplier for, if any. */
    public function bookingItem(): HasOne
    {
        return $this->hasOne(BookingItem::class);
    }

    /** The team assignment it pays, if any. */
    public function assignment(): HasOne
    {
        return $this->hasOne(BookingAssignment::class);
    }
}
