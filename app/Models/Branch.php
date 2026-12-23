<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A branch: فرع السوق or فرع المول (FSD §10 branches). */
class Branch extends Model
{
    use Versioned;

    protected $fillable = ['name', 'address_ar', 'whatsapp', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** The money movements of this branch box. */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Customer payments received into this branch box. */
    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }
}
