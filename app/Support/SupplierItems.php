<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Exceptions\VersionConflict;
use App\Livewire\Bookings\BookingPage;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * US-028 · «المخزون الخارجي»: the items a booking rents from a supplier, from the order to the return (BR-068, WF-74), and
 * the supplier's confirmation (BR-162). The one place for both: INV-05 #3 to #5 and BKG-07 #25 and #26 go through here.
 *
 *  - move(): «مطلوب» → «مستلم من المورد» → «مُرجَع للمورد», one step at a time, with the time of each step.
 *  - confirm(): the supplier of an item, for the whole booking: every item he brings to it, with the time and the user.
 *
 * The states are the values of booking_items.supplier_return_status and their texts are BookingPage::EXTERNAL_STATUS.
 */
final class SupplierItems
{
    public const ORDERED = 'ordered';

    public const RECEIVED = 'received';

    public const RETURNED = 'returned';

    /** An item with no state yet is «مطلوب», as BKG-07 shows it. */
    public static function status(BookingItem $item): string
    {
        return $item->supplier_return_status ?: self::ORDERED;
    }

    /** The only state an item can go to next, or null once it is back with its supplier. */
    public static function next(BookingItem $item): ?string
    {
        return match (self::status($item)) {
            self::ORDERED => self::RECEIVED,
            self::RECEIVED => self::RETURNED,
            default => null,
        };
    }

    /** INV-05 #3 and #4, BKG-07 #25: any booking that is not cancelled. */
    public static function canMove(Booking $b, BookingItem $item): bool
    {
        return $b->status !== BookingStatus::Cancelled && self::next($item) !== null;
    }

    /** INV-05 #5, BKG-07 #26. */
    public static function canConfirm(Booking $b, BookingItem $item): bool
    {
        return $b->status !== BookingStatus::Cancelled && $item->supplier_id !== null && $item->supplier_confirmed_at === null;
    }

    /** What INV-05 lists: the supplier items of every booking that is neither a draft nor cancelled (review change). */
    public static function query(): Builder
    {
        return BookingItem::query()
            ->join('bookings', 'bookings.id', '=', 'booking_items.booking_id')
            ->whereNull('bookings.deleted_at')
            ->whereNotIn('bookings.status', [BookingStatus::Draft->value, BookingStatus::Cancelled->value])
            ->where('booking_items.line_type', LineType::ExternalItem->value);
    }

    /** «الحالة» of INV-05: the items in one of these states. */
    public static function inStatus(Builder $q, array $statuses): Builder
    {
        return $q->whereIn(DB::raw("COALESCE(booking_items.supplier_return_status, '".self::ORDERED."')"), $statuses);
    }

    /** «متأخر»: still «مطلوب» after its pick-up day, or still with us after its return day (whole days, Amman). */
    public static function late(Builder $q): Builder
    {
        $today = self::today();

        return $q->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => self::inStatus($q, [self::ORDERED])->where('booking_items.supplier_receive_at', '<', $today))
            ->orWhere(fn (Builder $q) => self::inStatus($q, [self::RECEIVED])->where('booking_items.supplier_return_at', '<', $today)));
    }

    /** The same rule for one item: late() is its query. */
    public static function isLate(BookingItem $item): bool
    {
        $due = match (self::status($item)) {
            self::ORDERED => $item->supplier_receive_at,
            self::RECEIVED => $item->supplier_return_at,
            default => null,
        };

        return $due !== null && $due->lt(self::today());
    }

    /**
     * Moves an item to its next state. $to is the state the pressed button named: when someone else moved the item, or
     * cancelled the booking, after the page was opened, nothing is written and E-905 shows.
     *
     * @throws Refusal
     * @throws VersionConflict
     */
    public static function move(int $itemId, string $to, User $actor): void
    {
        DB::transaction(function () use ($itemId, $to, $actor) {
            [$b, $item] = self::locked($itemId);
            if (! self::canMove($b, $item) || self::next($item) !== $to) {
                throw new VersionConflict;
            }

            $from = self::status($item);
            $item->forceFill([
                'supplier_return_status' => $to,
                $to === self::RECEIVED ? 'received_from_supplier_at' : 'returned_to_supplier_at' => now(),
            ])->save();

            Audit::log('line_status', $b, [
                Audit::row($item->name_snapshot, BookingPage::EXTERNAL_STATUS[$from], BookingPage::EXTERNAL_STATUS[$to]),
            ], $actor);
        });
    }

    /**
     * Marks the supplier of an item as confirmed on its booking: all the items he brings to it take the time and the user,
     * and the booking's N-21 notices are read. An item confirmed before keeps its first time and user.
     *
     * @throws Refusal
     * @throws VersionConflict
     */
    public static function confirm(int $itemId, User $actor): void
    {
        DB::transaction(function () use ($itemId, $actor) {
            [$b, $item] = self::locked($itemId);
            if ($b->status === BookingStatus::Cancelled || $item->supplier_id === null) {
                throw new VersionConflict;
            }

            $waiting = $b->items()->where('line_type', LineType::ExternalItem->value)
                ->where('supplier_id', $item->supplier_id)->whereNull('supplier_confirmed_at')
                ->lockForUpdate()->get();
            if ($waiting->isEmpty()) {
                return;
            }

            $now = now();
            foreach ($waiting as $line) {
                $line->forceFill(['supplier_confirmed_at' => $now, 'supplier_confirmed_by' => $actor->id])->save();
            }

            Audit::log('confirm_supplier', $b, [Audit::row((string) $item->supplier?->name, 'غير مؤكد', 'مؤكد')], $actor);
            SupplierAlerts::markRead($b);
        });
    }

    /**
     * The booking, then its item, locked in the order the cancellation of a booking locks them.
     *
     * @return array{0: Booking, 1: BookingItem}
     *
     * @throws Refusal E-904 when the item or its booking is gone
     */
    private static function locked(int $itemId): array
    {
        $bookingId = BookingItem::query()->whereKey($itemId)->where('line_type', LineType::ExternalItem->value)->value('booking_id');
        $b = $bookingId ? Booking::query()->lockForUpdate()->find($bookingId) : null;
        $item = $b?->items()->whereKey($itemId)->lockForUpdate()->first();

        if (! $b || ! $item) {
            throw new Refusal(['E-904', []]);
        }

        return [$b, $item];
    }

    private static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
    }
}
