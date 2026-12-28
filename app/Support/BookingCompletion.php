<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\ProductStatus;
use App\Enums\WarehouseTaskType;
use App\Exceptions\VersionConflict;
use App\Livewire\Bookings\BookingPage;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Models\WarehouseTaskItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * BKG-15 «تأكيد انتهاء الحجز» (US-042): the one place that closes a booking after its event.
 * - The checks (BKG-15): the remaining is 0 (E-107, blocks), the day has come for an event or a henna (E-108, blocks),
 *   every made-to-order product of a sale is delivered (E-126, blocks; the delivery state comes with US-047), and the
 *   warnings: unconfirmed return tasks and supplier items not returned (W-102, never blocks; BR-038, A-12).
 * - complete() runs in one transaction under a row lock with the version the window opened (E-905). It writes the status
 *   «منتهٍ», and when the customer has a number and SET-07 field 9 is on, a review token (unique, no expiry until used, A-88).
 * - N-12 with the review link goes out after the commit. With no number (BR-031, BR-130) there is no token and no message.
 */
final class BookingCompletion
{
    /**
     * The checks of BKG-15 for this booking.
     *
     * @return array{remaining: int, dayOk: bool, dayRequired: bool, productsOk: bool, warnings: list<string>, blocked: ?string}
     */
    public static function status(Booking $b): array
    {
        $remaining = BookingBalance::remaining($b);
        $dayRequired = in_array($b->type, [BookingType::Event, BookingType::Henna], true);
        $day = $b->starts_at ?? $b->event_date;
        $dayOk = ! $dayRequired || ! $day || ! $day->copy()->startOfDay()->gt(now(AmmanTime::ZONE)->startOfDay());
        $productsOk = self::undeliveredProducts($b) === 0;

        $blocked = match (true) {
            $remaining > 0 => 'E-107',
            ! $dayOk => 'E-108',
            ! $productsOk => 'E-126',
            default => null,
        };

        $returns = self::warnings($b);
        $security = SecurityDeposits::warning($b);   // W-103 (US-038)

        return [
            'remaining' => $remaining,
            'dayOk' => $dayOk,
            'dayRequired' => $dayRequired,
            'productsOk' => $productsOk,
            'returns' => $returns,
            'security' => $security,
            'warnings' => [...$returns, ...array_filter([$security])],
            'blocked' => $blocked,
        ];
    }

    /**
     * @return array<string, mixed> the vars of a blocking message, e.g. E-107's «المتبقي»
     */
    public static function blockedVars(string $code, int $remaining): array
    {
        return $code === 'E-107' ? ['المتبقي' => Money::number($remaining)] : [];
    }

    /**
     * @return bool false when the booking is not confirmed or completed any more
     *
     * @throws VersionConflict E-905 when someone saved the booking after the window opened
     * @throws Refusal E-107, E-108 or E-126 when a check blocks
     */
    public static function complete(Booking $booking, int $openedVersion, ?User $actor): bool
    {
        return DB::transaction(function () use ($booking, $openedVersion, $actor) {
            $b = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ((int) $b->version !== $openedVersion) {
                throw new VersionConflict;
            }
            if (! BookingPage::can($b, 'complete')) {
                return false;
            }

            $status = self::status($b);
            if ($status['blocked'] !== null) {
                throw new Refusal([$status['blocked'], self::blockedVars($status['blocked'], $status['remaining'])]);
            }

            $now = CarbonImmutable::now(AmmanTime::ZONE);
            $phone = self::reviewPhone($b);
            $token = $phone && Settings::bool('auto_review_link') ? Str::random(40) : null;

            $rows = [Audit::row('الحالة', $b->status->label(), BookingStatus::Completed->label())];
            foreach ($status['warnings'] as $warning) {
                $rows[] = Audit::row('تحذير', Audit::NONE, $warning);
            }

            Booking::query()->whereKey($b->id)->update([
                'status' => BookingStatus::Completed->value,
                'completed_at' => $now,
                'review_token' => $token,
                'version' => $b->version + 1,
                'updated_at' => $now,
            ]);
            Audit::log('complete', $b, $rows, $actor);

            $bookingId = $b->id;
            DB::afterCommit(fn () => self::notify($bookingId, $token));

            return true;
        });
    }

    /**
     * W-102: the return tasks not confirmed yet and the supplier items not returned to the supplier (BR-038). Never blocks.
     *
     * @return list<string> the warning texts, one line each
     */
    public static function warnings(Booking $b): array
    {
        $names = [];

        $tasks = WarehouseTask::query()->where('booking_id', $b->id)
            ->where('type', WarehouseTaskType::Return->value)
            ->whereNotIn('status', ['returned', 'cancelled'])->get();
        foreach ($tasks as $task) {
            $items = WarehouseTaskItem::query()->where('task_id', $task->id)->with('item')->get();
            if ($items->isEmpty()) {
                $names[] = 'مهمة '.$task->number;

                continue;
            }
            foreach ($items as $row) {
                $names[] = (string) ($row->item?->name ?? 'مهمة '.$task->number);
            }
        }

        $supplierItems = BookingItem::query()->where('booking_id', $b->id)
            ->where('line_type', LineType::ExternalItem->value)
            ->where('supplier_return_status', '!=', 'returned')->get();
        foreach ($supplierItems as $line) {
            $names[] = (string) $line->name_snapshot;
        }

        if ($names === []) {
            return [];
        }

        return [msg('W-102', ['القائمة' => implode('، ', array_unique($names))])];
    }

    /** The sale's made-to-order products that are not delivered yet (E-126, WF-63, BR-038); nothing else is counted. */
    public static function undeliveredProducts(Booking $b): int
    {
        if ($b->type !== BookingType::Sale) {
            return 0;
        }

        return $b->items()->where('line_type', LineType::Product->value)
            ->whereNotNull('product_status')->where('product_status', '!=', ProductStatus::Delivered->value)
            ->count();
    }

    /** The number the review link goes to: the customer's WhatsApp, else her phone (BR-031). Null without a number. */
    public static function reviewPhone(Booking $b): ?string
    {
        $customer = $b->customer;
        $phone = $customer ? ($customer->whatsapp ?: $customer->phone) : null;

        return filled($phone) ? (string) $phone : null;
    }

    /** N-12 with the review link (BR-130) to the customer, after the commit. */
    private static function notify(int $bookingId, ?string $token): void
    {
        if ($token === null) {
            return;
        }
        $b = Booking::query()->with('customer')->find($bookingId);
        if (! $b || ! $b->customer) {
            return;
        }

        app(Messenger::class)->toRecipient(
            'customer',
            $b->customer->id,
            self::reviewPhone($b),
            'N-12',
            ['رابط_التقييم' => route('review.show', ['token' => $token])],
            $b->id,
        );
    }
}
