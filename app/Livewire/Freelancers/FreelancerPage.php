<?php

namespace App\Livewire\Freelancers;

use App\Enums\BookingStatus;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Concerns\WithList;
use App\Livewire\Concerns\WithPrint;
use App\Livewire\Finance\Concerns\PaysPayables;
use App\Livewire\Freelancers\Concerns\ManagesFreelancers;
use App\Models\BookingAssignment;
use App\Models\Freelancer;
use App\Models\Payable;
use App\Models\Transaction;
use App\Support\AmmanTime;
use App\Support\AuditHistory;
use App\Support\BookingTeam;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Printing\PrintDocument;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * FRL-03 · ملف الفري لانسر وكشفه (US-022): the header card (edit, «تعطيل»/«تفعيل», «حذف», as FRL-01), the figures, and
 * the tabs «الكشف», «التعيينات القادمة» and «السجل» (SA and AD only, CMP-15). SA, AD and EM; WH never.
 *
 * «الكشف» lists what is owed to him: one line per payable of an assignment (BR-053), newest event first, the current
 * month by default. «تسجيل الدفع» and «دفع المحدد» open the window of FIN-02 (PaysPayables). «طباعة الكشف» and «تصدير»
 * hold the filtered lines and nothing about the customer, because the paper may be given to him (A-63).
 */
class FreelancerPage extends Component
{
    use ManagesFreelancers, PaysPayables, WithList;
    use WithPrint { openPrint as private openPreview; }

    public const TABS = ['statement' => 'الكشف', 'upcoming' => 'التعيينات القادمة', 'log' => 'السجل'];

    /** «تاريخ المناسبة» of a line: the booking's day as it is now, else the day the payable is due (A-18). */
    private const DAY = 'COALESCE(DATE(bookings.list_at), payables.due_date)';

    #[Locked]
    public int $freelancerId;

    public string $tab = 'statement';

    /** Every request, Livewire's included: never for WH. */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(int $freelancer): void
    {
        $this->freelancerId = $freelancer;

        // the period starts at the current month (FRL-03), unless this statement kept other filters this session
        if (! session()->has($this->listSessionKey())) {
            $first = CarbonImmutable::now(AmmanTime::ZONE)->startOfMonth();
            $this->filters = ['per' => ['from' => $first->toDateString(), 'to' => $first->endOfMonth()->toDateString()]];
            $this->rememberList();
        }
    }

    /** The tabs this user sees: «السجل» for SA and AD only (CMP-15). */
    public function tabs(): array
    {
        return AuditHistory::allows(auth()->user()) ? self::TABS : array_diff_key(self::TABS, ['log' => true]);
    }

    public function show(string $tab): void
    {
        $this->tab = array_key_exists($tab, $this->tabs()) ? $tab : 'statement';
    }

