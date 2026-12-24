<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\InventoryItem;
use Carbon\CarbonImmutable;

/**
 * The one availability check of booking lines (US-034-a review): W-101 when another booking holds a kosha or a rental
 * item at the same time. It counts confirmed and postponed bookings only, never drafts (A-24), uses overlapping times
 * (an existing start before the new end, and an existing end after the new start) and never blocks: the caller shows
 * the warning. A postponed booking with no time yet counts for its whole day. US-034-b, US-040 and US-046 reuse it.
 */
final class BookingConflicts
{
    /**
     * W-101 for a kosha or a stock item line at this time, or null when there is no clash (or the time is not set yet).
     * A stock item's capacity is its quantity less what the other lines of this form hold (BookingLines::heldElsewhere).
     * Products are never checked here (BR-036 names items and koshas only).
     *
     * @param  array<string, int>  $held
     */
    public static function warning(string $lineType, int $refId, string $name, int $qty, array $timing, array $held, ?int $except = null): ?string
    {
        if ($lineType === LineType::Kosha->value) {
            $capacity = 1;
        } elseif ($lineType === LineType::InventoryItem->value) {
            $total = (int) InventoryItem::query()->whereKey($refId)->value('quantity');
            $capacity = max(0, $total - (int) ($held[$lineType.':'.$refId] ?? 0));
        } else {
            return null;
        }

        $clash = self::find($lineType, $refId, max(1, $qty), $capacity, $timing, $except);

        return $clash ? msg('W-101', ['الغرض' => $name, 'الحجز' => $clash['booking']->number, 'المتاح' => $clash['available']]) : null;
    }

    /**
     * The first booking that holds the item at this time, with the quantity still free; null when there is no clash, or
     * when the time is not set on the form yet.
     *
     * @param  array{date: string, start: string, end: string}|array  $timing  Amman local times («Y-m-d H:i:s»)
     * @return array{booking: Booking, available: int}|null
     */
    public static function find(string $lineType, int $refId, int $qty, int $capacity, array $timing, ?int $except = null): ?array
    {
        if (empty($timing['start']) || empty($timing['end'])) {
            return null;
        }
        $start = CarbonImmutable::parse($timing['start'], AmmanTime::ZONE);
        $end = CarbonImmutable::parse($timing['end'], AmmanTime::ZONE);
        $day = $timing['date'] ?? $start->toDateString();

        $held = BookingItem::query()
            ->where('line_type', $lineType)
            ->where('ref_id', $refId)
            ->whereHas('booking', fn ($q) => $q
                ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Postponed->value])
                ->when($except, fn ($q, int $id) => $q->whereKeyNot($id))
                ->where(fn ($w) => $w
                    ->where(fn ($t) => $t->where('starts_at', '<', $end)->where('ends_at', '>', $start))
                    ->orWhere(fn ($t) => $t->whereNull('starts_at')->whereDate('event_date', $day))))
            ->with('booking')
            ->get();

        $taken = (int) $held->sum('qty');
        if ($held->isEmpty() || $taken + $qty <= $capacity) {
            return null;
        }

        return ['booking' => $held->first()->booking, 'available' => max(0, $capacity - $taken)];
    }
}
