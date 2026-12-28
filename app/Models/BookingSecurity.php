<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\SecurityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The security deposit of a booking (US-038, A-56). transaction_id is its revenue entry (empty while a draft keeps it
 * unrecorded). cancelled_at is set when that entry is cancelled (A-53); a cancelled row is kept as history.
 */
class BookingSecurity extends Model
{
    protected $table = 'booking_security';

    protected $fillable = [
        'booking_id', 'amount_fils', 'type', 'note', 'transaction_id', 'recorded_by', 'recorded_at',
        'cancelled_at', 'refund_payable_id', 'refunded_at', 'refunded_fils',
    ];

    protected function casts(): array
    {
        return [
            'amount_fils' => Fils::class,
            'refunded_fils' => Fils::class,
            'type' => SecurityType::class,
            'recorded_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function refundPayable(): BelongsTo
    {
        return $this->belongsTo(Payable::class, 'refund_payable_id');
    }
}
