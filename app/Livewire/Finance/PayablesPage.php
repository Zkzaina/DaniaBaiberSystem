<?php

namespace App\Livewire\Finance;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Concerns\WithList;
use App\Livewire\Finance\Concerns\PaysPayables;
use App\Models\Branch;
use App\Models\Freelancer;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\PayablePayments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * FIN-02 · المدفوعات (US-066): what is owed to freelancers, internal staff, suppliers and others, and what is paid.
 * SA, AD and EM; WH never. Quick chips «مستحق» (default), «مستحق خلال 7 أيام», «مدفوع هذا الشهر», «الكل»; search and
 * filters; the totals of the current filter. Row: «تسجيل الدفع» (window), «إلغاء الدفع» / «إلغاء الحركة» (C-405 / C-403,
 * the latest payment), «إلغاء المستحق» (C-406, only with no payment), «فتح الحجز», «فتح الجهة»; «دفع المحدد» pays the
 * full remaining of each ticked due payable in one transaction. The window is the trait PaysPayables, shared with FRL-03.
 */
class PayablesPage extends Component
{
    use PaysPayables, WithList;

    /** Quick chips, as the prototype: key => label. «مستحق» is the default. */
    public const QUICK = ['due' => 'مستحق', 'soon' => 'مستحق خلال 7 أيام', 'paid' => 'مدفوع هذا الشهر', 'all' => 'الكل'];

    #[Locked]
    public string $quick = 'due';

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        // RPT-05 «المستحقات» opens with ?quick=due: the address wins over the chip the session remembers (US-080).
        $quick = request()->query('quick') ?? session($this->listSessionKey().'.quick');
        $this->quick = is_string($quick) && isset(self::QUICK[$quick]) ? $quick : 'due';

        // RPT-04 opens the payments of its period and box; the address wins over the remembered filters, as in FIN-01
        $q = request()->query();
        $ymd = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        if (array_intersect_key($q, array_flip(['from', 'to', 'branch']))) {
            $this->filters = array_filter([
                'paid' => ($ymd($q['from'] ?? null) || $ymd($q['to'] ?? null)) ? ['from' => $ymd($q['from'] ?? null), 'to' => $ymd($q['to'] ?? null)] : null,
                'br' => is_string($q['branch'] ?? null) && ctype_digit($q['branch']) ? [$q['branch']] : null,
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

    /** «تحديد الكل» (prototype): ticks every due payable of the page shown, or clears them when all are ticked. */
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

    /** @return list<string> */
    private function dueOnPage(): array
    {
        return $this->listRows->getCollection()->where('status', PayableStatus::Due)->map(fn (Payable $p) => (string) $p->id)->values()->all();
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
        return 'المدفوعات';
    }

    protected function listQuery(): Builder
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE);

        $query = Payable::query()
            ->leftJoin('freelancers', 'freelancers.id', '=', 'payables.freelancer_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'payables.supplier_id')
            ->leftJoin('users', 'users.id', '=', 'payables.user_id')
            ->leftJoin('bookings', 'bookings.id', '=', 'payables.booking_id')
            ->select('payables.*')->selectRaw('payables.amount_fils - payables.paid_fils AS left_fils')
            ->with([
                'freelancer:id,name', 'supplier:id,name', 'user:id,name', 'booking:id,number,type,branch_id',
                'transactions' => fn ($t) => $t->where('transactions.status', '!=', TransactionStatus::Cancelled->value)
                    ->orderByDesc('transactions.tx_at')->orderByDesc('transactions.id')->with('branch:id,name'),
            ]);

        match ($this->quick) {
            'due' => $query->where('payables.status', PayableStatus::Due->value),
            'soon' => $query->where('payables.status', PayableStatus::Due->value)
                ->whereBetween('payables.due_date', [$today->toDateString(), $today->addDays(7)->toDateString()]),
            'paid' => $query->whereHas('transactions', fn (Builder $t) => $t
                ->where('transactions.status', '!=', TransactionStatus::Cancelled->value)
                ->whereBetween('transactions.box_date', [$today->startOfMonth()->toDateString(), $today->endOfMonth()->toDateString()])),
            default => null,
        };

        return $query;
    }

    protected function listColumns(): array
    {
        return [
            Column::make('due_date', 'تاريخ الاستحقاق')->sortable('payables.due_date')
                ->value(fn (Payable $p) => AmmanTime::date($p->due_date)),
            Column::make('party', 'الجهة')->value(fn (Payable $p) => self::party($p)),
            Column::make('type', 'النوع')->value(fn (Payable $p) => $p->type->label()),
            Column::make('ref', 'الحجز أو البيان')->value(fn (Payable $p) => $p->booking?->number ?? $p->description),
            Column::make('amount_fils', 'المبلغ')->money()->sortable('payables.amount_fils'),
            Column::make('paid_fils', 'المدفوع')->money(),
            Column::make('remaining', 'المتبقي')->money()->sortable('left_fils')
                ->value(fn (Payable $p) => $p->remainingFils()),
            Column::make('status', 'الحالة')->value(fn (Payable $p) => __('statuses.payable.'.$p->status->value)),
            Column::make('last', 'آخر دفع')->value(fn (Payable $p) => self::lastPayment($p)),
        ];
    }

    /** CMP-11 «المدفوعات»: the list's columns plus the reason of a cancellation. */
    protected function listExportColumns(): array
    {
        return [...$this->listColumns(), Column::make('cancel_reason', 'سبب الإلغاء')->value(fn (Payable $p) => $p->cancel_reason)];
    }

    protected function listSearchColumns(): array
    {
        return ['freelancers.name', 'suppliers.name', 'users.name', 'bookings.number', 'payables.description'];
    }

    protected function listFilters(): array
    {
        $parties = collect()
            ->merge(Freelancer::query()->orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($f) => ['f'.$f->id => $f->name]))
            ->merge(Supplier::query()->orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($s) => ['s'.$s->id => $s->name]))
            ->merge(User::query()->whereIn('role', [Role::AD->value, Role::EM->value])->orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($u) => ['u'.$u->id => $u->name]))
            ->all();

