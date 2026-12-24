<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A closed day of a branch box (ERD cash_closings, BR-096). Closing and reopening come with US-068;
 * a day is closed while reopened_at is empty.
 */
class CashClosing extends Model
{
    protected $fillable = [
        'branch_id', 'closing_date', 'totals', 'closed_by', 'closed_at', 'reopened_by', 'reopened_at', 'reopen_reason',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'totals' => 'array',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** E-401: is this box closed on this day? */
    public static function isClosed(int $branchId, \DateTimeInterface $day): bool
    {
        return static::query()
            ->where('branch_id', $branchId)
            ->whereDate('closing_date', $day->format('Y-m-d'))
            ->whereNull('reopened_at')
            ->exists();
    }

    /**
     * E-401 inside a database transaction: reads the branch-day closing row FOR UPDATE, so closing that day
     * (US-068, which inserts or updates this row) waits until the caller commits (US-065 review). True when closed.
     */
    public static function lockDay(int $branchId, \DateTimeInterface $day): bool
    {
        $row = static::query()->where('branch_id', $branchId)->whereDate('closing_date', $day->format('Y-m-d'))
            ->lockForUpdate()->first();

        return $row !== null && $row->reopened_at === null;
    }

    public function scopeOpen(Builder $q): void
    {
        $q->whereNull('reopened_at');
    }
}
