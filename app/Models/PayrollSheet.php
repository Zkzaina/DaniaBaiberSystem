<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The salary statement of a staff member for a month (payroll_sheets, A-90 in US-081; the screen is COM-02, US-082).
 * The four figures are null while it is open; marking it «مصروف» saves them (BR-152, A-66).
 */
class PayrollSheet extends Model
{
    use Versioned;

    protected $fillable = [
        'user_id', 'month', 'status', 'base_salary_fils', 'paid_on', 'paid_by',
        'commission_fils', 'henna_fils', 'adjustments_fils', 'total_fils',
    ];

    protected function casts(): array
    {
        return [
            'paid_on' => 'datetime',
            'base_salary_fils' => 'integer',
            'commission_fils' => 'integer',
            'henna_fils' => 'integer',
            'adjustments_fils' => 'integer',
            'total_fils' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(PayrollAdjustment::class, 'payroll_sheet_id');
    }
}
