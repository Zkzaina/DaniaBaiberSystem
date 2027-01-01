<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\Booking;
use App\Models\BookingSecurity;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingProfit;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-01 · قائمة الحجوزات (US-049): every booking of both branches for SA, AD and EM (BR-003), never WH (BR-004).
 * Quick chips, search (number, customer name and number, venue), filters, sort, pages and export (CMP-02, 03, 11).
 * Tags «بدون فري لانسر» (BR-045) and «غير مؤكد» (BR-055); the remaining amount is red when above 0 and the
 * booking is within 7 days or past.
 */
class BookingsPage extends Component
{
    use WithList {
        listView as private baseListView;
    }

    /** Quick chips, as the prototype: key => label. «القادمة» is the default. */
    public const QUICK = [
        'up' => 'القادمة', 'today' => 'اليوم', 'draft' => 'المسودات',
        'done' => 'المنتهية', 'cancel' => 'الملغاة', 'all' => 'الكل',
    ];

    /** Statuses that count as coming up (with a date from today on). */
    private const UPCOMING = ['confirmed', 'postponed', 'delivered'];

    /** Statuses whose booking can still be edited (prototype B.can 'edit'). */
    public const EDITABLE = ['draft', 'confirmed', 'postponed', 'delivered', 'returned'];

    #[Locked]
    public string $quick = 'up';

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $quick = session($this->listSessionKey().'.quick');
        $this->quick = isset(self::QUICK[$quick]) ? $quick : 'up';

