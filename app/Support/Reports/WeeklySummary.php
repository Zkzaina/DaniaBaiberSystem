<?php

namespace App\Support\Reports;

use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\PayableStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Payable;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingAgenda;
use App\Support\BookingProfit;
use App\Support\ReviewIndicators;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * RPT-05 · الملخص الأسبوعي والشهري (US-080): every number of the summary, in one place.
 *
 * A period is a week (Saturday to Friday, the default of the spec) or a calendar month, chosen by the anchor date. The
 * previous period is the same kind of period one step back, so «التغير عن الفترة السابقة» compares like with like.
 *
 * Rules (FSD §9 and the team's review of 22-12-2026):
 *  - sales (KPI-01) are the final prices of the counted bookings by their date (BookingAgenda::counted and between on
 *    list_at): drafts, cancelled bookings and bookings postponed without a date never count (A-24);
 *  - change (KPI-18): whole percent, null («—») when the previous period is zero;
 *  - profit (KPI-09) is BookingProfit over the counted bookings of the period;
 *  - open payables at the end of the period (KPI-10): due payables, the amount still to pay. Split between the freelancers
 *    (freelancer and user_assignment) and the suppliers (external_stock and purchase), as the spec names them;
 *  - upcoming (KPI-19): the counted bookings of the 7 days after the period, with the first 10 of them;
 *  - rating (KPI-12): the reviews sent in the period, average and count;
 *  - commissions: a week lists the commission lines of the bookings confirmed in it (their source day) plus the henna
 *    share for its days; a month lists the month's commission lines, adjustment lines included (team review);
 *  - EM sees her own commission row only (A-11), enforced by the caller's $ownerId.
 */
final class WeeklySummary
{
    public const WEEK = 'week';

    public const MONTH = 'month';

    /** The freelancers' and the suppliers' open payables (KPI-10 split, the spec's item 4). */
    public const FREELANCER_TYPES = ['freelancer', 'user_assignment'];

    public const SUPPLIER_TYPES = ['external_stock', 'purchase'];

    /** The period that holds $anchor: a week from its Saturday to the Friday after, or the whole month. */
    public static function periodOf(string $type, CarbonImmutable $anchor): array
    {
        if ($type === self::WEEK) {
            // Carbon's dayOfWeek: Sunday 0 … Saturday 6, so the Saturday that starts the week is (dow + 1) % 7 days back.
            $from = $anchor->subDays(($anchor->dayOfWeek + 1) % 7)->startOfDay();

            return ['from' => $from, 'to' => $from->addDays(6)];
        }

        return ['from' => $anchor->startOfMonth()->startOfDay(), 'to' => $anchor->endOfMonth()->startOfDay()];
    }

    /** The anchor one period back (a week or a month) or forward. */
    public static function shiftAnchor(string $type, CarbonImmutable $anchor, int $steps): CarbonImmutable
    {
        return $type === self::WEEK
            ? $anchor->addWeeks($steps)
            : $anchor->addMonthsNoOverflow($steps);
    }

    /** KPI-18: the change in whole percent, or null («—») when the previous period is zero. */
    public static function change(int $current, int $previous): ?int
    {
        return $previous === 0 ? null : (int) round(($current - $previous) * 100 / $previous);
    }

    /** The change as the screen writes it: «+25%», «−5%», «0%», or «—». */
    public static function changeText(?int $change): string
    {
        if ($change === null) {
            return '—';
        }

        return ($change > 0 ? '+' : ($change < 0 ? '−' : '')).abs($change).'%';
    }

    /**
     * @param  string  $type  WEEK or MONTH
     * @param  ?int  $branch  null = «الكل»
     * @param  ?int  $ownerId  the staff member whose commission row is shown alone (EM, A-11); null = everyone
     * @return array<string, mixed>
     */
    public static function build(string $type, CarbonImmutable $anchor, ?int $branch, ?int $ownerId): array
    {
        $type = $type === self::WEEK ? self::WEEK : self::MONTH;
        $period = self::periodOf($type, $anchor);
        $prev = self::periodOf($type, self::shiftAnchor($type, $anchor, -1));
        $from = $period['from'];
        $to = $period['to'];

        // the sales and the bookings of the period, counted (A-24)
        $bookings = BookingAgenda::between(self::counted($branch), $from, $to)
            ->orderBy('bookings.list_at')->orderBy('bookings.id')->get();

        $salesNow = self::salesByBranch($from, $to, $branch);
        $salesPrev = self::salesByBranch($prev['from'], $prev['to'], $branch);

        $branches = Branch::query()->when($branch, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('sort')->orderBy('id')->get(['id', 'name']);

        $rows = $branches->map(function (Branch $br) use ($salesNow, $salesPrev) {
            $now = (int) ($salesNow[$br->id] ?? 0);
            $before = (int) ($salesPrev[$br->id] ?? 0);

            return ['id' => $br->id, 'name' => $br->name, 'fils' => $now, 'prev' => $before, 'change' => self::change($now, $before)];
        })->values()->all();

        $total = array_sum(array_column($rows, 'fils'));
        $totalPrev = array_sum(array_column($rows, 'prev'));

        $types = $bookings->groupBy(fn (Booking $b) => $b->type->value)->map(fn (Collection $g, string $t) => [
            'label' => BookingType::from($t)->label(),
            'count' => $g->count(),
        ])->values()->all();

        $upcomingQuery = BookingAgenda::between(self::counted($branch), $to->addDay(), $to->addDays(7))
            ->orderBy('bookings.list_at')->orderBy('bookings.id');
        $upcoming = $upcomingQuery->get();

        $reviews = Review::query()
            ->whereBetween('submitted_at', [$from->startOfDay(), $to->endOfDay()])
            ->when($branch, fn (Builder $q, int $id) => $q->whereHas('booking', fn (Builder $b) => $b->where('branch_id', $id)))
            ->selectRaw('stars, COUNT(*) AS c')->groupBy('stars')->pluck('c', 'stars')
            ->mapWithKeys(fn ($c, $s) => [(int) $s => (int) $c])->all();

        $pending = Transaction::query()
            ->whereDate('box_date', '>=', $from->toDateString())->whereDate('box_date', '<=', $to->toDateString())
            ->where('direction', TransactionDirection::In->value)->where('status', TransactionStatus::Pending->value)
            ->when($branch, fn (Builder $q, int $id) => $q->where('branch_id', $id))
            ->count();

        $commissions = self::commissions($type, $from, $to, $branch, $ownerId);

        return [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'prevFrom' => $prev['from'],
            'prevTo' => $prev['to'],
            'branch' => $branch,
            'sales' => [
                'rows' => $rows,
                'total' => $total,
                'prevTotal' => $totalPrev,
                'change' => self::change($total, $totalPrev),
            ],
            'bookings' => $bookings->count(),
            'types' => $types,
            'profit' => (int) array_sum(array_column(BookingProfit::forMany($bookings), 'total')),
            'open' => [
                'freelancers' => self::openPayables(self::FREELANCER_TYPES, $to, $branch),
                'suppliers' => self::openPayables(self::SUPPLIER_TYPES, $to, $branch),
            ],
            'upcoming' => [
                'count' => (clone $upcomingQuery)->count(),
                'rows' => $upcoming->take(10)->map(fn (Booking $b) => [
                    'id' => $b->id,
                    'number' => (string) $b->number,
                    'date' => $b->list_at ? AmmanTime::date($b->list_at) : '—',
                    'type' => $b->type->label(),
                ])->values()->all(),
            ],
            'rating' => ReviewIndicators::of($reviews),
            'commissions' => $commissions,
            'pending' => $pending,
            'empty' => $bookings->isEmpty() && $commissions['rows'] === [],
        ];
    }

    /**
     * The sheets of the Excel file (S-003): sales, bookings by type and commissions. Money is in fils, written as dinars.
     *
     * @param  array<string, mixed>  $report  what build() returned
     * @return list<array{name: string, header: list<string>, rows: list<list<string|int|null>>, money: list<int>}>
     */
    public static function sheets(array $report): array
    {
        $s = $report['sales'];
        $salesRows = array_map(
            fn (array $r) => [$r['name'], $r['fils'], $r['prev'], $r['change'] ?? '—'],
            $s['rows'],
        );
        $salesRows[] = ['الإجمالي', $s['total'], $s['prevTotal'], $s['change'] ?? '—'];

        $commissionRows = array_map(
            fn (array $r) => [$r['name'], $r['commission'], $r['henna'], $r['total']],
            $report['commissions']['rows'],
        );

        return [
            ['name' => 'المبيعات', 'header' => ['الفرع', 'المبيعات', 'الفترة السابقة', 'التغير %'], 'money' => [1, 2], 'rows' => $salesRows],
            ['name' => 'الحجوزات', 'header' => ['النوع', 'العدد'], 'money' => [], 'rows' => array_map(
                fn (array $t) => [$t['label'], $t['count']],
                $report['types'],
            )],
            ['name' => 'العمولات', 'header' => ['الموظفة', 'العمولات', 'نسبة الحنة', 'الإجمالي'], 'money' => [1, 2, 3], 'rows' => $commissionRows],
        ];
    }

    /** Counted bookings of the branch filter. */
    private static function counted(?int $branch): Builder
    {
        return BookingAgenda::counted(Booking::query()->when($branch, fn (Builder $q, int $id) => $q->where('bookings.branch_id', $id)));
    }

    /** @return array<int, int> branch id => the sum of the final prices of the counted bookings dated in the period */
    private static function salesByBranch(CarbonImmutable $from, CarbonImmutable $to, ?int $branch): array
    {
        return BookingAgenda::between(self::counted($branch), $from, $to)
            ->reorder()->selectRaw('bookings.branch_id AS bid, COALESCE(SUM(bookings.final_price_fils), 0) AS s')
            ->groupBy('bookings.branch_id')->toBase()->get()
            ->mapWithKeys(fn ($r) => [(int) $r->bid => (int) $r->s])->all();
    }

    /** KPI-10 for the given payable types: what is still to pay on the due payables up to the end of the period. */
    private static function openPayables(array $types, CarbonImmutable $to, ?int $branch): int
    {
        return (int) Payable::query()->where('status', PayableStatus::Due->value)
            ->whereIn('type', $types)
            ->whereDate('due_date', '<=', $to->toDateString())
            ->when($branch, fn (Builder $q, int $id) => $q->whereHas('booking', fn (Builder $b) => $b->where('branch_id', $id)))
            ->selectRaw('COALESCE(SUM(amount_fils - paid_fils), 0) AS s')->value('s');
    }

    /**
     * The commission rows of the period, one per staff member. A week uses the lines dated in it (commission and henna);
     * a month uses the month's lines, adjustments included.
     *
     * @return array{rows: list<array{id: int, name: string, commission: int, henna: int, total: int}>, total: array{commission: int, henna: int, total: int}}
     */
    private static function commissions(string $type, CarbonImmutable $from, CarbonImmutable $to, ?int $branch, ?int $ownerId): array
    {
        $lines = Commission::query()
            ->when($type === self::MONTH,
                fn (Builder $q) => $q->where('month', $from->format('Y-m'))
                    ->whereIn('kind', [CommissionKind::Commission->value, CommissionKind::Adjustment->value, CommissionKind::Henna->value]),
                fn (Builder $q) => $q->whereBetween('source_date', [$from->toDateString(), $to->toDateString()])
                    ->whereIn('kind', [CommissionKind::Commission->value, CommissionKind::Henna->value]),
            )
            ->when($ownerId, fn (Builder $q, int $id) => $q->where('user_id', $id))
            ->when($branch, fn (Builder $q, int $id) => $q->whereHas('user', fn (Builder $u) => $u->where('branch_id', $id)))
            ->with('user:id,name')
            ->get();

        $rows = $lines->groupBy('user_id')->map(function (Collection $mine) {
            $commission = (int) $mine->filter(fn (Commission $c) => $c->kind !== CommissionKind::Henna)->sum('amount_fils');
            $henna = (int) $mine->filter(fn (Commission $c) => $c->kind === CommissionKind::Henna)->sum('amount_fils');

            return [
                'id' => (int) $mine->first()->user_id,
                'name' => (string) ($mine->first()->user?->name ?? ''),
                'commission' => $commission,
                'henna' => $henna,
                'total' => $commission + $henna,
            ];
        })->sortBy('name')->values();

        // EM: her own row is always there, even with no line yet (A-11)
        if ($ownerId !== null && $rows->doesntContain('id', $ownerId)) {
            $rows = $rows->push(['id' => $ownerId, 'name' => (string) User::query()->whereKey($ownerId)->value('name'),
                'commission' => 0, 'henna' => 0, 'total' => 0])->values();
        }

        $rows = $rows->all();

        return [
            'rows' => $rows,
            'total' => [
                'commission' => array_sum(array_column($rows, 'commission')),
                'henna' => array_sum(array_column($rows, 'henna')),
                'total' => array_sum(array_column($rows, 'total')),
            ],
        ];
    }
}
