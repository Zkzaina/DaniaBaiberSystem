<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** «عناصر الحفل» of a booking (BKG-03 field 16, BR-044): a SET-04 element and its details. */
class BookingContractElement extends Model
{
    protected $fillable = ['booking_id', 'element_id', 'value', 'sort'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** A disabled element still shows on the bookings that use it (A-58). */
    public function element(): BelongsTo
    {
        return $this->belongsTo(ContractElement::class, 'element_id');
    }
}
