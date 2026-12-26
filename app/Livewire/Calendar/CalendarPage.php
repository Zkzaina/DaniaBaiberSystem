<?php

namespace App\Livewire\Calendar;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingsPage;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\WarehouseTask;
use App\Support\AmmanTime;
use App\Support\BookingAgenda;
use App\Support\WarehouseTasks;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * CAL-01 · «التقويم» (US-064) with CAL-02 «لوحة اليوم» as the day panel of the same page.
 *
 * Staff (SA, AD, EM) see the counted bookings of each day (BR-110): «حجوزاتي فقط / الكل», branch, event type and booking
 * type (BR-111). The week starts on Saturday (review change). A booking's day is its list_at (FSD §9).
 *
 * Warehouse (WH) sees only its tasks (BR-004): a preparation task counts on its booking's day, a return task on its
 * due day. Everything for WH is read from warehouse_tasks on the server; no customer, price, booking or filter is in
 * what it receives. Nothing here writes: no audit line, no message.
 */
class CalendarPage extends Component
{
    private const SESSION = 'cal01';

    /** The grid's columns, Saturday first. */
    public const WEEKDAYS = ['السبت', 'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'];

    /** The filters, kept for the session (CMP-02). Strings, so an empty choice from a select is never a type error. */
    public bool $mine = false;

    public string $branch = '';

    public string $eventType = '';

    public string $type = '';

    /** The month shown, Y-m. */
    #[Locked]
    public string $month = '';

    /** The day open in CAL-02, Y-m-d, or null. */
    #[Locked]
    public ?string $day = null;

    public function mount(): void
    {
        $this->month = self::nowAmman()->format('Y-m');

        if (! $this->isWarehouse()) {
            $kept = (array) session(self::SESSION);
            $this->mine = (bool) ($kept['mine'] ?? false);
            $this->branch = ctype_digit((string) ($kept['branch'] ?? '')) ? (string) $kept['branch'] : '';
            $this->eventType = ctype_digit((string) ($kept['eventType'] ?? '')) ? (string) $kept['eventType'] : '';
            $this->type = BookingType::tryFrom((string) ($kept['type'] ?? '')) ? (string) $kept['type'] : '';
        }
    }

    public function prev(): void
    {
        $this->month = $this->start()->subMonthNoOverflow()->format('Y-m');
    }

    public function next(): void
    {
        $this->month = $this->start()->addMonthNoOverflow()->format('Y-m');
    }

    public function today(): void
    {
        $this->month = self::nowAmman()->format('Y-m');
    }

    /** Opens CAL-02 for a day of the grid. */
    public function openDay(string $day): void
    {
        $this->day = self::parseDay($day) ? $day : null;
    }

    public function closeDay(): void
    {
        $this->day = null;
    }

    /** Keeps the filters for the session (CMP-02); warehouse has none. */
    public function updated(string $name): void
    {
        if (! in_array($name, ['mine', 'branch', 'eventType', 'type'], true) || $this->isWarehouse()) {
            return;
        }

        session()->put(self::SESSION, [
            'mine' => $this->mine,
            'branch' => $this->branch,
            'eventType' => $this->eventType,
            'type' => $this->type,
        ]);
    }

    public function render(): View
    {
        $error = false;
        $cells = [];
        $total = 0;
        $panel = null;

        try {
            [$cells, $total] = $this->grid();
            $panel = $this->day ? $this->dayPanel() : null;
        } catch (Throwable $e) {
            report($e);
            $error = true;
        }

        return view('livewire.calendar.month', [
            'title' => AmmanTime::monthTitle($this->start()),
            'isCurrent' => $this->month === self::nowAmman()->format('Y-m'),
            'isWarehouse' => $this->isWarehouse(),
            'cells' => $cells,
            'total' => $total,
            'panel' => $panel,
            'error' => $error,
            'branches' => $this->isWarehouse() ? collect() : Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            'eventTypes' => $this->isWarehouse() ? collect() : EventType::query()->ordered()->get(['id', 'name']),
            'types' => BookingType::cases(),
            'weekdays' => self::WEEKDAYS,
        ])->layout('components.layouts.app', ['title' => 'التقويم', 'screen' => 'CAL-01']);
    }

    /* ---------- the grid ---------- */

