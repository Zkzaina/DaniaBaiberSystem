<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\TransactionStatus;
use App\Models\Branch;

/**
 * SET-03 and BR-094 (US-008): a branch cannot be disabled while it has an upcoming booking that is not
 * cancelled, draft or completed (a date from today on, or postponed without a date), or a movement
 * «بانتظار التأكيد» on its box (E-806). The one place this rule lives.
 */
final class BranchDeactivationGuard
{
    public static function blocks(Branch $branch): bool
    {
        $today = now()->startOfDay();   // APP_TIMEZONE is Asia/Amman

        $booking = $branch->bookings()
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Draft->value, BookingStatus::Completed->value])
            ->where(fn ($q) => $q->where('starts_at', '>=', $today)->orWhereNull('starts_at')->orWhere('postponed_without_date', true))
            ->exists();

        return $booking || $branch->transactions()->where('status', TransactionStatus::Pending->value)->exists();
    }
}
