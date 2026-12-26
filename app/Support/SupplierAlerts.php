<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Notification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * US-028 · N-21 (BR-162, WF-97), checked every hour by the scheduler: a supplier not marked as confirmed yet on a confirmed
 * booking that starts within SET-07 alert_hours (default 48, read at each run). It goes to the booking's follower, in the
 * application only, and opens BKG-07.
 *
 * One notice for each booking and supplier, whatever the number of his items and even if the follower changes since: the key
 * is kept on the notice (notifications.alert_key, unique), so an hourly run never repeats it.
 */
final class SupplierAlerts
{
    public const CODE = 'N-21';

    /** Runs one check at $now (Amman time). Returns how many notices were written in this run. */
    public static function runDue(CarbonImmutable $now): int
    {
        $now = $now->setTimezone(AmmanTime::ZONE);
        $until = $now->addHours(max(1, Settings::int('alert_hours')));
        $unconfirmed = fn ($q) => $q->where('line_type', LineType::ExternalItem->value)
            ->whereNotNull('supplier_id')->whereNull('supplier_confirmed_at');

        $count = 0;
        Booking::query()
            ->where('status', BookingStatus::Confirmed->value)
            ->where('list_at', '>=', $now)->where('list_at', '<=', $until)
            ->whereHas('items', $unconfirmed)
            ->with(['responsible', 'items' => fn ($q) => $unconfirmed($q)->with('supplier:id,name')])
            ->orderBy('id')
            ->get()
            ->each(function (Booking $b) use (&$count) {
                foreach ($b->items->groupBy('supplier_id') as $items) {
                    $count += self::alert($b, $items);
                }
            });

        return $count;
    }

    /** The booking's N-21 notices are read once a supplier of it is confirmed (BKG-07 #26). */
    public static function markRead(Booking $b): void
    {
        Notification::query()->where('code', self::CODE)->where('alert_key', 'like', self::key($b).'%')
            ->whereNull('read_at')->update(['read_at' => now()]);
    }

    /** @param  Collection<int, BookingItem>  $items  what one supplier brings to the booking */
    private static function alert(Booking $b, Collection $items): int
    {
        $supplier = $items->first()->supplier;
        $key = self::key($b).$supplier->id;
        if ($b->responsible === null || Notification::query()->where('alert_key', 'like', $key.'|%')->exists()) {
            return 0;
        }

        return Notices::send($b->responsible, self::CODE, [
            'الاسم' => $supplier->name,
            'رقم_الحجز' => (string) $b->number,
            'التاريخ' => AmmanTime::date($b->list_at),
        ], route('bkg07', $b->id), alertKey: $key);
    }

    /** «N-21|booking:12|supplier:»: the supplier's id comes after it, then the recipient's (Notices::send). */
    private static function key(Booking $b): string
    {
        return self::CODE.'|booking:'.$b->id.'|supplier:';
    }
}
