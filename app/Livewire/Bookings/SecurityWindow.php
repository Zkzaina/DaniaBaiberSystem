<?php

namespace App\Livewire\Bookings;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\Branch;
use App\Rules\Amount;
use App\Rules\DateField;
use App\Rules\TimeField;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\SecurityDeposits;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-11 «التأمين وإرجاعه» (US-038): a window over BKG-07 with three modes, as the prototype has them.
 *  - add («تسجيل التأمين», BKG-07 #37): amount, type, payment method, box, date and time; the deposit becomes a revenue
 *    entry «تأمين» waiting for confirmation (S-110).
 *  - edit («حفظ», BKG-07 #38): the type and the note only; the amount is fixed once recorded (A-53) (S-001).
 *  - refund («رد التأمين», BKG-07 #39): the amount left after fines (A-54) goes out after C-110, through FIN-02 (S-111).
 * The check, the rules and the writes are in SecurityDeposits; this window shows the messages.
 */
class SecurityWindow extends Component
{
    use WithFormFeedback;

    public const MODES = ['add', 'edit', 'refund'];

    #[Locked]
    public int $bookingId = 0;

    /** The version of the booking when the window opened (E-905 when it changed since). */
    #[Locked]
    public int $version = 0;

    #[Locked]
    public string $mode = 'add';

    public string $amount = '';

    public string $type = '';

    public string $method = 'cash';

    public string $branch_id = '';

    public string $paid_date = '';

    public string $paid_time = '';

    public string $note = '';

    public function mount(int $bookingId, int $version, string $mode = 'add'): void
    {
        $this->bookingId = $bookingId;
        $this->version = $version;
        $this->mode = in_array($mode, self::MODES, true) ? $mode : 'add';

        $b = $this->booking();
        $this->branch_id = (string) ($b?->branch_id ?? '');
        $now = CarbonImmutable::now(AmmanTime::ZONE);
        $this->paid_date = AmmanTime::date($now);
        $this->paid_time = AmmanTime::time($now->format('H:i'));

        // a deposit kept on a draft (or recorded before) is shown in the window
        if ($b && ($s = SecurityDeposits::current($b))) {
            $this->type = $s->type->value;
            $this->note = (string) $s->note;
            if ($this->mode === 'add' && $s->transaction_id === null) {
                $this->amount = Money::number((int) $s->amount_fils);
            }
        }
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access to deposits). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** «تسجيل التأمين», «حفظ» or «رد التأمين» (the refund asks C-110 first, in the browser). */
    public function save(): void
    {
        $this->trimInputs();
        $b = $this->booking();
        if ($b === null) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        match ($this->mode) {
            'edit' => $this->saveEdit(),
            'refund' => $this->askRefund($b),
            default => $this->saveAdd(),
        };
    }

    /** After C-110 («رد التأمين»). */
    public function confirmAnswer(): void
    {
        $b = $this->booking();
        $this->trimInputs();
        $this->checkMoney();

        try {
            DB::transaction(fn () => SecurityDeposits::refund(
                $b, PaymentMethod::from($this->method), (int) $this->branch_id, $this->at(), auth()->user(), $this->noteOrNull(), $this->version,
            ));
        } catch (Refusal $e) {
            $this->refused($e->refusal);

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->finished(msg('S-111'));
    }

    /** «إغلاق», «إلغاء» or Escape: the page closes the window and reads the booking again. */
    public function close(): void
    {
        $this->dispatch('security-closed');
    }

    /** The deposit of the booking (the refund window shows what is left, A-54). */
    public function render()
    {
        $b = $this->booking();
        $deposit = $b ? SecurityDeposits::current($b) : null;

        return view('livewire.bookings.security-window', [
            'title' => match ($this->mode) {
                'edit' => 'تعديل التأمين',
                'refund' => 'رد التأمين',
                default => 'تسجيل تأمين',
            },
            'deposit' => $deposit,
            'left' => $deposit ? SecurityDeposits::available($deposit) : 0,
            'deducted' => $deposit ? SecurityDeposits::deducted($deposit) : 0,
            'branches' => Branch::query()->where('is_active', true)->orderBy('sort')->get(),
            'methods' => [PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank],
            'types' => SecurityType::cases(),
        ]);
    }

    private function saveAdd(): void
    {
        $this->validateForm([
            'amount' => ['required', Amount::positive()],
            'type' => ['required', 'in:'.implode(',', array_column(SecurityType::cases(), 'value'))],
            'method' => ['required', 'in:cash,cliq,bank'],
            'branch_id' => ['required', 'in:'.Branch::query()->where('is_active', true)->pluck('id')->implode(',')],
            'paid_date' => ['required', new DateField],
            'paid_time' => ['required', new TimeField],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => msg('E-001'), 'type.required' => msg('E-001'), 'type.in' => msg('E-001'),
            'method.required' => msg('E-001'), 'method.in' => msg('E-001'),
            'branch_id.required' => msg('E-001'), 'branch_id.in' => msg('E-001'),
            'paid_date.required' => msg('E-001'), 'paid_time.required' => msg('E-001'),
            'note.max' => msg('E-009', ['الحد' => 255]),
        ]);
        $this->checkMoney();

        try {
            DB::transaction(fn () => SecurityDeposits::record(
                $this->booking(), Money::parse($this->amount), SecurityType::from($this->type), PaymentMethod::from($this->method),
                (int) $this->branch_id, $this->at(), auth()->user(), $this->noteOrNull(), $this->version,
            ));
        } catch (Refusal $e) {
            $this->refused($e->refusal);

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->finished(msg('S-110'));
    }

    private function saveEdit(): void
    {
        $this->validateForm([
            'type' => ['required', 'in:'.implode(',', array_column(SecurityType::cases(), 'value'))],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'type.required' => msg('E-001'), 'type.in' => msg('E-001'),
            'note.max' => msg('E-009', ['الحد' => 255]),
        ]);

        try {
            DB::transaction(fn () => SecurityDeposits::edit($this->booking(), SecurityType::from($this->type), $this->noteOrNull(), auth()->user()));
        } catch (Refusal $e) {
            $this->refused($e->refusal);

            return;
        }

        $this->finished(msg('S-001'));
    }

    /** The refund's fields are checked, then C-110 asks with the amount that goes out (A-54). */
    private function askRefund(Booking $b): void
    {
        $this->validateForm([
            'method' => ['required', 'in:cash,cliq,bank'],
            'branch_id' => ['required', 'in:'.Branch::query()->where('is_active', true)->pluck('id')->implode(',')],
            'paid_date' => ['required', new DateField],
            'paid_time' => ['required', new TimeField],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'method.required' => msg('E-001'), 'method.in' => msg('E-001'),
            'branch_id.required' => msg('E-001'), 'branch_id.in' => msg('E-001'),
            'paid_date.required' => msg('E-001'), 'paid_time.required' => msg('E-001'),
            'note.max' => msg('E-009', ['الحد' => 255]),
        ]);
        $this->checkMoney();

        $deposit = SecurityDeposits::current($b);
        $left = $deposit ? SecurityDeposits::available($deposit) : 0;
        if ($left <= 0) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }
        $this->dispatch('confirm-security-refund', amount: Money::number($left), branch: (string) Branch::query()->find((int) $this->branch_id)?->name);
    }

    /** The checks that need the values together: the day is not in the future (E-116) and not closed (E-401). */
    private function checkMoney(): void
    {
        if ($this->at()->gt(CarbonImmutable::now(AmmanTime::ZONE))) {
            $this->fail('paid_date', msg('E-116'));
        }
    }

    private function refused(array $refusal): void
    {
        [$code, $vars] = $refusal;
        $this->dispatch('dania-invalid');
        $this->toast(msg($code, $vars), 'e', true);
    }

    private function finished(string $text): void
    {
        $this->formSaved();
        $this->toast($text);
        $this->dispatch('security-closed', saved: true);
    }

    private function fail(string $field, string $message): never
    {
        $this->dispatch('dania-invalid');
        throw ValidationException::withMessages([$field => $message]);
    }

    private function at(): CarbonImmutable
    {
        return (AmmanTime::parseDate($this->paid_date) ?? CarbonImmutable::now(AmmanTime::ZONE))
            ->setTimeFromTimeString(AmmanTime::parseTime($this->paid_time) ?? '00:00');
    }

    private function noteOrNull(): ?string
    {
        $note = trim($this->note);

        return $note === '' ? null : $note;
    }

    private function trimInputs(): void
    {
        foreach (['amount', 'note', 'paid_date', 'paid_time'] as $f) {
            $this->{$f} = trim($this->{$f});
        }
    }

    private function booking(): ?Booking
    {
        return Booking::query()->find($this->bookingId);
    }
}
