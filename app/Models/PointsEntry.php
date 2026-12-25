<?php

namespace App\Models;

use App\Enums\PointsKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the customer's loyalty points book (customer_points_ledger, US-083). Rows are never edited. */
class PointsEntry extends Model
{
    protected $table = 'customer_points_ledger';

    protected $fillable = [
        'customer_id', 'kind', 'points', 'booking_id', 'payment_id', 'transaction_id',
        'earn_amount_fils', 'points_per_jod', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PointsKind::class,
            'points' => 'integer',
            'earn_amount_fils' => 'integer',
            'points_per_jod' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
