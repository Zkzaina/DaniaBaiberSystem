<?php

namespace App\Livewire\Finance;

use App\Enums\Role;
use App\Livewire\Concerns\WithDocPage;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Support\AmmanTime;
use App\Support\CashBox;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

/**
 * FIN-04 · الصندوق اليومي والتسكير (US-068). Two tabs: «اليوم» (the day's summary per method, the movements, «تسكير
 * اليوم», «إعادة فتح اليوم» for SA and AD, «طباعة الملخص») and «سجل التسكير» (the closed days, with their filters).
 * SA, AD and EM; the warehouse keeper is refused. Closing and reopening go through App\Support\CashBox.
 */
class CashBoxPage extends Component
{
    use WithDocPage;

    /** «today» or «log». */
    public string $tab = 'today';

    public string $branch = '';

    /** The day as typed (dd/mm/yyyy, CMP-09). */
    public string $day = '';

    public string $logBranch = '';

    public string $logFrom = '';

    public string $logTo = '';

    public bool $showPrint = false;

    /** Every request, Livewire's included: never for WH. */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $this->tab = request('tab') === 'log' ? 'log' : 'today';
        $this->branch = (string) (auth()->user()->branch_id ?? Branch::query()->orderBy('sort')->value('id') ?? '');
        $this->day = AmmanTime::date(CarbonImmutable::now(AmmanTime::ZONE));
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'log' ? 'log' : 'today';
        $this->showPrint = false;
    }

    private function branchId(): ?int
    {
        $id = (int) $this->branch;

        return Branch::query()->whereKey($id)->exists() ? $id : null;
    }

    private function dayAt(): ?CarbonImmutable
    {
        return AmmanTime::parseDate($this->day);
    }

    /** «تسكير اليوم»: C-401 is asked in the browser; the server checks the day, the pending entries and the state. */
    public function closeDay(): void
    {
        $this->resetErrorBag();
        $branchId = $this->branchId();
        $day = $this->dayAt();

        if ($branchId === null) {
            $this->addError('branch', msg('E-001'));
        }
        if ($day === null) {
            $this->addError('day', trim($this->day) === '' ? msg('E-001') : msg('E-005'));
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $refused = CashBox::close($branchId, $day, auth()->user());
        if ($refused) {
            $this->toast(msg($refused[0], $refused[1]), 'e', true);

            return;
        }

        $this->toast(msg('S-404', ['الفرع' => CashBox::branchName($branchId), 'التاريخ' => AmmanTime::date($day)]));
    }

    /** «إعادة فتح اليوم» (SA, AD only; C-402 with its reason). */
    public function reopenDay(string $reason): void
    {
        abort_unless(in_array(auth()->user()->role, [Role::SA, Role::AD], true), 403);

        $branchId = $this->branchId();
        $day = $this->dayAt();
        if ($branchId === null || $day === null) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }

        $refused = CashBox::reopen($branchId, $day, $reason, auth()->user());
        if ($refused) {
            $this->toast(msg($refused[0], $refused[1]), 'e', true);

            return;
        }

        $this->showPrint = false;
        $this->toast(msg('S-405'));
    }

    /** The period of «سجل التسكير» (E-005 for a date that is not one, E-016 when the end is before the start). */
    public function updatedLogFrom(): void
    {
        $this->checkPeriod();
    }

    public function updatedLogTo(): void
    {
        $this->checkPeriod();
    }

    private function checkPeriod(): void
    {
        $this->resetErrorBag(['logFrom', 'logTo']);
        $from = trim($this->logFrom) === '' ? null : AmmanTime::parseDate($this->logFrom);
        $to = trim($this->logTo) === '' ? null : AmmanTime::parseDate($this->logTo);

        if (trim($this->logFrom) !== '' && $from === null) {
            $this->addError('logFrom', msg('E-005'));
        }
        if (trim($this->logTo) !== '' && $to === null) {
            $this->addError('logTo', msg('E-005'));
        }
        if ($from && $to && $to->lessThan($from)) {
            $this->addError('logTo', msg('E-016'));
        }
    }

    /** The closed days of «سجل التسكير», the latest first. */
    private function logRows(): Collection
    {
        $q = CashClosing::query()
            ->with(['branch:id,name', 'closer:id,name', 'reclosedBy:id,name', 'reopener:id,name'])
            ->orderByDesc('closing_date')->orderByDesc('id')->limit(200);

        if ($this->logBranch !== '') {
            $q->where('branch_id', (int) $this->logBranch);
        }
        if (! $this->getErrorBag()->has('logFrom') && ($from = AmmanTime::parseDate($this->logFrom))) {
            $q->whereDate('closing_date', '>=', $from->toDateString());
        }
        if (! $this->getErrorBag()->has('logTo') && ($to = AmmanTime::parseDate($this->logTo))) {
            $q->whereDate('closing_date', '<=', $to->toDateString());
        }

        return $q->get();
    }

    protected function printDocument(): PrintDocument
    {
        $branchId = $this->branchId();
        $day = $this->dayAt();
        abort_if($branchId === null || $day === null, 404);

        $branch = Branch::query()->findOrFail($branchId);
        $row = CashBox::row($branchId, $day);

        return new PrintDocument(
            title: 'ملخص صندوق '.$branch->name.' ليوم '.AmmanTime::date($day),
            html: view('print.cash-summary', [
                'branch' => $branch,
                'day' => $day,
                'summary' => CashBox::summary($branchId, $day),
                'movements' => CashBox::movements($branchId, $day),
                'closed' => $row?->isClosedDay() ? $row : null,
                'logo' => Printer::logo(),
            ])->render(),
            filename: $branch->name.'-صندوق-'.$day->format('Y-m-d'),
            entity: $branch,
        );
    }

    protected function docAudit(): array
    {
        return ['cashbox', $this->day];
    }

    public function render()
    {
        $branchId = $this->branchId();
        $day = $this->dayAt();
        $ready = $branchId !== null && $day !== null;

        $row = $ready ? CashBox::row($branchId, $day) : null;
        $closed = $row?->isClosedDay() ?? false;
        $canReopen = in_array(auth()->user()->role, [Role::SA, Role::AD], true);
        $isToday = $ready && $day->isSameDay(CarbonImmutable::now(AmmanTime::ZONE));
        $isFuture = $ready && $day->startOfDay()->greaterThan(CarbonImmutable::now(AmmanTime::ZONE)->startOfDay());

        $sheet = null;
        if ($this->showPrint && $ready) {
            $sheet = app(Printer::class)->html($this->printDocument());
        }

        return view('livewire.finance.cash-box', [
            'ready' => $ready,
            'summary' => $ready ? CashBox::summary($branchId, $day) : null,
            'movements' => $ready ? CashBox::movements($branchId, $day) : collect(),
            'pending' => $ready ? CashBox::pendingCount($branchId, $day) : 0,
            'row' => $row,
            'closed' => $closed,
            'canClose' => $ready && ! $closed && ! $isFuture,
            'canReopen' => $closed && $canReopen,
            'isToday' => $isToday,
            'dayIso' => $ready ? $day->toDateString() : null,
            'branches' => Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            'logRows' => $this->tab === 'log' ? $this->logRows() : collect(),
            'sheet' => $sheet,
        ])->layout('components.layouts.app', ['title' => 'الصندوق اليومي والتسكير', 'screen' => 'FIN-04']);
    }
}