    /**
     * The cells of the shown month, from the Saturday on or before its first day to the end of its last week.
     *
     * @return array{0: list<array<string, mixed>>, 1: int} the cells, and how many items the month holds
     */
    private function grid(): array
    {
        $first = $this->start();
        $offset = ($first->dayOfWeek + 1) % 7; // Saturday is column 0
        $weeks = intdiv($offset + $first->daysInMonth + 6, 7);
        $from = $first->subDays($offset);
        $to = $from->addDays($weeks * 7 - 1);

        $perDay = $this->isWarehouse() ? $this->taskCounts($from, $to) : $this->bookingCounts($from, $to);
        $today = self::nowAmman()->format('Y-m-d');

        $cells = [];
        $total = 0;
        for ($i = 0; $i < $weeks * 7; $i++) {
            $date = $from->addDays($i);
            $key = $date->format('Y-m-d');
            $info = $perDay[$key] ?? ['count' => 0, 'types' => [], 'red' => false];
            if ($date->month === $first->month) {
                $total += $info['count'];
            }

            $cells[] = [
                'date' => $date,
                'key' => $key,
                'in' => $date->month === $first->month,
                'count' => $info['count'],
                'types' => array_keys($info['types']),
                'red' => $info['red'],
                'today' => $key === $today,
                'selected' => $key === $this->day,
            ];
        }

        return [$cells, $total];
    }

    /**
     * Staff: the counted bookings of each day with the filters, plus the red dot of a day with a «بدون فري لانسر»
     * booking (the same rule as the tag, BookingsPage::whereNoFreelancer).
     *
     * @return array<string, array{count: int, types: array<string, int>, red: bool}>
     */
    private function bookingCounts(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $perDay = [];

        $rows = $this->bookingQuery($from, $to)
            ->selectRaw('DATE(bookings.list_at) as day, bookings.type, COUNT(*) as n')
            ->groupByRaw('DATE(bookings.list_at), bookings.type')
            ->get();

        foreach ($rows as $row) {
            $day = (string) $row->day;
            $type = $row->type instanceof BookingType ? $row->type->value : (string) $row->type;
            $perDay[$day] ??= ['count' => 0, 'types' => [], 'red' => false];
            $perDay[$day]['count'] += (int) $row->n;
            $perDay[$day]['types'][$type] = true;
        }

        $red = BookingsPage::whereNoFreelancer($this->bookingQuery($from, $to))
            ->selectRaw('DATE(bookings.list_at) as day')
            ->groupByRaw('DATE(bookings.list_at)')
            ->pluck('day');

        foreach ($red as $day) {
            $perDay[(string) $day] ??= ['count' => 0, 'types' => [], 'red' => false];
            $perDay[(string) $day]['red'] = true;
        }

        return $perDay;
    }

    /**
     * Warehouse: its tasks per day. A preparation task counts on its booking's day (the event date or the rental
     * hand-over, review change); a return task on its due day. Cancelled tasks are left out.
     *
     * @return array<string, array{count: int, types: array<string, int>, red: bool}>
     */
    private function taskCounts(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $prep = WarehouseTask::query()
            ->join('bookings', 'bookings.id', '=', 'warehouse_tasks.booking_id')
            ->where('warehouse_tasks.type', WarehouseTaskType::Prep->value)
            ->where('warehouse_tasks.status', '!=', WarehouseTaskStatus::Cancelled->value)
            ->where('bookings.list_at', '>=', $from->startOfDay())
            ->where('bookings.list_at', '<', $to->startOfDay()->addDay())
            ->selectRaw('DATE(bookings.list_at) as day, COUNT(*) as n')
            ->groupByRaw('DATE(bookings.list_at)')
            ->pluck('n', 'day');

        $return = WarehouseTask::query()
            ->where('type', WarehouseTaskType::Return->value)
            ->where('status', '!=', WarehouseTaskStatus::Cancelled->value)
            ->whereBetween('due_at', [$from->startOfDay(), $to->startOfDay()->addDay()])
            ->selectRaw('DATE(due_at) as day, COUNT(*) as n')
            ->groupByRaw('DATE(due_at)')
            ->pluck('n', 'day');

        $perDay = [];
        foreach ($prep as $day => $n) {
            $perDay[(string) $day] = ['count' => (int) $n, 'types' => [WarehouseTaskType::Prep->value => true], 'red' => false];
        }
        foreach ($return as $day => $n) {
            $info = $perDay[(string) $day] ?? ['count' => 0, 'types' => [], 'red' => false];
            $info['count'] += (int) $n;
            $info['types'][WarehouseTaskType::Return->value] = true;
            $perDay[(string) $day] = $info;
        }

        return $perDay;
    }

