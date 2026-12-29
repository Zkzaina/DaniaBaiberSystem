<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\FineCollection;
use App\Enums\FineStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A fine on a booking (US-039, BR-082). Its amount is fixed once saved (A-55): cancel it and add it again. */
class BookingFine extends Model
{
    protected $fillable = [
        'booking_id', 'violation_type_id', 'amount_fils', 'note', 'collection', 'status', 'payment_id',
        'cancel_reason', 'cancelled_by', 'cancelled_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_fils' => Fils::class,
            'collection' => FineCollection::class,
            'status' => FineStatus::class,
            'cancelled_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function violationType(): BelongsTo
    {
        return $this->belongsTo(ViolationType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(BookingPayment::class, 'payment_id');
    }
}
