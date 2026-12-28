<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\PaymentMethod;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A money movement in or out of a branch box (FSD §10 transactions; FIN-01 to FIN-04).
 * branch_id is the box; box_date the box day it counts in (Asia/Amman). kind is plain text:
 * the FSD lists no fixed values, so each story names its own.
 */
class Transaction extends Model
{
    use HasFactory, SoftDeletes, Versioned;

    protected $fillable = [
        'number', 'direction', 'kind', 'method', 'amount_fils', 'branch_id', 'tx_at', 'box_date',
        'booking_id', 'payable_id', 'description', 'status', 'created_by',
        'confirmed_by', 'confirmed_at', 'cancelled_by', 'cancelled_at', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'direction' => TransactionDirection::class,
            'method' => PaymentMethod::class,
            'status' => TransactionStatus::class,
            'amount_fils' => Fils::class,
            'tx_at' => 'datetime',
            'box_date' => 'date',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** The branch box. */
    /**
     * Entries that move a box (cash, CliQ, bank): the boxes and the day's movement (FIN-04) read only these, so
     * «رصيد العميل» and the imported «رصيد افتتاحي» (A-91) stay out.
     */
    public function scopeMovesBox(Builder $q): void
    {
        $q->whereIn('method', array_map(fn (PaymentMethod $m) => $m->value, array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => $m->movesBox())));
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }

    /** The customer payment this revenue entry belongs to, if any. */
    /** The security deposit this entry received (US-038). */
    public function deposit(): HasOne
    {
        return $this->hasOne(BookingSecurity::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(BookingPayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