    /** The counted bookings between two days, with the filters the user chose. */
    private function bookingQuery(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        $q = BookingAgenda::between(BookingAgenda::counted(Booking::query()), $from, $to);

        if ($this->mine) {
            BookingAgenda::mine($q, (int) auth()->id());
        }
        if ($this->branch !== '') {
            $q->where('bookings.branch_id', (int) $this->branch);
        }
        if ($this->eventType !== '') {
            $q->where('bookings.event_type_id', (int) $this->eventType);
        }
        if ($type = BookingType::tryFrom($this->type)) {
            $q->where('bookings.type', $type->value);
        }

        return $q;
    }

    /* ---------- CAL-02 ---------- */

    /**
     * The day panel. Staff get the day's bookings (the same card as DSH-02) and the buttons; warehouse gets its
     * tasks only: type, time, number of items and status.
     *
     * @return array{key: string, day: CarbonImmutable, bookings: Collection, tasks: list<array<string, mixed>>, canOrg: bool}
     */
    private function dayPanel(): array
    {
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $this->day, AmmanTime::ZONE);
        $start = $day->startOfDay();
        $end = $day->addDay()->startOfDay();

        if ($this->isWarehouse()) {
            $prep = WarehouseTask::query()->withCount('items')->with('booking:id,list_at')
                ->where('type', WarehouseTaskType::Prep->value)
                ->where('status', '!=', WarehouseTaskStatus::Cancelled->value)
                ->whereHas('booking', fn (Builder $b) => $b->where('bookings.list_at', '>=', $start)->where('bookings.list_at', '<', $end))
                ->get()
                ->map(fn (WarehouseTask $t) => [
                    'label' => $t->type->label(), 'at' => $t->booking?->list_at,
                    'items' => $t->items_count, 'status' => $t->status->label(), 'url' => WarehouseTasks::url($t),
                ]);

            $return = WarehouseTask::query()->withCount('items')
                ->where('type', WarehouseTaskType::Return->value)
                ->where('status', '!=', WarehouseTaskStatus::Cancelled->value)
                ->whereBetween('due_at', [$start, $end])
                ->get()
                ->map(fn (WarehouseTask $t) => [
                    'label' => $t->type->label(), 'at' => $t->due_at,
                    'items' => $t->items_count, 'status' => $t->status->label(), 'url' => WarehouseTasks::url($t),
                ]);

            $tasks = $prep->concat($return)
                ->sortBy(fn (array $t) => $t['at']?->format('H:i') ?? '')
                ->values()
                ->map(fn (array $t) => [
                    'label' => $t['label'],
                    'time' => $t['at'] ? AmmanTime::time($t['at']->format('H:i')) : '—',
                    'items' => $t['items'],
                    'status' => $t['status'],
                    'url' => $t['url'],   // WH-02 and WH-03 (US-056)
                ])
                ->all();

            return ['key' => $this->day, 'day' => $day, 'bookings' => collect(), 'tasks' => $tasks, 'canOrg' => false];
        }

        $bookings = BookingAgenda::withCard($this->bookingQuery($day, $day))->orderBy('bookings.list_at')->get();

        // «إصدار التنظيمات» is enabled for a day with a confirmed or completed event booking (review change).
        $canOrg = Booking::query()
            ->where('bookings.type', BookingType::Event->value)
            ->whereIn('bookings.status', [BookingStatus::Confirmed->value, BookingStatus::Completed->value])
            ->where('bookings.list_at', '>=', $start)
            ->where('bookings.list_at', '<', $end)
            ->exists();

        return ['key' => $this->day, 'day' => $day, 'bookings' => $bookings, 'tasks' => [], 'canOrg' => $canOrg];
    }

    /* ---------- helpers ---------- */

    private function isWarehouse(): bool
    {
        return auth()->user()?->role === Role::WH;
    }

    /** The first day of the shown month, in Amman time. */
    private function start(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->month, AmmanTime::ZONE);
    }

    private static function nowAmman(): CarbonImmutable
    {
        return CarbonImmutable::now(AmmanTime::ZONE);
    }

    private static function parseDay(string $day): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && checkdate((int) substr($day, 5, 2), (int) substr($day, 8, 2), (int) substr($day, 0, 4));
    }
}