    /** «حذف» after C-002: to the recycle bin, then back to FRL-01 with S-002. */
    public function delete(): void
    {
        if ($this->deleteFreelancer($this->freelancerId)) {
            session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);
            $this->redirectRoute('frl01');
        }
    }

    /** FRL-02 saved: the header shows the change. */
    #[On('freelancer-saved')]
    public function refreshFreelancer(): void {}

    /* ---------- «الكشف» ---------- */

    /** Each freelancer's statement keeps its own filters for the session, as the prototype. */
    protected function listSessionKey(): string
    {
        return 'lists.'.static::class.'.'.$this->freelancerId;
    }

    /** CMP-11 «كشف_{الاسم}», without the signs a file name cannot hold. */
    protected function listName(): string
    {
        return 'كشف_'.trim(preg_replace('~[\\\\/:*?"<>|]+~u', ' ', (string) Freelancer::whereKey($this->freelancerId)->value('name')));
    }

    /** One line per payable of his assignments; a removed assignment keeps its line, «ملغى» (A-29). */
    protected function listQuery(): Builder
    {
        return Payable::query()
            ->leftJoin('bookings', 'bookings.id', '=', 'payables.booking_id')
            ->where('payables.freelancer_id', $this->freelancerId)
            ->where('payables.type', PayableType::Freelancer->value)
            ->select('payables.*')
            ->selectRaw(self::DAY.' AS event_day')
            ->with([
                'booking:id,number,type,event_type_id', 'booking.eventType:id,name',
                'assignment' => fn ($a) => $a->withTrashed()->with('role:id,name'),
                'transactions' => fn ($t) => $t->where('transactions.status', '!=', TransactionStatus::Cancelled->value)
                    ->orderByDesc('transactions.tx_at')->orderByDesc('transactions.id'),
            ]);
    }

    protected function listColumns(): array
    {
        return [
            Column::make('event_day', 'تاريخ المناسبة')->sortable()->value(fn (Payable $p) => self::day($p)),
            Column::make('booking', 'رقم الحجز')->value(fn (Payable $p) => $p->booking?->number),
            Column::make('event', 'نوع المناسبة')->value(fn (Payable $p) => $p->booking?->eventType?->name),
            Column::make('role', 'الدور')->value(fn (Payable $p) => $p->assignment?->role?->name),
            Column::make('amount_fils', 'المبلغ')->money()->sortable('payables.amount_fils'),
            Column::make('status', 'الحالة')->value(fn (Payable $p) => __('statuses.payable.'.$p->status->value)),
        ];
    }

    /** CMP-11: the list's columns, then what is paid, when and how, each in its own column as the prototype. */
    protected function listExportColumns(): array
    {
        return [
            ...$this->listColumns(),
            Column::make('paid_fils', 'المدفوع')->money()->exportOnly(),
            Column::make('paid_day', 'تاريخ الدفع')->exportOnly()->value(fn (Payable $p) => ($t = self::lastPayment($p)) ? AmmanTime::date($t->box_date) : null),
            Column::make('paid_method', 'الطريقة')->exportOnly()->value(fn (Payable $p) => self::lastPayment($p)?->method?->label()),
        ];
    }

    /** The prototype's search box; FSD FRL-03 says «لا بحث» (team review: follow the prototype). */
    protected function listSearchColumns(): array
    {
        return ['bookings.number'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::period('per', 'الفترة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn ($q, $from) => $q->whereRaw(self::DAY.' >= ?', [$from]))
                ->when($v['to'] ?? '', fn ($q, $to) => $q->whereRaw(self::DAY.' <= ?', [$to]))),
            Filter::multi('st', 'الحالة', collect(PayableStatus::cases())->mapWithKeys(fn ($s) => [$s->value => __('statuses.payable.'.$s->value)])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('payables.status', $v)),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['event_day', 'desc'];
    }

    /** «تاريخ المناسبة» as shown, or null. */
    public static function day(Payable $p): ?string
    {
        return $p->event_day ? AmmanTime::date(CarbonImmutable::parse($p->event_day, AmmanTime::ZONE)) : null;
    }

    /** The latest payment still standing. */
    public static function lastPayment(Payable $p): ?Transaction
    {
        return $p->transactions->first();
    }

    /** «تاريخ الدفع وطريقته», as the prototype: «24/12/2026 · نقداً». */
    public static function paidText(Payable $p): ?string
    {
        $t = self::lastPayment($p);

        return $t ? AmmanTime::date($t->box_date).' · '.$t->method?->label() : null;
    }

    /** Partly paid: still «مستحق», with the tag «مدفوع جزئياً» (A-64). */
    public static function isPartlyPaid(Payable $p): bool
    {
        return $p->status === PayableStatus::Due && (int) $p->paid_fils > 0;
    }

    /**
     * «المستحق», «المدفوع» (a part payment counts) and «المتبقي» = the first less the second; cancelled lines are left
     * out of all three (A-29, A-64). Of the lines shown, and in the figures of the header of all his lines.
     *
     * @return array{due: int, paid: int, remaining: int}
     */
    private static function sums(Builder $payables): array
    {
        $row = $payables->toBase()->cloneWithout(['columns', 'orders'])
            ->where('payables.status', '!=', PayableStatus::Cancelled->value)
            ->selectRaw('COALESCE(SUM(payables.amount_fils), 0) AS due, COALESCE(SUM(payables.paid_fils), 0) AS paid')
            ->first();

        return ['due' => (int) $row->due, 'paid' => (int) $row->paid, 'remaining' => (int) $row->due - (int) $row->paid];
    }

    /** The totals of the lines the filters leave, all pages. */
    public function totals(): array
    {
        return self::sums($this->filteredListQuery());
    }

    /** «تحديد الكل»: ticks every due line of the page shown, or clears them when all are ticked. */
    public function togglePage(): void
    {
        $due = $this->dueOnPage();
        $this->selected = $this->allTicked()
            ? array_values(array_diff($this->selected, $due))
            : array_values(array_unique([...$this->selected, ...$due]));
    }

    public function allTicked(): bool
    {
        $due = $this->dueOnPage();

        return $due !== [] && array_diff($due, $this->selected) === [];
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    /** @return list<string> */
    private function dueOnPage(): array
    {
        return $this->listRows->getCollection()->where('status', PayableStatus::Due)->map(fn (Payable $p) => (string) $p->id)->values()->all();
    }

    /** A line the search or the filters hide, or one that is no longer due, is not ticked any more (prototype). */
    private function dropHiddenTicks(): void
    {
        if ($this->selected === []) {
            return;
        }

        $due = $this->filteredListQuery()->reorder()->where('payables.status', PayableStatus::Due->value)
            ->whereIn('payables.id', array_map('intval', $this->selected))->pluck('payables.id')->all();
        $this->selected = array_values(array_filter($this->selected, fn ($id) => in_array((int) $id, $due, true)));
    }

    /* ---------- «طباعة الكشف» (CMP-12) ---------- */

    /** Nothing to print: the button is disabled, and the server says E-019 (prototype). */
    public function openPrint(): void
    {
        if ($this->listTotal === 0) {
            $this->toast(msg('E-019'), 'e');

            return;
        }

        $this->openPreview();
    }

    /** The filtered lines of all pages, with his name and the period; no customer name or phone (A-63). */
    protected function printDocument(): PrintDocument
    {
        $freelancer = Freelancer::findOrFail($this->freelancerId);
        $period = $this->filters['per'] ?? [];
        $dmy = fn (string $ymd) => AmmanTime::date(CarbonImmutable::parse($ymd, AmmanTime::ZONE));
        $title = 'كشف '.$freelancer->name;
        if ($from = $period['from'] ?? '') {
            $title .= ' — '.$dmy($from).' إلى '.$dmy(($period['to'] ?? '') ?: CarbonImmutable::now(AmmanTime::ZONE)->toDateString());
        }

        return new PrintDocument(
            title: $title,
            html: view('print.freelancer-statement', ['lines' => $this->filteredListQuery()->get()])->render(),
            filename: $this->listName(),
            entity: $freelancer,
        );
    }

    /* ---------- «التعيينات القادمة» ---------- */

    /** His assignments from today on, soonest first, then those of bookings with no date: drafts too, as the prototype. */
    public function upcoming(): Collection
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();

        return BookingAssignment::query()->where('freelancer_id', $this->freelancerId)
            ->whereHas('booking', fn (Builder $b) => $b
                ->whereIn('bookings.status', [
                    BookingStatus::Draft->value, BookingStatus::Confirmed->value, BookingStatus::Postponed->value, BookingStatus::Delivered->value,
                ])
                ->where(fn (Builder $b) => $b->whereNull('bookings.list_at')->orWhere('bookings.list_at', '>=', $today)))
            ->with(['booking.eventType:id,name', 'role:id,name', 'confirmer:id,name'])
            ->get()
            ->sortBy(fn (BookingAssignment $a) => [$a->booking->list_at === null, $a->booking->list_at?->getTimestamp(), $a->id])
            ->values();
    }

    /** «تأشير كمؤكد» is for an assignment he was told about: a draft's message goes out on its confirmation (prototype). */
    public static function canConfirm(BookingAssignment $a): bool
    {
        return $a->booking && $a->booking->status !== BookingStatus::Draft && BookingPage::can($a->booking, 'team');
    }

    /** «تأشير كمؤكد» (#12): the action of BKG-07 #30, S-119. */
    public function confirmAssignment(int $id): void
    {
        $a = BookingAssignment::query()->where('freelancer_id', $this->freelancerId)->with('booking')->find($id);
        if (! $a || ! self::canConfirm($a)) {
            // removed, or its booking completed or cancelled, since the page was opened
            $this->toast(msg($a ? 'E-905' : 'E-904'), 'e');

            return;
        }

        try {
            BookingTeam::confirm($a->booking, $a, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->toast(msg('S-119'));
    }

    /** The header's figures, over all his lines whatever the filters. */
    private function figures(Freelancer $f): array
    {
        return [
            'count' => $f->assignments()->whereHas('booking', fn (Builder $b) => $b->where('bookings.status', '!=', BookingStatus::Cancelled->value))->count(),
            ...self::sums(Payable::query()->where('payables.freelancer_id', $f->id)->where('payables.type', PayableType::Freelancer->value)),
        ];
    }

    public function render()
    {
        $freelancer = Freelancer::with('roles')->find($this->freelancerId);
        if (! array_key_exists($this->tab, $this->tabs())) {
            $this->tab = 'statement';
        }
        if ($freelancer) {
            $this->dropHiddenTicks();
        }

        return view('livewire.freelancers.freelancer', [
            'freelancer' => $freelancer,
            'figures' => $freelancer ? $this->figures($freelancer) : [],
        ])->layout('components.layouts.app', ['title' => $freelancer?->name ?? 'ملف الفري لانسر', 'screen' => 'FRL-03']);
    }
}
