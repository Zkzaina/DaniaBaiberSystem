<?php

namespace App\Livewire\Finance;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Concerns\WithList;
use App\Models\Branch;
use App\Models\Freelancer;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Money;
use App\Support\PayablePayments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * FIN-02 · المدفوعات (US-066): what is owed to freelancers, internal staff, suppliers and others, and what is paid.
 * SA, AD and EM; WH never. Quick chips «مستحق» (default), «مستحق خلال 7 أيام», «مدفوع هذا الشهر», «الكل»; search and
 * filters; the totals of the current filter. Row: «تسجيل الدفع» (window), «إلغاء الدفع» / «إلغاء الحركة» (C-405 / C-403,
 * the latest payment), «إلغاء المستحق» (C-406, only with no payment), «فتح الحجز», «فتح الجهة»; «دفع المحدد» pays the
 * full remaining of each ticked due payable in one transaction.
 */
class PayablesPage extends Component
{
    use WithList;

    /** Quick chips, as the prototype: key => label. «مستحق» is the default. */
    public const QUICK = ['due' => 'مستحق', 'soon' => 'مستحق خلال 7 أيام', 'paid' => 'مدفوع هذا الشهر', 'all' => 'الكل'];

    #[Locked]
    public string $quick = 'due';

    /** @var list<int> the due rows ticked for «دفع المحدد» */
    public array $selected = [];

    /* the «تسجيل الدفع» window */
    public bool $payOpen = false;

    public bool $bulk = false;

    /** @var list<int> */
    public array $payIds = [];

    /** @var array<int, int> the version of each payable when the window opened (E-905) */
    public array $payVersions = [];

    public string $payAmount = '';

    public string $payTotal = '';

    public string $payMethod = 'cash';

    public string $payBranch = '';

    public string $payDate = '';

    public string $payTime = '';

    public string $payBy = '';

    public string $payNote = '';

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $quick = session($this->listSessionKey().'.quick');
        $this->quick = isset(self::QUICK[$quick]) ? $quick : 'due';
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
            ->select('payables.*')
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
            Column::make('remaining', 'المتبقي')->money()->sortable('(payables.amount_fils - payables.paid_fils)')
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
                ->using(fn (Builder $q, array $v) => $q->where('bookings.branch_id', (int) reset($v))),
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

    /* ---------- the «تسجيل الدفع» window ---------- */

    /** Opens the window for one due payable, with the whole remaining amount. */
    public function openPay(int $id): void
    {
        $p = Payable::query()->find($id);
        if (! $p || $p->status !== PayableStatus::Due) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }

