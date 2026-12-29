<?php

namespace App\Livewire\Bookings;

use App\Enums\FineCollection;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\ViolationType;
use App\Rules\Amount;
use App\Support\BookingFines;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\SecurityDeposits;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * BKG-12 «إضافة غرامة» (US-039): a window over BKG-07 («+ غرامة», #40). The violation's default amount fills the amount
 * and can be changed (A-42). «خصم من التأمين» is offered only with a refundable deposit still held. The rules and the writes
 * are in BookingFines; this window shows the messages.
 */
class FineWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    /** The version of the booking when the window opened (E-905 when it changed since). */
    #[Locked]
    public int $version = 0;

    public string $violation_type_id = '';

    public string $amount = '';

    public string $note = '';

    public string $collection = 'now';

    public string $method = 'cash';

    public string $branch_id = '';

    public function mount(int $bookingId, int $version): void
    {
        $this->bookingId = $bookingId;
        $this->version = $version;
        $this->branch_id = (string) ($this->booking()?->branch_id ?? '');
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access to fines). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** A-42: the violation's default amount fills the amount; the amount stays editable. */
    public function updatedViolationTypeId(string $value): void
    {
        $default = ViolationType::query()->find((int) $value)?->default_amount_fils;
        if ($default) {
            $this->amount = Money::number((int) $default);
        }
    }

    /** «حفظ» (BKG-12 #1): checks the fields (E-001, E-003, E-009), then the fine and its payment, then S-112. */
    public function save(): void
    {
        $this->trimInputs();
        $this->resetErrorBag();
        $this->validateForm([
            'violation_type_id' => ['required', 'in:'.ViolationType::choices()->pluck('id')->implode(',')],
            'amount' => ['required', Amount::positive()],
            'note' => ['nullable', 'string', 'max:255'],
            'collection' => ['required', 'in:'.implode(',', array_column(FineCollection::cases(), 'value'))],
            'method' => [$this->collection === FineCollection::Now->value ? 'required' : 'nullable', 'in:'.implode(',', array_keys($this->methodOptions($this->booking())))],
            'branch_id' => [$this->collection === FineCollection::Now->value && $this->movesBox() ? 'required' : 'nullable', 'in:'.Branch::choices()->pluck('id')->implode(',')],
        ], [
            'violation_type_id.required' => msg('E-001'), 'violation_type_id.in' => msg('E-001'),
            'amount.required' => msg('E-001'), 'collection.required' => msg('E-001'), 'collection.in' => msg('E-001'),
            'method.required' => msg('E-001'), 'method.in' => msg('E-001'),
            'branch_id.required' => msg('E-001'), 'branch_id.in' => msg('E-001'),
            'note.max' => msg('E-009', ['الحد' => 255]),
        ]);

        try {
            DB::transaction(fn () => BookingFines::add($this->booking(), [
                'violation_type_id' => (int) $this->violation_type_id,
                'amount' => Money::parse($this->amount),
                'note' => $this->note,
                'collection' => FineCollection::from($this->collection),
                'method' => $this->collection === FineCollection::Now->value ? PaymentMethod::from($this->method) : null,
                'branch_id' => $this->movesBox() ? (int) $this->branch_id : null,
            ], auth()->user()));
        } catch (Refusal $e) {
            $this->dispatch('dania-invalid');
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e', true);

            return;
        } catch (ValidationException $e) {
            $this->dispatch('dania-invalid');
            // the recorder names the day of the payment; this window has no date, so a closed box shows under the box
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn ($m, $k) => [$k === 'paid_date' ? 'branch_id' : $k => $m])->all());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->formSaved();
        $this->toast(msg('S-112'));
        $this->dispatch('fine-closed', saved: true);
    }

    /** «إلغاء» or Escape: the page closes the window. */
    public function close(): void
    {
        $this->dispatch('fine-closed', saved: false);
    }

    public function render()
    {
        $b = $this->booking();
        $deposit = $b ? SecurityDeposits::current($b) : null;

        return view('livewire.bookings.fine-window', [
            'violationTypes' => ViolationType::choices(),
            'branches' => Branch::choices(),
            'methods' => $this->methodOptions($b),
            'collections' => FineCollection::cases(),
            'securityLeft' => $deposit ? SecurityDeposits::available($deposit) : 0,
        ]);
    }

    /**
     * The methods of the fine (value => label): cash, CliQ, bank, «رصيد العميل» as before, and «نقاط الولاء» when the
     * customer's balance reaches the minimum (US-084, A-106). The recorder checks the points again when the fine is saved.
     *
     * @return array<string, string>
     */
    private function methodOptions(?Booking $b): array
    {
        $methods = [];
        foreach ([PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank, PaymentMethod::CustomerCredit] as $m) {
            $methods[$m->value] = $m->label();
        }
        $customer = $b?->customer_id;
        if (LoyaltyPoints::offered($customer)) {
            $methods[PaymentMethod::LoyaltyPoints->value] = LoyaltyPoints::methodLabel($customer);
        }

        return $methods;
    }

    private function movesBox(): bool
    {
        return $this->collection === FineCollection::Now->value
            && PaymentMethod::tryFrom($this->method)?->movesBox() === true;
    }

    private function trimInputs(): void
    {
        foreach (['amount', 'note'] as $f) {
            $this->{$f} = trim($this->{$f});
        }
    }

    private function booking(): ?Booking
    {
        return Booking::query()->find($this->bookingId);
    }
}
