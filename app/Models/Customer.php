<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A customer (FSD §10 customers). The phone is stored as 962… and is unique among customers not in the
 * trash (BR-101): the database column live_phone enforces it. Rules (A-60, BR-100) belong to US-019.
 */
class Customer extends Model
{
    use HasFactory, SoftDeletes, Versioned;

    protected $fillable = ['name', 'phone', 'whatsapp', 'area', 'source', 'notes'];

    /** name_search: the folded name the general search compares (US-007). */
    protected $hidden = ['live_phone', 'name_search'];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
