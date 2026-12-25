<?php

namespace App\Models;

use App\Casts\Fils;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A cost paid outside the business, listed inside a booking (US-034-d, BR-083). It is not a booking line: it does not
 * enter the suggested price, and BookingProfit subtracts it until the booking's payable exists (payable_id is set on confirmation).
 */
class BookingExternalPayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['booking_id', 'name', 'payee', 'amount_fils', 'payable_id', 'sort_order'];

    protected function casts(): array
    {
        return [
            'amount_fils' => Fils::class,
            'sort_order' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }
}