        // DSH-01 (US-062): a card opens the list with its chip and filters in the address, as FIN-04 does for FIN-01
        $q = request()->query();
        if (array_intersect_key($q, array_flip(['quick', 'flags', 'type', 'branch']))) {
            $this->quick = isset(self::QUICK[$q['quick'] ?? null]) ? $q['quick'] : 'up';
            $this->filters = array_filter([
                'flags' => isset($q['flags']) ? array_values((array) $q['flags']) : null,
                'type' => isset($q['type']) ? array_values((array) $q['type']) : null,
                'branch' => isset($q['branch']) ? [(string) $q['branch']] : null,
            ]);
            $this->search = '';
            $this->rememberList();
        }
    }

    /** A quick chip: applies its condition, drops the other chip and goes back to its default order. */
    public function setQuick(string $key): void
    {
        if (! isset(self::QUICK[$key])) {
            return;
        }
        $this->quick = $key;
        $this->sort = null;
        $this->restartList();
    }

    /** «ترتيب» on a phone (prototype): the chosen column, its natural order. */
    public function sortPick(string $key): void
    {
        if (! isset($this->sortableColumns()[$key])) {
            return;
        }
        $this->sort = $key;
        $this->dir = $key === 'date' && $this->ascending() ? 'asc' : 'desc';
        $this->restartList();
    }

    protected function rememberList(): void
    {
        session()->put($this->listSessionKey(), [
            'search' => $this->search, 'filters' => $this->filters,
            'sort' => $this->sort, 'dir' => $this->dir, 'perPage' => $this->perPage,
            'quick' => $this->quick,
        ]);
    }

    protected function listName(): string
    {
        return 'الحجوزات';
    }

    protected function listQuery(): Builder
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();

        $query = Booking::query()
            ->leftJoin('customers', 'customers.id', '=', 'bookings.customer_id')
            ->select('bookings.*')
            ->with(['customer:id,name,phone,whatsapp', 'branch:id,name', 'eventType:id,name', 'responsible:id,name', 'creator:id,name'])
            ->withCount([
                'assignments',
                'assignments as unconfirmed_team_count' => fn (Builder $q) => $q->where('confirmation_status', ConfirmationStatus::Unconfirmed->value),
                'items as unconfirmed_supplier_count' => fn (Builder $q) => $q->where('line_type', LineType::ExternalItem->value)->whereNull('supplier_confirmed_at'),
            ])
            ->withSum('items as suggested_fils', 'total_fils');

        // the quick chip (A-24: a draft never shows in «القادمة» or «اليوم»)
        match ($this->quick) {
            'up' => $query->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->whereIn('bookings.status', self::UPCOMING)->where('bookings.list_at', '>=', $today))
                ->orWhere(fn (Builder $q) => $q->where('bookings.status', 'postponed')->whereNull('bookings.list_at'))),
            'today' => $query->whereNotIn('bookings.status', ['draft', 'cancelled'])
                ->where('bookings.list_at', '>=', $today)->where('bookings.list_at', '<', $today->addDay()),
            'draft' => $query->where('bookings.status', 'draft'),
            'done' => $query->where('bookings.status', 'completed'),
            'cancel' => $query->where('bookings.status', 'cancelled'),
            default => null,
        };

        return $query;
    }

    protected function listColumns(): array
    {
        return [
            Column::make('number', 'رقم الحجز')->sortable('bookings.number'),
            Column::make('type', 'النوع')->value(fn (Booking $b) => $b->type->label()),
            Column::make('event_type', 'نوع المناسبة')->value(fn (Booking $b) => $b->eventType?->name),
            Column::make('date', 'التاريخ والوقت')->sortable('bookings.list_at')->value(fn (Booking $b) => self::when($b)),
            Column::make('customer', 'العميل')->value(fn (Booking $b) => self::customerName($b)),
            Column::make('branch', 'الفرع')->value(fn (Booking $b) => $b->branch?->name),
            Column::make('venue', 'المكان'),
            Column::make('status', 'الحالة')->value(fn (Booking $b) => $b->status->label()),
            Column::make('tags', 'الوسوم')->value(fn (Booking $b) => implode('، ', array_map(fn ($t) => __('statuses.tag.'.$t), $this->tags($b)))),
            Column::make('responsible', 'المسؤولة')->value(fn (Booking $b) => $b->responsible?->name),
            Column::make('final_price_fils', 'السعر النهائي')->money()->sortable('bookings.final_price_fils'),
            // empty in the Excel file for a cancelled booking, as «—» on the screen (BookingBalance::showsRemaining)
            Column::make('remaining_fils', 'المتبقي')->money()->sortable('bookings.remaining_fils')
                ->value(fn (Booking $b) => BookingBalance::showsRemaining($b) ? (int) $b->remaining_fils : null),
            Column::make('created_at', 'تاريخ الإنشاء')->exportOnly()->sortable('bookings.created_at')
                ->value(fn (Booking $b) => AmmanTime::date($b->created_at)),
        ];
    }

    /** CMP-11 «الحجوزات», in the prototype's order, with the FSD extra columns. */
    protected function listExportColumns(): array
    {
        $c = collect($this->listColumns())->keyBy('key');

        return [
            $c['number'],
            Column::make('type_x', 'نوع الحجز')->exportOnly()->value(fn (Booking $b) => $b->type->label()),
            $c['event_type'],
            Column::make('day', 'التاريخ')->exportOnly()->value(fn (Booking $b) => $b->list_at ? AmmanTime::date($b->list_at) : null),
            Column::make('time', 'الوقت')->exportOnly()->value(fn (Booking $b) => $b->starts_at ?? $b->delivery_at
                ? AmmanTime::time(($b->starts_at ?? $b->delivery_at)->format('H:i')) : null),
            Column::make('return', 'تاريخ الإرجاع')->exportOnly()->value(fn (Booking $b) => $b->return_at ? AmmanTime::date($b->return_at) : null),
            $c['customer'], $c['branch'], $c['venue'],
            Column::make('status_x', 'الحالة')->exportOnly()->value(fn (Booking $b) => $b->status->label()),
            $c['tags'], $c['responsible'],
            Column::make('creator', 'مثبّتة الحجز')->exportOnly()->value(fn (Booking $b) => $b->creator?->name),
            Column::make('suggested_fils', 'السعر المقترح')->exportOnly()->money()->value(fn (Booking $b) => (int) $b->suggested_fils),
            $c['final_price_fils'],
            Column::make('paid_fils', 'المدفوع')->exportOnly()->money(),
            $c['remaining_fils'],
            Column::make('security_fils', 'التأمين')->exportOnly()->money()->value(fn (Booking $b) => (int) $b->getAttribute('security_fils')),
            Column::make('fines_fils', 'الغرامات')->exportOnly()->money(),
            // empty for a cancelled booking, as «—» on BKG-07 (BookingProfit::shown)
            Column::make('profit_fils', 'الربح')->exportOnly()->money()
                ->value(fn (Booking $b) => BookingProfit::shown($b) ? (int) $b->getAttribute('profit_fils') : null),
            Column::make('cancel_reason', 'سبب الإلغاء')->exportOnly(),
            $c['created_at'],
        ];
    }

    /** The rows of the export with their security deposit and their profit (BR-084), read a chunk at a time. */
    protected function listExportRows(Builder $query): iterable
    {
        return $query->lazy(500)->chunk(500)->flatMap(function ($rows) {
            $rows = $rows->values();
            $profits = BookingProfit::forMany($rows);
            $security = BookingSecurity::query()->whereIn('booking_id', $rows->pluck('id'))->whereNull('cancelled_at')->pluck('amount_fils', 'booking_id');

            return $rows->each(fn (Booking $b) => $b->setAttribute('profit_fils', $profits[$b->id]['total'])
                ->setAttribute('security_fils', (int) ($security[$b->id] ?? 0)));
        });
    }

    protected function listSearchColumns(): array
    {
        return ['bookings.number', 'bookings.venue_search', 'customers.name_search', 'customers.phone'];
    }

    protected function listFilters(): array
    {
        $staff = User::query()->whereIn('role', [Role::AD->value, Role::EM->value])->orderBy('name')->pluck('name', 'id')->all();
        $userId = (int) auth()->id();

        return [
            Filter::multi('status', 'الحالة', collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('bookings.status', $v)),
            Filter::multi('type', 'نوع الحجز', collect(BookingType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('bookings.type', $v)),
            Filter::multi('event_type', 'نوع المناسبة', EventType::query()->ordered()->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('bookings.event_type_id', $v)),
            Filter::one('branch', 'الفرع', Branch::query()->orderBy('sort')->orderBy('id')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->where('bookings.branch_id', $v[0])),
            Filter::one('responsible', 'المسؤولة', $staff)
                ->using(fn (Builder $q, array $v) => $q->where('bookings.responsible_user_id', $v[0])),
            Filter::one('creator', 'مثبّتة الحجز', $staff)
                ->using(fn (Builder $q, array $v) => $q->where('bookings.created_by', $v[0])),
            Filter::multi('flags', 'أخرى', [
                'mine' => 'حجوزاتي فقط', 'nofl' => 'بدون فري لانسر', 'unconf' => 'غير مؤكد',
                'rem' => 'عليه مبلغ متبقٍ', 'wh' => 'فيه أغراض من المستودع',
            ])->using(function (Builder $q, array $v) use ($userId) {
                foreach ($v as $flag) {
                    match ($flag) {
                        // A-59: the follower, the creator or a member of the team
                        'mine' => $q->where(fn (Builder $q) => $q->where('bookings.responsible_user_id', $userId)
                            ->orWhere('bookings.created_by', $userId)
                            ->orWhereHas('assignments', fn (Builder $a) => $a->where('user_id', $userId))),
                        'nofl' => self::whereNoFreelancer($q),
                        // a team member not yet marked «مؤكد»
                        'unconf' => $q->whereHas('assignments', fn (Builder $a) => $a->where('confirmation_status', ConfirmationStatus::Unconfirmed->value)),
                        'rem' => $q->where('bookings.remaining_fils', '>', 0)->where('bookings.status', '!=', 'cancelled'),
                        // own stock lines (items and koshas); their warehouse location joins with US-026 and US-024
                        'wh' => $q->whereHas('items', fn (Builder $i) => $i->whereIn('line_type', [LineType::InventoryItem->value, LineType::Kosha->value])),
                        default => null,
                    };
                }
            }),
            Filter::period('period', 'الفترة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn ($q, $from) => $q->where('bookings.list_at', '>=', CarbonImmutable::parse($from, AmmanTime::ZONE)->startOfDay()))
                ->when($v['to'] ?? '', fn ($q, $to) => $q->where('bookings.list_at', '<', CarbonImmutable::parse($to, AmmanTime::ZONE)->startOfDay()->addDay()))),
        ];
    }

    /** «لا توجد حجوزات بعد.» only when there is no booking at all; an empty chip shows «لا توجد نتائج مطابقة.». */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! $view['narrowed'] && $this->quick !== 'all') {
            $view['narrowed'] = Booking::query()->exists();
        }

        return $view;
    }

    /** «القادمة» and «اليوم» by date ascending, the other chips descending. */
    protected function listDefaultSort(): array
    {
        return ['date', $this->ascending() ? 'asc' : 'desc'];
    }

    private function ascending(): bool
    {
        return in_array($this->quick, ['up', 'today'], true);
    }

    /* ---------- what a row shows ---------- */

    /** BR-045: a confirmed event booking from today on with nobody assigned. */
    public static function whereNoFreelancer(Builder $q): Builder
    {
        return $q->where('bookings.type', BookingType::Event->value)
            ->where('bookings.status', BookingStatus::Confirmed->value)
            ->where('bookings.list_at', '>=', CarbonImmutable::now(AmmanTime::ZONE)->startOfDay())
            ->whereDoesntHave('assignments');
    }

    /** @return list<'nofl'|'unconf'> */
    public static function tags(Booking $b): array
    {
        $now = CarbonImmutable::now(AmmanTime::ZONE);
        $tags = [];

        if ($b->type === BookingType::Event && $b->status === BookingStatus::Confirmed
            && $b->list_at && $b->list_at->gte($now->startOfDay()) && (int) $b->assignments_count === 0) {
            $tags[] = 'nofl';
        }

        // BR-055: a team member or supplier not confirmed, with the booking within the alert hours (SET-01, 48)
        $hours = max(1, Settings::int('alert_hours'));
        if ($b->list_at && $b->list_at->gte($now) && $b->list_at->lte($now->addHours($hours))
            && ((int) $b->unconfirmed_team_count + (int) $b->unconfirmed_supplier_count) > 0
            && ! in_array($b->status, [BookingStatus::Cancelled, BookingStatus::Completed, BookingStatus::Draft], true)) {
            $tags[] = 'unconf';
        }

        return $tags;
    }

    /** Red when something is left to pay and the booking is within 7 days or past (not cancelled). */
    public static function remainingIsLate(Booking $b): bool
    {
        if ((int) $b->remaining_fils <= 0 || ! $b->list_at || $b->status === BookingStatus::Cancelled) {
            return false;
        }

        return CarbonImmutable::now(AmmanTime::ZONE)->startOfDay()->diffInDays($b->list_at->copy()->startOfDay(), false) <= 7;
    }

    public static function customerName(Booking $b): string
    {
        return $b->customer?->displayName() ?? 'بدون عميل';
    }

    /** The date and time as the prototype shows them (rental: hand-over ← return). */
    public static function when(Booking $b): string
    {
        $t = fn (?\DateTimeInterface $d) => $d ? AmmanTime::time($d->format('H:i')) : '';

        if ($b->type === BookingType::Rental) {
            if (! $b->delivery_at) {
                return 'بلا موعد';
            }

            return trim(AmmanTime::date($b->delivery_at).' '.$t($b->delivery_at)).($b->return_at ? ' ← '.AmmanTime::date($b->return_at).' '.$t($b->return_at) : '');
        }

        $day = $b->starts_at ?? $b->event_date;
        if (! $day) {
            return 'بلا موعد';
        }

        return AmmanTime::date($day).($b->starts_at ? ' · '.$t($b->starts_at).($b->ends_at ? ' – '.$t($b->ends_at) : '') : '');
    }

    /**
     * The same date and time on the two lines of the table's column (the prototype's when2): the day over its times, or the
     * hand-over over the return.
     *
     * @return list<string>
     */
    public static function whenLines(Booking $b): array
    {
        $when = self::when($b);

        return $b->type === BookingType::Rental
            ? explode("\n", str_replace(' ← ', "\n← ", $when))
            : explode(' · ', $when, 2);
    }

    /**
     * Where «⋮ تعديل» and BKG-07 «تعديل» go: the event form for an event draft (US-030) and for a confirmed or postponed
     * event (US-087a), the henna (US-045), rental and sale forms.
     */
    public static function editUrl(Booking $b): ?string
    {
        if (! in_array($b->status->value, self::EDITABLE, true)) {
            return null;
        }

        if ($b->type === BookingType::Henna) {
            return route('bkg04', $b->id);
        }
        if ($b->status === BookingStatus::Postponed && $b->postponed_without_date) {
            return null;   // its date comes first, in BKG-13 (US-040)
        }

        return match ($b->type) {
            BookingType::Rental => route('bkg05', $b->id),
            BookingType::Sale => route('bkg06', $b->id),
            default => route('bkg03', $b->id),
        };
    }

    /**
     * BKG-01 «تقرير اليوم» (US-077, BKG-01 #18): RPT-02 for the day of the period filter when it is one day, else today.
     */
    public function dayReportUrl(): string
    {
        $period = $this->filters['period'] ?? [];
        $from = (string) ($period['from'] ?? '');
        $day = $from !== '' && $from === (string) ($period['to'] ?? '')
            ? $from
            : CarbonImmutable::now(AmmanTime::ZONE)->toDateString();

        return route('rpt02', ['date' => $day]);
    }

    /**
     * BKG-01 «تقرير لفترة» (US-078, BKG-01 #19): RPT-03 for the period of the filter (from and to), or the default period.
     */
    public function periodReportUrl(): string
    {
        $period = $this->filters['period'] ?? [];
        $from = (string) ($period['from'] ?? '');
        $to = (string) ($period['to'] ?? '');

        return route('rpt03', array_filter(['from' => $from, 'to' => $to], fn ($v) => $v !== ''));
    }

    public function render()
    {
        return view('livewire.bookings.bookings')
            ->layout('components.layouts.app', ['title' => 'الحجوزات', 'screen' => 'BKG-01']);
    }
}
