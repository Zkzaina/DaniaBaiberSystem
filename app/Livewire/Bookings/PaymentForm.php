<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\User;
use App\Rules\Amount;
use App\Rules\DateField;
use App\Rules\TimeField;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingConfirmation;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use App\Support\PaymentRecorder;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * BKG-10 · تسجيل دفعة (US-035). A window over BKG-07 (US-048b): BookingPage embeds it ($embedded) and listens for
 * «payment-closed»; route bkg10 opens BKG-07 with the window open. SA, AD and EM; never WH (checked on every request).
 * The amount may not pass the remaining (E-102); a draft must have its confirmation fields (E-124) and is confirmed
 * by the payment after C-103; a closed box day refuses it (E-401). After saving the window shows S-109 with
 * «طباعة الإيصال» (DOC-02, US-053) and «إغلاق». «نقاط الولاء» is offered when the customer's balance reaches the minimum (US-084).
 */
class PaymentForm extends Component
{
    use WithFormFeedback, WithVersion;

    #[Locked]
    public int $bookingId;

    public string $amount = '';

    public string $method = 'cash';

    public string $branch_id = '';

    public string $paid_date = '';

    public string $paid_time = '';

    public string $received_by = '';

    public string $reference_no = '';

    public string $note = '';

    /** After «تسجيل»: the success state. */
    #[Locked]
    public ?int $paymentId = null;

    #[Locked]
    public bool $confirmedNow = false;

    /** Inside BKG-07 (US-048b): closing says «payment-closed» to the page instead of leaving it. */
    #[Locked]
    public bool $embedded = false;

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(Booking $booking, bool $embedded = false)
    {
        $this->embedded = $embedded;
        if (! self::canPay($booking) && ! $embedded) {
            return $this->redirectRoute('bkg07', $booking, navigate: false);
        }

        $this->bookingId = $booking->id;
        $now = CarbonImmutable::now(AmmanTime::ZONE);
        $this->branch_id = (string) $booking->branch_id;
        $this->paid_date = AmmanTime::date($now);
        $this->paid_time = AmmanTime::time($now->format('H:i'));
        // «المستلم»: the current user for AD and EM; SA chooses (prototype)
        $user = auth()->user();
        $this->received_by = in_array($user->role, [Role::AD, Role::EM], true) && $user->is_active ? (string) $user->id : '';

        return null;
    }

    /** BKG-07 #7: the status allows it (6.1.1) and something is left to pay; a draft always (it is confirmed). */
    public static function canPay(Booking $b): bool
    {
        return match ($b->status) {
            BookingStatus::Draft => true,
            BookingStatus::Cancelled => false,
            default => BookingBalance::remaining($b) > 0,
        };
    }

    public function booking(): Booking
    {
        return Booking::query()->with(['customer:id,name', 'branch:id,name'])->findOrFail($this->bookingId);
    }

    public function remaining(): int
    {
        return BookingBalance::remaining($this->booking());
    }

    public function credit(): int
    {
        return PaymentRecorder::creditOf($this->booking()->customer_id);
    }

    /**
     * @return array<string, string> the methods offered (field 3): «رصيد العميل» only with credit, showing it;
     *                               «نقاط الولاء» only for a customer whose balance reaches the minimum (A-106).
     */
    public function methods(): array
    {
        $methods = [];
        foreach ([PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank] as $m) {
            $methods[$m->value] = $m->label();
        }
        if (($credit = $this->credit()) > 0) {
            $methods[PaymentMethod::CustomerCredit->value] = PaymentMethod::CustomerCredit->label().' (المتاح '.Money::format($credit).')';
        }
        $customer = $this->booking()->customer_id;
        if (LoyaltyPoints::offered($customer)) {
            $methods[PaymentMethod::LoyaltyPoints->value] = LoyaltyPoints::methodLabel($customer);
        }

        return $methods;
    }

    public function branches(): Collection
    {
        return Branch::choices($this->booking()->branch_id);
    }

    /** «المستلم»: active AD and EM users (field 6). */
    public function receivers(): Collection
    {
        return User::query()->where('is_active', true)->whereIn('role', [Role::AD->value, Role::EM->value])
            ->orderBy('name')->get(['id', 'name']);
    }

    /** Field 2 «النوع», read only, follows the amount. */
    public function kindLabel(): string
    {
        $fils = Money::parse($this->amount);

        return $fils && $fils > 0 ? PaymentRecorder::kindFor($this->booking(), $fils)->label() : '—';
    }

    /** «المتبقي كاملاً». */
    public function fillRemaining(): void
    {
        $this->amount = Money::forInput($this->remaining());
        $this->resetValidation('amount');
    }

