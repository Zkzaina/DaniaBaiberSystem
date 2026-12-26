<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A manual adjustment of a salary statement («تسوية» on COM-02, US-082): a signed amount in fils, soft-deleted. */
class PayrollAdjustment extends Model
{
    use SoftDeletes, Versioned;

    protected $fillable = ['payroll_sheet_id', 'label', 'amount_fils'];

    protected function casts(): array
    {
        return [
            'amount_fils' => 'integer',
        ];
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(PayrollSheet::class, 'payroll_sheet_id');
    }
}