        $this->resetPay();
        $this->payIds = [$p->id];
        $this->payVersions = [$p->id => (int) $p->version];
        $this->payAmount = Money::forInput($p->remainingFils());
        $this->payBranch = (string) ($p->booking?->branch_id ?? auth()->user()->branch_id ?? '');
        $this->payOpen = true;
    }

    /** «دفع المحدد»: the full remaining of each ticked due payable, shown read-only as the total. */
    public function openBulk(): void
    {
        $rows = Payable::query()->whereIn('id', $this->selected)->where('status', PayableStatus::Due->value)->get();
        if ($rows->isEmpty()) {
            return;
        }

        $this->resetPay();
        $this->bulk = true;
        $this->payIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->payVersions = $rows->mapWithKeys(fn (Payable $p) => [$p->id => (int) $p->version])->all();
        $this->payTotal = Money::number((int) $rows->sum(fn (Payable $p) => $p->remainingFils()));
        $this->payBranch = (string) (auth()->user()->branch_id ?? '');
        $this->payOpen = true;
    }

    /** «تأكيد الدفع»: the checks of the form, then PayablePayments writes the payments. */
    public function confirmPay(): void
    {
        $this->resetErrorBag();
        if ($this->payIds === []) {
            return;
        }

        $at = $this->paidAt();
        if ($this->payBranch === '') {
            $this->addError('payBranch', msg('E-001'));
        }
        if ($at === null) {
            $this->addError('payDate', trim($this->payDate) === '' ? msg('E-001') : msg('E-005'));
            if (AmmanTime::parseTime($this->payTime) === null) {
                $this->addError('payTime', trim($this->payTime) === '' ? msg('E-001') : msg('E-006'));
            }
        }
        if ($this->payBy === '') {
            $this->addError('payBy', msg('E-001'));
        }
        if (mb_strlen($this->payNote) > 255) {
            $this->addError('payNote', msg('E-009', ['الحد' => 255]));
        }
        $amount = null;
        if (! $this->bulk) {
            $amount = Money::parse($this->payAmount);
            if ($amount === null || $amount <= 0) {
                $this->addError('payAmount', msg('E-003'));
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $rows = [];
        foreach ($this->payIds as $id) {
            $p = Payable::query()->find($id);
            if (! $p) {
                $this->closePay();
                $this->toast(msg('E-904'), 'e', true);

                return;
            }
            $rows[] = [
                'payable' => $id,
                'amount' => $this->bulk ? $p->remainingFils() : $amount,
                'version' => $this->payVersions[$id] ?? null,
                'method' => $this->payMethod,
                'branch' => (int) $this->payBranch,
                'paid_at' => $at,
                'paid_by' => (int) $this->payBy,
                'note' => trim($this->payNote) ?: null,
            ];
        }

        try {
            $refused = PayablePayments::recordMany($rows, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if ($refused !== null) {
            $this->refusedPay($refused);

            return;
        }

        $this->selected = [];
        $this->closePay();
        $this->toast(msg('S-402'));
    }

    /** Shows a refusal on the field it belongs to, or as a message. */
    private function refusedPay(array $refused): void
    {
        [$code, $vars] = $refused;
        match ($code) {
            'E-403' => $this->addError('payAmount', msg($code, $vars)),
            'E-401' => $this->addError('payBranch', msg($code, $vars)),
            'E-116' => $this->addError('payDate', msg($code, $vars)),
            default => $this->toast(msg($code, $vars), 'e', true),
        };
        if (in_array($code, ['E-904', 'E-905'], true)) {
            $this->closePay();
        }
    }

    public function closePay(): void
    {
        $this->payOpen = false;
        $this->resetPay();
    }

    private function resetPay(): void
    {
        $this->resetErrorBag();
        $this->bulk = false;
        $this->payIds = [];
        $this->payVersions = [];
        $this->payAmount = '';
        $this->payTotal = '';
        $this->payMethod = PaymentMethod::Cash->value;
        $this->payBranch = '';
        $this->payDate = AmmanTime::date(CarbonImmutable::now(AmmanTime::ZONE));
        $this->payTime = AmmanTime::time(CarbonImmutable::now(AmmanTime::ZONE)->format('H:i'));
        $this->payBy = (string) (auth()->user()->role === Role::SA ? '' : auth()->id());
        $this->payNote = '';
    }

    /** The date and time typed in the window, in Amman time, or null when they are not a date and time. */
    private function paidAt(): ?CarbonImmutable
    {
        return AmmanTime::parseMoment($this->payDate, $this->payTime);
    }

    /** The box choices of the window: cash, CliQ and bank only (BR-094). */
    public function methods(): array
    {
        return collect(PaymentMethod::cases())->filter(fn (PaymentMethod $m) => $m->movesBox())
            ->mapWithKeys(fn (PaymentMethod $m) => [$m->value => $m->label()])->all();
    }

    /** Active branches for the box. */
    public function branches(): Collection
    {
        return Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']);
    }

    /** The payers: active AD and EM users (the window's «الدافع» list). */
    public function payers(): Collection
    {
        return User::query()->whereIn('role', [Role::AD->value, Role::EM->value])->orderBy('name')->get(['id', 'name']);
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
