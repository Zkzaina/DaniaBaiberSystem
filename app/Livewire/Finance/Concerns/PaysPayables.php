<?php

namespace App\Livewire\Finance\Concerns;

use App\Enums\PayableStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Branch;
use App\Models\Payable;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\PayablePayments;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Throwable;

/**
 * The «تسجيل الدفع» window of FIN-02 (US-066), for one due payable or for «دفع المحدد». Moved here as it was by US-022,
 * so the statement of a freelancer (FRL-03) opens the same window. The page ticks rows in $selected, calls openPay(id)
 * or openBulk(), and adds the window once with @include('livewire.finance.pay-window'). The rules and the writing are
 * in App\Support\PayablePayments.
 */
trait PaysPayables
{
    use WithFormFeedback;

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
            if (AmmanTime::parseDate($this->payDate) === null) {
                $this->addError('payDate', trim($this->payDate) === '' ? msg('E-001') : msg('E-005'));
            }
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
                $this->addError('payAmount', msg(trim($this->payAmount) === '' ? 'E-001' : 'E-003'));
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
        return Branch::choices();
    }

    /** The payers: active AD and EM users (the window's «الدافع» list). */
    public function payers(): Collection
    {
        return User::query()->where('is_active', true)->whereIn('role', [Role::AD->value, Role::EM->value])->orderBy('name')->get(['id', 'name']);
    }
}
