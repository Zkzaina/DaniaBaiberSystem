<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\CommissionKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A commission line (FSD §10 commissions, BR-150). Written on confirmation (US-036b); COM-01 is US-081. */
class Commission extends Model
{
    protected $fillable = ['user_id', 'month', 'kind', 'booking_id', 'source_date', 'base_fils', 'rate', 'amount_fils'];

    protected function casts(): array
    {
        return [
            'kind' => CommissionKind::class,
            'source_date' => 'date',
            'base_fils' => Fils::class,
            'amount_fils' => Fils::class,
            'rate' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
