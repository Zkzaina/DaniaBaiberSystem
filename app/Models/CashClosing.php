<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A day of a branch box (ERD cash_closings, BR-096). One row per branch and day (unique). The first closing is
 * closed_by and closed_at; a reopening writes reopened_by, reopened_at and reopen_reason; a re-closing writes
 * reclosed_by and reclosed_at (US-068). A day is closed while it has no reopening, or its re-closing comes after it.
 */
class CashClosing extends Model
{
    protected $fillable = [
        'branch_id', 'closing_date', 'totals', 'closed_by', 'closed_at', 'reopened_by', 'reopened_at', 'reopen_reason',
        'reclosed_by', 'reclosed_at',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'totals' => 'array',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'reclosed_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function reclosedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reclosed_by');
    }

    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    /** Whether this row's day is closed now (see the class note). */
    public function isClosedDay(): bool
    {
        return $this->reopened_at === null
            || ($this->reclosed_at !== null && $this->reclosed_at->greaterThanOrEqualTo($this->reopened_at));
    }

    /** The rows of closed days: no reopening, or a re-closing after the reopening. */
    public function scopeClosed(Builder $q): void
    {
        $q->where(fn (Builder $w) => $w->whereNull('reopened_at')
            ->orWhereColumn('reclosed_at', '>=', 'reopened_at'));
    }

    /** E-401: is this box closed on this day? */
    public static function isClosed(int $branchId, \DateTimeInterface $day): bool
    {
        return static::query()
            ->where('branch_id', $branchId)
            ->whereDate('closing_date', $day->format('Y-m-d'))
            ->closed()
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

        return $row !== null && $row->isClosedDay();
    }
}
