<?php

namespace App\Livewire\Commissions;

use App\Enums\Role;
use App\Livewire\Concerns\WithDocPage;
use App\Livewire\Concerns\WithVersion;
use App\Models\PayrollSheet;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Commissions;
use App\Support\Money;
use App\Support\Printing\PrintDocument;
use App\Support\Refusal;
use App\Support\SalaryStatements;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * COM-02 · كشف الراتب الشهري (US-082): the salary statement of one staff member for one month, as the prototype.
 * SA and AD: the base salary of the month, the manual adjustments, «تأشير مصروف», «إلغاء التأشير» (SA and AD only) and
 * the print. EM: her own statement only, to read and print; she never edits (A-11). WH has no access.
 * The rules are in App\Support\SalaryStatements; this screen checks the role on every request and shows the messages.
 */
class SalaryPage extends Component
{
    use WithDocPage, WithVersion;

    #[Locked]
    public int $staffId;

    #[Locked]
    public string $month;

    public string $base = '';

    /** The manual adjustments as typed: id (null for a new row), label and amount text (a minus sign is a deduction). */
    public array $rows = [];

    public bool $paying = false;

    public string $paidOn = '';

    public bool $cancelling = false;

    public string $reason = '';

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(int $user): void
    {
        $staff = User::query()->find($user);
        abort_if($staff === null || $staff->role === Role::WH, 404);
        abort_if(auth()->user()->role === Role::EM && auth()->id() !== $staff->id, 403);

        $month = Commissions::parseMonth(request()->query('month')) ?? Commissions::currentMonth();
        if (Commissions::isFuture($month)) {
            $this->toast(msg('E-781'), 'e');
            $month = Commissions::currentMonth();
        }

        $this->staffId = $staff->id;
        $this->month = $month;

        $sheet = SalaryStatements::open($staff, $month);
        $this->version = (int) $sheet->version;
        $this->loadForm($sheet);
    }

    public function render()
    {
        $sheet = $this->sheet();

        return view('livewire.commissions.salary-page', [
            'staff' => $this->staff(),
            'sheet' => $sheet,
            'manual' => $sheet->adjustments()->orderBy('id')->get(),
            'figures' => SalaryStatements::figures($sheet),
            'auto' => SalaryStatements::automaticLines($sheet),
            'paid' => $sheet->status === Commissions::PAID,
            'editable' => $this->canWrite() && $sheet->status !== Commissions::PAID,
            'canWrite' => $this->canWrite(),
            'monthTitle' => AmmanTime::monthTitle(CarbonImmutable::createFromFormat('Y-m', $this->month, AmmanTime::ZONE)),
        ])->layout('components.layouts.app', ['title' => 'كشف الراتب — '.$this->staff()->name, 'screen' => 'COM-02']);
    }

    /** «+ تسوية»: a new row, typed by the manager. */
    public function addRow(): void
    {
        $this->authorizeWrite();
        $this->rows[] = ['id' => null, 'label' => '', 'amount' => ''];
    }

