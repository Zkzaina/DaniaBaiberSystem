<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer payment on a booking (FSD §10 booking_payments). Each one has exactly one revenue entry
 * (transaction, A-104) and is cancelled through it, so the row itself is never edited or deleted:
 * no updated_at, no soft delete, no version (as in the ERD). branch_id is the box that received it.
 */
class BookingPayment extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'booking_id', 'branch_id', 'kind', 'method', 'amount_fils', 'paid_at', 'received_by', 'transaction_id', 'points_used', 'points_per_jod',
        'reference_no', 'note',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'method' => PaymentMethod::class,
            'amount_fils' => Fils::class,
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The box that received the payment. */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
