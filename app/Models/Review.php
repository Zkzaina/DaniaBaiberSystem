<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's rating of a completed booking (FSD reviews · US-069). Written once by the public page WEB-09 and read only
 * (A-87); the booking is never changed by it.
 */
class Review extends Model
{
    protected $fillable = ['booking_id', 'stars', 'comment', 'name', 'phone', 'event_type_id', 'submitted_at'];

    protected function casts(): array
    {
        return ['stars' => 'integer', 'submitted_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }
}