    /** «×» on a manual adjustment: removed from the form; the saved row is soft-deleted on «حفظ». */
    public function removeRow(int $index): void
    {
        $this->authorizeWrite();
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    /** «حفظ» (S-780): the base salary and the manual adjustments. E-001, E-003, E-004 and E-009 are checked here. */
    public function save(): void
    {
        $this->authorizeWrite();

        $base = Money::parse($this->base);
        if (trim($this->base) === '') {
            $this->addError('base', msg('E-001'));
        } elseif ($base === null) {
            $this->addError('base', msg('E-004'));
        }

        $rows = [];
        foreach ($this->rows as $i => $row) {
            $label = trim((string) $row['label']);
            if ($label === '') {
                $this->addError("rows.$i.label", msg('E-001'));
            } elseif (mb_strlen($label) > 100) {
                $this->addError("rows.$i.label", msg('E-009', ['الحد' => 100]));
            }

            $amount = $this->signedAmount((string) $row['amount']);
            if (trim((string) $row['amount']) === '') {
                $this->addError("rows.$i.amount", msg('E-001'));
            } elseif ($amount === null || $amount === 0) {
                $this->addError("rows.$i.amount", msg('E-003'));
            }

            $rows[] = ['id' => $row['id'], 'label' => $label, 'amount' => (int) $amount];
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        try {
            SalaryStatements::save($this->sheet()->id, $this->version, $base, $rows, auth()->user());
        } catch (Refusal $e) {
            $this->refused($e);

            return;
        }

        $this->afterWrite();
        $this->dispatch('dania-saved');
        $this->toast(msg('S-780'));
    }

    /** «تأشير مصروف» opens the window with the payment date (C-780). */
    public function openPaid(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->paying = true;
        $this->paidOn = AmmanTime::date(CarbonImmutable::now(AmmanTime::ZONE));
    }

    /** «تأشير» (C-780): the figures are saved; no box movement (A-66). */
    public function markPaid(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();

        $date = AmmanTime::parseDate($this->paidOn);
        if ($date === null) {
            $this->addError('paidOn', msg(trim($this->paidOn) === '' ? 'E-001' : 'E-005'));

            return;
        }

        try {
            SalaryStatements::markPaid($this->sheet()->id, $this->version, $date, auth()->user());
        } catch (Refusal $e) {
            if ($e->refusal[0] === 'E-005') {
                $this->addError('paidOn', msg('E-005'));

                return;
            }
            $this->refused($e);

            return;
        }

        $this->paying = false;
        $this->afterWrite();
        $this->toast(msg('S-781'));
    }

    /** «إلغاء التأشير» opens the window with the reason (C-781, SA and AD only). */
    public function openUnmark(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->cancelling = true;
        $this->reason = '';
    }

    /** «إلغاء التأشير» (C-781): needs a reason of up to 255 characters; written to the audit log. */
    public function unmark(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();

        $reason = trim($this->reason);
        if ($reason === '') {
            $this->addError('reason', msg('E-001'));

            return;
        }
        if (mb_strlen($reason) > 255) {
            $this->addError('reason', msg('E-009', ['الحد' => 255]));

            return;
        }

        try {
            SalaryStatements::unmark($this->sheet()->id, $this->version, $reason, auth()->user());
        } catch (Refusal $e) {
            $this->refused($e);

            return;
        }

        $this->cancelling = false;
        $this->afterWrite();
        $this->toast(msg('S-782'));
    }

    /** The document of the print preview (CMP-12): the statement as it stands, with the signature lines. */
    protected function printDocument(): PrintDocument
    {
        $staff = $this->staff();
        $sheet = $this->sheet();

        return new PrintDocument(
            title: 'كشف راتب '.$staff->name.' · '.$this->month,
            html: view('print.salary', [
                'staff' => $staff,
                'sheet' => $sheet,
                'month' => $this->month,
                'figures' => SalaryStatements::figures($sheet),
                'auto' => SalaryStatements::automaticLines($sheet),
                'manual' => $sheet->adjustments,
                'paid' => $sheet->status === Commissions::PAID,
            ])->render(),
            filename: 'كشف-راتب-'.$this->month.'-'.$staff->id,
            entity: $sheet,
        );
    }

    protected function docAudit(): array
    {
        return ['salary', $this->month];
    }

    private function staff(): User
    {
        $staff = User::query()->findOrFail($this->staffId);
        abort_if(auth()->user()->role === Role::EM && auth()->id() !== $staff->id, 403);

        return $staff;
    }

    private function sheet(): PayrollSheet
    {
        return PayrollSheet::query()->where('user_id', $this->staffId)->where('month', $this->month)->firstOrFail();
    }

    private function canWrite(): bool
    {
        return in_array(auth()->user()->role, [Role::SA, Role::AD], true);
    }

    /** SA and AD write; every other role is refused on the server, whatever the screen shows. */
    private function authorizeWrite(): void
    {
        abort_unless($this->canWrite(), 403);
    }

    /** The typed amount with its sign: «-20» is -20 JOD (Money::parse reads the digits only). */
    private function signedAmount(string $raw): ?int
    {
        $text = trim($raw);
        $negative = str_starts_with($text, '-') || str_starts_with($text, '−');
        $value = Money::parse(ltrim($text, '-−'));

        return $value === null ? null : ($negative ? -$value : $value);
    }

    private function loadForm(PayrollSheet $sheet): void
    {
        $this->base = Money::forInput((int) $sheet->base_salary_fils);
        $this->rows = $sheet->adjustments()->orderBy('id')->get()
            ->map(fn ($a) => ['id' => $a->id, 'label' => $a->label, 'amount' => Money::forInput((int) $a->amount_fils)])
            ->values()->all();
    }

    /** After a saved change: the version the form now holds, and the inputs as they were stored. */
    private function afterWrite(): void
    {
        $sheet = $this->sheet();
        $this->version = (int) $sheet->version;
        $this->loadForm($sheet);
    }

    /** A refusal shows its message and keeps the inputs in the form; E-905 stays on screen until the user reloads (FSD §7.4). */
    private function refused(Refusal $e): void
    {
        $code = $e->refusal[0];
        $this->toast(msg($code, $e->refusal[1]), 'e', $code === 'E-905');
    }
}
