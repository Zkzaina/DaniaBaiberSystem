<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The arrangement details of an event booking (ORG-01, US-050): one row per booking (party_no 1). Its category values are
 * BookingOrganizationValue rows. Written only by App\Support\Organisation::save(), which checks the version (E-905).
 */
class BookingOrganization extends Model
{
    use Versioned;

    protected $fillable = ['booking_id', 'party_no', 'party_label', 'time_text', 'transport_text', 'participants_text'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(BookingOrganizationValue::class, 'organization_id');
    }
}