    /**
     * «تسجيل»: checks the fields; a draft is checked for its confirmation fields (E-124) and then asks C-103 in the
     * browser before save(); another booking is saved at once.
     */
    public function submit(): void
    {
        $this->check();
        $b = $this->booking();
        if ($b->status === BookingStatus::Draft) {
            if ($missing = BookingConfirmation::missing($b)) {
                $text = msg('E-124', ['الحقول' => implode('، ', $missing)]);
                $this->toast($text, 'e', true);
                $this->fail('booking', $text);
            }
            $this->dispatch('payment-confirm-draft', amount: Money::number(Money::parse($this->amount)));

            return;
        }
        $this->save();
    }

    public function save(): void
    {
        $this->check();
        $b = $this->booking();
        if (! self::canPay($b)) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        $data = [
            'amount' => Money::parse($this->amount),
            'method' => PaymentMethod::from($this->method),
            'branch_id' => $this->branch_id === '' ? null : (int) $this->branch_id,
            'paid_at' => $this->paidAt(),
            'received_by' => (int) $this->received_by,
            'reference_no' => $this->showsReference() ? trim($this->reference_no) : null,
            'note' => trim($this->note),
        ];
        // FSD §7.4: the same payment sent again within 10 seconds is refused
        if (! $this->once('payment', ['booking' => $b->id, ...array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : (string) $v, $data)])) {
            return;
        }

        try {
            [$payment, $confirmed] = PaymentRecorder::record($b->id, $data, auth()->user());
        } catch (ValidationException $e) {
            $this->dispatch('dania-invalid');
            if (isset($e->errors()['booking'])) {
                $this->toast($e->errors()['booking'][0], 'e', true);
            }
            throw $e;
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e', true);   // the confirmation refused: a product ran out (E-109)

            return;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->paymentId = $payment->id;
        $this->confirmedNow = $confirmed;
        $this->formSaved();
        $this->toast(msg('S-109', ['المبلغ' => Money::number($payment->amount_fils)]));
    }

    /** «إغلاق», «إلغاء» or Escape inside BKG-07: the page closes the window and reads the booking again. */
    public function close(): void
    {
        $this->dispatch('payment-closed', saved: $this->paymentId !== null);
    }

    public function payment(): ?BookingPayment
    {
        return $this->paymentId ? BookingPayment::query()->with('transaction')->find($this->paymentId) : null;
    }

    public function showsReference(): bool
    {
        return in_array($this->method, [PaymentMethod::Cliq->value, PaymentMethod::Bank->value], true);
    }

    /* ---------- checks ---------- */

    private function check(): void
    {
        foreach (['amount', 'reference_no', 'note', 'paid_date', 'paid_time'] as $f) {
            $this->{$f} = trim($this->{$f});
        }
        $boxed = PaymentMethod::tryFrom($this->method)?->movesBox() ?? true;

        $this->validateForm([
            'amount' => ['required', Amount::positive()],
            'method' => ['required', 'in:'.implode(',', array_keys($this->methods()))],
            'branch_id' => $boxed ? ['required', 'in:'.$this->branches()->pluck('id')->implode(',')] : ['nullable'],
            'paid_date' => ['required', new DateField],
            'paid_time' => ['required', new TimeField],
            'received_by' => ['required', 'in:'.$this->receivers()->pluck('id')->implode(',')],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => msg('E-001'), 'method.required' => msg('E-001'), 'method.in' => msg('E-001'),
            'branch_id.required' => msg('E-001'), 'branch_id.in' => msg('E-001'),
            'paid_date.required' => msg('E-001'), 'paid_time.required' => msg('E-001'),
            'received_by.required' => msg('E-001'), 'received_by.in' => msg('E-001'),
            'reference_no.max' => msg('E-009', ['الحد' => 50]), 'note.max' => msg('E-009', ['الحد' => 255]),
        ]);

        // the rules that need the values together
        $fils = Money::parse($this->amount);
        if ($fils > ($remaining = $this->remaining())) {
            $this->fail('amount', msg('E-102', ['المتبقي' => Money::number($remaining)]));
        }
        if ($this->method === PaymentMethod::CustomerCredit->value && $fils > ($credit = $this->credit())) {
            $this->fail('method', msg('E-103', ['الرصيد' => Money::number($credit)]));
        }
        if ($this->paidAt()->gt(CarbonImmutable::now(AmmanTime::ZONE))) {
            $this->fail('paid_date', msg('E-116'));
        }
    }

    private function paidAt(): CarbonImmutable
    {
        return AmmanTime::parseDate($this->paid_date)->setTimeFromTimeString(AmmanTime::parseTime($this->paid_time));
    }

    private function fail(string $field, string $message): never
    {
        $this->dispatch('dania-invalid');
        throw ValidationException::withMessages([$field => $message]);
    }

    public function render()
    {
        $b = $this->booking();

        return view('livewire.bookings.payment-form', ['b' => $b])
            ->layout('components.layouts.app', ['title' => 'تسجيل دفعة — '.$b->number, 'screen' => 'BKG-10']);
    }
}
