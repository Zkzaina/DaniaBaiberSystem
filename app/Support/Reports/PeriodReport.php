<?php

namespace App\Support\Reports;

use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\LineType;
use App\Models\Booking;
use App\Support\AmmanTime;
use App\Support\BookingAgenda;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * RPT-03 · تقرير التنظيم لفترة (US-078): the counted bookings of a period, grouped by day (BR-144). A day with no booking
 * does not appear. The screen, the print and the Excel file all read this class; nothing here reads a price, a cost or a
 * fee (BR-071). The rules are the same as the day report's (A-24): no draft, no cancelled booking, no booking postponed
 * without a date.
 */
final class PeriodReport
{
    /** CMP-11: an export above this many rows is refused (E-020). */
    public const MAX_EXPORT_ROWS = 10_000;

    /** The Excel columns, in the order of the screen. */
    public const HEADER = [
        'التاريخ', 'الوقت', 'رقم الحجز', 'النوع', 'نوع المناسبة', 'العميل', 'المكان', 'الفرع',
        'الكوشة أو الباقة', 'عدد الفريق', 'غير المؤكد', 'الحالة',
    ];

    /**
     * @param  list<string>  $types  BookingType values; empty = every type
     * @return array{
     *     from: CarbonImmutable, to: CarbonImmutable, branchId: ?int, responsibleId: ?int,
     *     days: list<array{date: CarbonImmutable, rows: list<array<string, mixed>>}>, total: int, empty: bool
     * }
     */
    public static function build(CarbonImmutable $from, CarbonImmutable $to, ?int $branchId, array $types, ?int $responsibleId): array
    {
        $rows = self::bookingsOf($from, $to, $branchId, $types, $responsibleId)
            ->map(fn (Booking $b) => self::row($b))
            ->values()
            ->all();

        // the rows keep the order of the query (by start, then number), so each day's rows are in order too
        $days = [];
        foreach ($rows as $row) {
            $days[$row['day']] ??= ['date' => $row['date'], 'rows' => []];
            $days[$row['day']]['rows'][] = $row;
        }

        return [
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'responsibleId' => $responsibleId,
            'days' => array_values($days),
            'total' => count($rows),
            'empty' => $rows === [],
        ];
    }

    /** Whether an export with this many rows is refused (E-020). */
    public static function exceedsExport(int $rows): bool
    {
        return $rows > self::MAX_EXPORT_ROWS;
    }

    /**
     * The Excel rows: one row per booking, in the order of the screen (AC-4).
     *
     * @param  array{days: list<array{date: CarbonImmutable, rows: list<array<string, mixed>>}>}  $report
     * @return list<list<string|int>>
     */
    public static function exportRows(array $report): array
    {
        $rows = [];
        foreach ($report['days'] as $day) {
            foreach ($day['rows'] as $r) {
                $rows[] = [
                    AmmanTime::date($r['date']), $r['time'], $r['number'], $r['type'], $r['event'], $r['customer'],
                    $r['place'], $r['branch'], $r['items'], $r['team'], $r['unconfirmed'], $r['status'],
                ];
            }
        }

        return $rows;
    }

    /** The counted bookings of the period, in the order: by the start time, then by booking number. */
    public static function bookingsOf(CarbonImmutable $from, CarbonImmutable $to, ?int $branchId, array $types, ?int $responsibleId): Collection
    {
        $query = Booking::query()
            ->when($branchId !== null, fn (Builder $q) => $q->where('branch_id', $branchId))
            ->when($types !== [], fn (Builder $q) => $q->whereIn('type', $types))
            ->when($responsibleId !== null, fn (Builder $q) => $q->where('responsible_user_id', $responsibleId));

        return BookingAgenda::counted(BookingAgenda::between($query, $from, $to))
            ->with(['branch:id,name', 'customer:id,name', 'eventType:id,name', 'items', 'assignments'])
            ->orderBy('list_at')->orderBy('number')
            ->get();
    }

    /** @return array<string, mixed> */
    private static function row(Booking $b): array
    {
        $date = $b->list_at->setTimezone(AmmanTime::ZONE);
        $team = $b->assignments;

        return [
            'bookingId' => $b->id,
            'day' => $date->toDateString(),
            'date' => CarbonImmutable::instance($date),
            'time' => $b->starts_at === null
                ? '—'
                : AmmanTime::time($b->starts_at->setTimezone(AmmanTime::ZONE)->format('H:i')),
            'number' => (string) $b->number,
            'type' => (string) $b->type->label(),
            'event' => $b->type === BookingType::Event ? (string) ($b->eventType?->name ?? '') : '',
            'customer' => (string) ($b->customer?->name ?: '—'),
            'place' => (string) ($b->venue ?: $b->address ?: '—'),
            'branch' => (string) ($b->branch?->name ?? ''),
            'items' => self::groupItems($b),
            'team' => $team->count(),
            'unconfirmed' => $team->where('confirmation_status', ConfirmationStatus::Unconfirmed)->count(),
            'status' => (string) $b->status->label(),
        ];
    }

    /** The kosha and package names of the booking, joined; «—» when it has neither. */
    private static function groupItems(Booking $b): string
    {
        $names = $b->items
            ->filter(fn ($item) => in_array($item->line_type, [LineType::Kosha, LineType::Package], true))
            ->pluck('name_snapshot')
            ->filter(fn ($name) => (string) $name !== '')
            ->values();

        return $names->isEmpty() ? '—' : $names->implode('، ');
    }
}