        return [
            Filter::period('due', 'فترة الاستحقاق')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn ($q, $from) => $q->where('payables.due_date', '>=', $from))
                ->when($v['to'] ?? '', fn ($q, $to) => $q->where('payables.due_date', '<=', $to))),
            Filter::period('paid', 'فترة الدفع')->using(fn (Builder $q, array $v) => $q->whereHas('transactions', fn (Builder $t) => $t
                ->where('transactions.status', '!=', TransactionStatus::Cancelled->value)
                ->when($v['from'] ?? '', fn ($t, $from) => $t->where('transactions.box_date', '>=', $from))
                ->when($v['to'] ?? '', fn ($t, $to) => $t->where('transactions.box_date', '<=', $to)))),
            Filter::multi('type', 'النوع', collect(PayableType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('payables.type', $v)),
            Filter::one('party', 'الجهة', $parties)->using(function (Builder $q, array $v) {
                $key = (string) reset($v);
                $id = (int) substr($key, 1);
                match ($key[0] ?? '') {
                    'f' => $q->where('payables.freelancer_id', $id),
                    's' => $q->where('payables.supplier_id', $id),
                    'u' => $q->where('payables.user_id', $id),
                    default => null,
                };
            }),
            Filter::multi('st', 'الحالة', collect(PayableStatus::cases())->mapWithKeys(fn ($s) => [$s->value => __('statuses.payable.'.$s->value)])->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('payables.status', $v)),
            Filter::one('br', 'الفرع', Branch::query()->orderBy('sort')->orderBy('id')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->where(fn (Builder $w) => $w->where('bookings.branch_id', (int) reset($v))
                    // an entry with no booking belongs to the box it was paid from
                    ->orWhere(fn (Builder $o) => $o->whereNull('payables.booking_id')->whereHas('transactions', fn (Builder $t) => $t
                        ->where('transactions.status', '!=', TransactionStatus::Cancelled->value)->where('transactions.branch_id', (int) reset($v)))))),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['due_date', 'asc'];
    }

    /** The empty state: «لا توجد مستحقات غير مدفوعة.» on «مستحق», «لا توجد مدفوعات في هذه الفترة.» otherwise. */
    public function emptyText(): string
    {
        return $this->quick === 'due' ? 'لا توجد مستحقات غير مدفوعة.' : 'لا توجد مدفوعات في هذه الفترة.';
    }

    /**
     * The totals of the current filter (FIN-02 «شريط المجاميع»): what is still owed and what is paid, cancelled
     * payables left out.
     *
     * @return array{remaining: int, paid: int}
     */
    public function totals(): array
    {
        $row = $this->filteredListQuery()->reorder()->getQuery()->cloneWithout(['columns', 'orders'])
            ->where('payables.status', '!=', PayableStatus::Cancelled->value)
            ->selectRaw('COALESCE(SUM(payables.amount_fils - payables.paid_fils), 0) AS remaining, COALESCE(SUM(payables.paid_fils), 0) AS paid')
            ->first();

        return ['remaining' => (int) ($row->remaining ?? 0), 'paid' => (int) ($row->paid ?? 0)];
    }

    /** «الجهة»: the freelancer, the supplier, or the internal staff member. */
    public static function party(Payable $p): ?string
    {
        return $p->freelancer?->name ?? $p->supplier?->name ?? $p->user?->name;
    }

    /** «آخر دفع»: the day, the method and the box of the latest payment still standing. */
    public static function lastPayment(Payable $p): ?string
    {
        $t = $p->transactions->first();

        return $t ? AmmanTime::date($t->box_date).' · '.$t->method?->label().($t->method?->movesBox() ? ' · '.$t->branch?->name : '') : null;
    }

    /** The party's own page, for «فتح الجهة» (FRL-03 or SUP-03; an internal staff member has none). */
    public static function partyUrl(Payable $p): ?string
    {
        if ($p->freelancer_id) {
            return route('frl03', $p->freelancer_id);
        }
        if ($p->supplier_id) {
            return route('sup03', $p->supplier_id);
        }

        return null;
    }

    /* ---------- the row actions ---------- */

    /** «إلغاء الدفع» (C-405) or «إلغاء الحركة» (C-403) on a directly paid payable: the latest payment, with a reason. */
    public function cancelPayment(int $id, ?string $reason = null): void
    {
        try {
            $refused = PayablePayments::cancelPayment($id, (string) $reason, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }
        $refused ? $this->toast(msg($refused[0], $refused[1]), 'e', true) : $this->toast(msg('S-403'));
        $this->selected = array_values(array_diff($this->selected, [$id]));
    }

    /** «إلغاء المستحق» (C-406), with a reason, for a due payable with no payment. */
    public function cancelPayable(int $id, ?string $reason = null): void
    {
        try {
            $refused = PayablePayments::cancelPayable($id, (string) $reason, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }
        $refused ? $this->toast(msg($refused[0], $refused[1]), 'e', true) : $this->toast(msg('S-403'));
        $this->selected = array_values(array_diff($this->selected, [$id]));
    }

    public function render()
    {
        return view('livewire.finance.payables')
            ->layout('components.layouts.app', ['title' => 'المدفوعات', 'screen' => 'FIN-02']);
    }
}
