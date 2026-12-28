<?php

namespace App\Livewire\Finance;

use App\Enums\BookingType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Livewire\Concerns\WithList;
use App\Models\Branch;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\LoyaltyReversals;
use App\Support\Money;
use App\Support\RevenueEntries;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * FIN-01 · الإيرادات (US-065): every revenue entry, to review and confirm (BR-090). SA, AD and EM; WH never.
 * Quick chips «بانتظار التأكيد» (default), «اليوم», «هذا الشهر», «الكل»; search (booking number, customer name,
 * description), filters (period, branch, method, kind, booking type, status, receiver) and the totals of the
 * current filter (confirmed, pending). Row: «تأكيد» (#5), «إلغاء» with a reason (#6, C-403), «فتح الحجز», «إيصال»;
 * «تأكيد المحدد» (#7, C-404). FIN-04 «مراجعة المعلّق» (US-068) opens it with ?from=&to=&branch=&status=.
 */
class RevenuePage extends Component
{
    use WithList;

    /** Quick chips, as the prototype: key => label. «بانتظار التأكيد» is the default. */
    public const QUICK = ['pending' => 'بانتظار التأكيد', 'today' => 'اليوم', 'month' => 'هذا الشهر', 'all' => 'الكل'];

    #[Locked]
    public string $quick = 'pending';

    /** @var list<int> the pending rows ticked for «تأكيد المحدد» */
    public array $selected = [];

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $quick = session($this->listSessionKey().'.quick');
        $this->quick = isset(self::QUICK[$quick]) ? $quick : 'pending';

        // FIN-04 «مراجعة المعلّق» (US-068): the filters read from the address
        $q = request()->query();
        $ymd = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        if (array_intersect_key($q, array_flip(['from', 'to', 'branch', 'status']))) {
            $this->filters = array_filter([
                'per' => ($ymd($q['from'] ?? null) || $ymd($q['to'] ?? null)) ? ['from' => $ymd($q['from'] ?? null), 'to' => $ymd($q['to'] ?? null)] : null,
                'br' => isset($q['branch']) ? [(string) $q['branch']] : null,
                'st' => isset($q['status']) ? array_values((array) $q['status']) : null,
            ]);
            $this->quick = 'all';
            $this->search = '';
            $this->rememberList();
        }
    }

    /** A quick chip: applies its condition and drops the other chip. */
    public function setQuick(string $key): void
    {
        if (! isset(self::QUICK[$key])) {
            return;
        }
        $this->quick = $key;
        $this->selected = [];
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
        return 'الإيرادات';
    }

    protected function listQuery(): Builder
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE);

        $query = Transaction::query()
            ->where('transactions.direction', TransactionDirection::In->value)
            ->leftJoin('bookings', 'bookings.id', '=', 'transactions.booking_id')
            ->leftJoin('customers', 'customers.id', '=', 'bookings.customer_id')
            ->select('transactions.*')
            ->with(['branch:id,name', 'booking:id,number,type,customer_id', 'booking.customer:id,name', 'creator:id,name',
                'confirmer:id,name', 'canceller:id,name', 'payment:id,transaction_id,method,reference_no']);

        match ($this->quick) {
            'pending' => $query->where('transactions.status', TransactionStatus::Pending->value),
            'today' => $query->where('transactions.box_date', $today->toDateString()),
            'month' => $query->whereBetween('transactions.box_date', [$today->startOfMonth()->toDateString(), $today->endOfMonth()->toDateString()]),
            default => null,
        };

        return $query;
    }

    protected function listColumns(): array
    {
        return [
            Column::make('date', 'التاريخ والوقت')->sortable('transactions.tx_at')->value(fn (Transaction $t) => AmmanTime::dateTime($t->tx_at)),
            Column::make('kind', 'النوع')->value(fn (Transaction $t) => RevenueEntries::kindLabel($t->kind)),
            Column::make('amount_fils', 'المبلغ')->money()->sortable('transactions.amount_fils'),
            Column::make('method', 'الطريقة')->value(fn (Transaction $t) => $t->method?->label()),
            Column::make('box', 'الصندوق')->value(fn (Transaction $t) => $t->method?->movesBox() ? $t->branch?->name : null),
            Column::make('booking', 'الحجز أو البيان')->value(fn (Transaction $t) => $t->booking ? $t->booking->number : $t->description),
            Column::make('customer', 'العميل')->value(fn (Transaction $t) => $t->booking?->customer?->name),
            Column::make('receiver', 'المستلم')->value(fn (Transaction $t) => $t->creator?->name),
            Column::make('status', 'الحالة')->value(fn (Transaction $t) => RevenueEntries::label($t->status)),
            Column::make('who', 'من أكّد أو ألغى')->value(fn (Transaction $t) => self::who($t)),
        ];
    }

    /** CMP-11 «الإيرادات», as the prototype: the list's columns plus «رقم المرجع», «نوع الحجز» and «سبب الإلغاء». */
    protected function listExportColumns(): array
    {
        [$date, $kind, $amount, $method, $box, , $customer, $receiver, $status, $who] = $this->listColumns();

        return [
            $date, $kind, $amount, $method,
            Column::make('ref', 'رقم المرجع')->value(fn (Transaction $t) => $t->payment?->reference_no),
            $box,
            Column::make('bk', 'الحجز')->value(fn (Transaction $t) => $t->booking?->number),
            Column::make('bk_type', 'نوع الحجز')->value(fn (Transaction $t) => $t->booking?->type?->label()),
            Column::make('description', 'البيان'),
            $customer, $receiver, $status,
            Column::make('who_name', 'من أكّد أو ألغى')->value(fn (Transaction $t) => ($t->confirmer ?? $t->canceller)?->name),
            Column::make('cancel_reason', 'سبب الإلغاء'),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['bookings.number', 'customers.name', 'transactions.description'];
    }

    protected function listFilters(): array
    {
        $receivers = User::query()->whereIn('role', [Role::AD->value, Role::EM->value])->orderBy('name')->pluck('name', 'id')->all();

        return [
            Filter::period('per', 'الفترة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn ($q, $from) => $q->where('transactions.box_date', '>=', $from))
                ->when($v['to'] ?? '', fn ($q, $to) => $q->where('transactions.box_date', '<=', $to))),
            Filter::one('br', 'الفرع', Branch::query()->orderBy('sort')->orderBy('id')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->where('transactions.branch_id', (int) reset($v))),
            Filter::multi('m', 'الطريقة', collect(PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('transactions.method', $v)),
            Filter::multi('kind', 'النوع', collect(PaymentKind::cases())->mapWithKeys(fn ($k) => [$k->value => $k->label()])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('transactions.kind', $v)),
            Filter::multi('bt', 'نوع الحجز', collect(BookingType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('bookings.type', $v)),
            Filter::multi('st', 'الحالة', collect(TransactionStatus::cases())->mapWithKeys(fn ($s) => [$s->value => RevenueEntries::label($s)])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('transactions.status', $v)),
            Filter::one('by', 'المستلم', $receivers)->using(fn (Builder $q, array $v) => $q->where('transactions.created_by', (int) reset($v))),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['date', 'desc'];
    }

    /** The empty state: «لا توجد حركات بانتظار التأكيد.» on the default chip, «لا توجد إيرادات في هذه الفترة.» otherwise. */
    public function emptyText(): string
    {
        return $this->quick === 'pending' ? 'لا توجد حركات بانتظار التأكيد.' : 'لا توجد إيرادات في هذه الفترة.';
    }

    /**
     * The totals of the current filter (FIN-01 «شريط المجاميع»): confirmed and pending.
     *
     * @return array{confirmed: int, pending: int}
     */
    public function totals(): array
    {
        $sums = $this->filteredListQuery()->reorder()->getQuery()->cloneWithout(['columns', 'orders'])
            ->selectRaw('transactions.status, SUM(transactions.amount_fils) AS s')->groupBy('transactions.status')
            ->pluck('s', 'status');

        return ['confirmed' => (int) ($sums['confirmed'] ?? 0), 'pending' => (int) ($sums['pending'] ?? 0)];
    }

    /** «من أكّد أو ألغى»: the name and the time. */
    public static function who(Transaction $t): ?string
    {
        return match ($t->status) {
            TransactionStatus::Confirmed => $t->confirmer?->name.' · '.AmmanTime::dateTime($t->confirmed_at),
            TransactionStatus::Cancelled => $t->canceller?->name.' · '.AmmanTime::dateTime($t->cancelled_at),
            default => null,
        };
    }

    /* ---------- #5 to #7 ---------- */

    /** #5 «تأكيد». */
    public function confirm(int $id): void
    {
        try {
            $refused = RevenueEntries::confirm($id, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }
        $refused ? $this->toast(msg($refused[0], $refused[1]), 'e') : $this->toast(msg('S-401'));
        $this->selected = array_values(array_diff($this->selected, [$id]));
    }

    /**
     * The text of the C-403 window for one entry: the message, and W-127 when the cancellation takes points back
     * (US-086-a AC-1). The window asks for the reason after it.
     */
    public function cancelText(int $id): string
    {
        $tx = Transaction::query()->find($id);
        $text = msg('C-403', ['المبلغ' => Money::number((int) $tx?->amount_fils)]);
        $warning = $tx ? LoyaltyReversals::warning($tx) : null;

        return $warning ? $text.' '.$warning : $text;
    }

    /** #6 «إلغاء», after C-403 with its reason. */
    public function cancel(int $id, ?string $reason = null): void
    {
        try {
            $refused = RevenueEntries::cancel($id, (string) $reason, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }
        $refused ? $this->toast(msg($refused[0], $refused[1]), 'e') : $this->toast(msg('S-403'));
        $this->selected = array_values(array_diff($this->selected, [$id]));
    }

    /** «تحديد الكل» (prototype, on a computer): ticks every pending entry of the page shown, or clears them when all are ticked. */
    public function togglePage(): void
    {
        $pending = $this->pendingOnPage();
        $this->selected = $this->allTicked()
            ? array_values(array_diff($this->selected, $pending))
            : array_values(array_unique([...$this->selected, ...$pending]));
    }

    public function allTicked(): bool
    {
        $pending = $this->pendingOnPage();

        return $pending !== [] && array_diff($pending, $this->selected) === [];
    }

    /** @return list<string> */
    private function pendingOnPage(): array
    {
        return $this->listRows->getCollection()->where('status', TransactionStatus::Pending)->map(fn (Transaction $t) => (string) $t->id)->values()->all();
    }

    /** An entry the search or the filters hide, or one no longer pending, is not ticked any more (prototype). */
    private function dropHiddenTicks(): void
    {
        if ($this->selected === []) {
            return;
        }

        $shown = $this->filteredListQuery()->reorder()->where('transactions.status', TransactionStatus::Pending->value)
            ->whereIn('transactions.id', array_map('intval', $this->selected))->pluck('transactions.id')->all();
        $this->selected = array_values(array_filter($this->selected, fn ($id) => in_array((int) $id, $shown, true)));
    }

    /** C-404 «تأكيد {العدد} حركات بمجموع {المبلغ} د.أ؟» for the rows ticked: [count, amount as typed]. */
    public function selectionSummary(): array
    {
        $rows = Transaction::query()->whereIn('id', $this->selected)->where('status', TransactionStatus::Pending->value);

        return [(clone $rows)->count(), Money::number((int) $rows->sum('amount_fils'))];
    }

    /** #7 «تأكيد المحدد» after C-404: S-407 with the number confirmed, then E-401 «({العدد} متجاوزة)» for the skipped. */
    public function confirmSelected(): void
    {
        if ($this->selected === []) {
            return;
        }
        try {
            $r = RevenueEntries::confirmMany($this->selected, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }
        $this->selected = [];
        $this->toast(msg('S-407', ['العدد' => $r['confirmed']]));
        if ($r['skipped'] > 0) {
            $this->toast(msg('E-401', ['الفرع' => (string) $r['branch']]).' '.msg('E-401-skipped', ['العدد' => $r['skipped']]), 'e');
        }
    }

    public function render()
    {
        $this->dropHiddenTicks();

        return view('livewire.finance.revenue')
            ->layout('components.layouts.app', ['title' => 'الإيرادات', 'screen' => 'FIN-01']);
    }
}
