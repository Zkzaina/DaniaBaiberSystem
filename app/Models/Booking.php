<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A booking (FSD §10 bookings). Started by US-005 with the follow-up and commission owner only;
 * the booking stories (US-030 and after) fill in the rest.
 */
class Booking extends Model
{
    use HasFactory, SoftDeletes, Versioned;

    /** «مفتوحة»: the statuses whose follow-up is handed over when the follower is disabled (BR-005). */
    public const OPEN = ['draft', 'confirmed', 'postponed', 'delivered', 'returned'];

    protected $fillable = ['number', 'type', 'status', 'branch_id', 'starts_at', 'responsible_user_id', 'created_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function scopeOpen(Builder $q): void
    {
        $q->whereIn('status', self::OPEN);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
