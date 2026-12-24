<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\LineType;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingsPage;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The day-by-day work on bookings, as the prototype's Q.counted, Q.mine and the «تحتاج متابعة» card of DSH-02
 * (US-063). One place, because the morning summary N-13 (US-061-a), DSH-01 (US-062) and the calendar (US-064)
 * read the same sets.
 *
 * The date of a booking is bookings.list_at (FSD §9): the start of an event or a henna, the hand-over of a rental,
 * the day of a sale. Everything is in Amman time.
 */
final class BookingAgenda
{
    /** «القادمة», and how near an event with money left to collect has to be: 7 days. */
    public const SOON_DAYS = 7;

    /** Group ح (FSD §9): the bookings that count. Never a draft or a cancelled one (A-24), nor one postponed without a date. */
    public static function counted(Builder $q): Builder
    {
        return $q->where(fn (Builder $q) => $q
            ->whereIn('bookings.status', [
                BookingStatus::Confirmed->value, BookingStatus::Delivered->value,
                BookingStatus::Returned->value, BookingStatus::Completed->value,
            ])
            ->orWhere(fn (Builder $q) => $q->where('bookings.status', BookingStatus::Postponed->value)
                ->where('bookings.postponed_without_date', false)->whereNotNull('bookings.list_at')));
    }

    /** «حجوزاتي» (A-59): the user follows the booking, created it, or is in its team. */
    public static function mine(Builder $q, int $userId): Builder
    {
        return $q->where(fn (Builder $q) => $q
            ->where('bookings.responsible_user_id', $userId)
            ->orWhere('bookings.created_by', $userId)
            ->orWhereHas('assignments', fn (Builder $a) => $a->where('user_id', $userId)));
    }

    /** The bookings dated from one day to another, both included. */
    public static function between(Builder $q, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return $q->where('bookings.list_at', '>=', $from->startOfDay())
            ->where('bookings.list_at', '<', $to->startOfDay()->addDay());
    }

    /** What the tags «بدون فري لانسر» and «غير مؤكد» (BookingsPage::tags) and the team line read. */
    public static function withTeamCounts(Builder $q): Builder
    {
        return $q->withCount([
            'assignments',
            'assignments as unconfirmed_team_count' => fn (Builder $q) => $q->where('confirmation_status', ConfirmationStatus::Unconfirmed->value),
            'items as unconfirmed_supplier_count' => fn (Builder $q) => $q->where('line_type', LineType::ExternalItem->value)->whereNull('supplier_confirmed_at'),
        ]);
    }

    /** Everything <x-booking-card> shows, read with the bookings and not once per card. */
    public static function withCard(Builder $q): Builder
    {
        return self::withTeamCounts($q)->with([
            'customer:id,name,phone,whatsapp',
            'eventType:id,name',
            'items' => fn ($q) => $q->whereIn('line_type', [LineType::Kosha->value, LineType::ExternalItem->value])->orderBy('sort_order')->orderBy('id'),
            'warehouseTasks' => fn ($q) => $q->where('type', WarehouseTaskType::Prep->value)->orderBy('id'),
        ]);
    }

    /**
     * «تحتاج متابعة» (DSH-02 card 2): the user's own bookings from today on that need something, one entry per booking
     * with its reasons in the prototype's order. The tab and the icon of an entry are those of its first reason.
     *
     * @return list<array{booking: Booking, text: string, tab: string, icon: string}>
     */
    public static function followUps(int $userId): array
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
        $hours = max(1, Settings::int('alert_hours'));

        $bookings = self::withTeamCounts(self::mine(self::counted(Booking::query()), $userId))
            ->withCount(['warehouseTasks as ready_prep_count' => fn (Builder $q) => $q
                ->where('type', WarehouseTaskType::Prep->value)->where('status', WarehouseTaskStatus::Ready->value)])
            ->with('customer:id,name')
            ->where('bookings.list_at', '>=', $today)
            ->orderBy('bookings.list_at')->orderBy('bookings.id')
            ->get();

        $out = [];
        foreach ($bookings as $b) {
            $isEvent = $b->type === BookingType::Event;
            $tags = BookingsPage::tags($b);
            $reasons = [];

            if (in_array('nofl', $tags, true)) {
                $reasons[] = ['بدون فري لانسر', 'team', 'drum'];
            }
            if ($b->status === BookingStatus::Confirmed && in_array('unconf', $tags, true)) {
                // the team tab is for events only (BKG-07 #19): elsewhere the supplier's confirmation is on its line
                $reasons[] = [
                    ((int) $b->unconfirmed_team_count + (int) $b->unconfirmed_supplier_count).' غير مؤكد خلال '.$hours.' ساعة',
                    $isEvent ? 'team' : 'lines', 'people',
                ];
            }
            if ($isEvent && (int) $b->remaining_fils > 0 && $b->list_at->lt($today->addDays(self::SOON_DAYS + 1))) {
                $reasons[] = ['متبقٍ '.money((int) $b->remaining_fils), 'payments', 'money'];
            }
            if ((int) $b->ready_prep_count > 0) {
                $reasons[] = ['جاهزية التجهيز وصلت', 'warehouse', 'ware'];
            }

            if ($reasons) {
                $out[] = ['booking' => $b, 'text' => implode(' · ', array_column($reasons, 0)), 'tab' => $reasons[0][1], 'icon' => $reasons[0][2]];
            }
        }

        return $out;
    }

    /**
     * «إنجازي هذا الشهر» (BR-153, KPI-01): the counted bookings the user created whose date is in the current month,
     * and the sum of their final prices. The commission joins them in US-081.
     *
     * @return array{count: int, sales_fils: int}
     */
    public static function monthOf(int $userId): array
    {
        $first = CarbonImmutable::now(AmmanTime::ZONE)->startOfMonth();
        $row = self::between(self::counted(Booking::query()), $first, $first->endOfMonth())
            ->where('bookings.created_by', $userId)
            ->toBase()->selectRaw('COUNT(*) AS n, COALESCE(SUM(final_price_fils), 0) AS sales')->first();

        return ['count' => (int) $row->n, 'sales_fils' => (int) $row->sales];
    }
}
