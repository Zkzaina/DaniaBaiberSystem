<?php

namespace App\Models;

use App\Enums\CreditDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a customer's credit book (FSD §10 customer_credit_ledger). Written once, never edited. */
class CreditEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'customer_credit_ledger';

    protected $fillable = ['customer_id', 'booking_id', 'direction', 'amount_fils', 'payment_id', 'note', 'is_difference', 'created_by'];

    protected function casts(): array
    {
        return ['direction' => CreditDirection::class, 'amount_fils' => 'integer', 'is_difference' => 'boolean'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(BookingPayment::class, 'payment_id');
    }

    /** The amount with its sign: «+» in, «−» out. */
    public function signedFils(): int
    {
        return $this->direction === CreditDirection::In ? $this->amount_fils : -$this->amount_fils;
    }
}
