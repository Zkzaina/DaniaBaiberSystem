<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The salary statement of a staff member for a month (payroll_sheets, US-081 A-90; the screen is US-082). */
class PayrollSheet extends Model
{
    protected $fillable = ['user_id', 'month', 'status', 'paid_on', 'paid_by'];

    protected function casts(): array
    {
        return [
            'paid_on' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
