<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Support\AmmanTime;
use App\Support\BookingCompletion;
use App\Support\BookingCopy;
use App\Support\BookingDifference;
use App\Support\BookingNumbers;
use App\Support\ConfirmationEffects;
use App\Support\HennaShare;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use App\Support\PaymentRecorder;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-04 «نموذج حجز رسم حنة» (US-045): a short form for a henna drawing, with no team, stock or extras (BR-022).
 * - Create («حفظ», «حفظ وإضافة آخر»): the booking is saved Confirmed (no draft for a henna, A-44). A payment goes through
 *   PaymentRecorder (a revenue entry «رسم حنة», pending). «إنهاء الحجز الآن» (A-32) completes it when it is paid in full and
 *   dated today or before. The share is recalculated for the creator's day (BR-151).
 * - Edit («حفظ التعديلات», route bkg04.edit): the fields only; the share of the old and the new day is recalculated.
 * Loyalty points are offered like customer credit (US-084); no commission on henna (BR-150).
 */
class HennaBookingForm extends Component
{
    use WithFormFeedback;
    use WithVersion;

    #[Locked]
    public int $bookingId = 0;

    /** E-118 when the booking is cancelled or completed: the form opens, but nothing saves. */
    public string $blocked = '';

    public string $branch_id = '';

    public ?int $customer_id = null;

    /** dd/mm/yyyy, as CMP-09 shows it. */
    public string $event_date = '';

    public string $start = '';

    public string $end = '';

    public string $venue = '';

    public string $final_price = '';

    public string $paid_now = '';

    public string $pay_method = 'cash';

    public string $cash_branch_id = '';

    public bool $complete_now = false;

    public string $notes = '';

    /** When the date was typed on a past day, C-109 («متابعة») sets this; a save then keeps the past date. */
    public bool $pastOk = false;

    public function mount(?int $booking = null): void
    {
        $user = auth()->user();
        $this->branch_id = (string) ($user->branch_id ?: Branch::choices()->first()?->id);
        $this->cash_branch_id = $this->branch_id;

        if ($booking !== null) {
            $b = Booking::query()->find($booking);
            abort_if($b === null || $b->type !== BookingType::Henna, 404);
            $this->bookingId = $b->id;
            $this->keepVersion($b);
            $this->fillFrom($b);
            if (in_array($b->status, [BookingStatus::Cancelled, BookingStatus::Completed], true)) {
                $this->blocked = msg('E-118');
            }

            return;
        }

        // a new form: the date and branch of «حفظ وإضافة آخر» or BKG-02, else today; the time rounded to 15 minutes
        $date = AmmanTime::parseDate((string) request()->query('date')) ?? CarbonImmutable::now(AmmanTime::ZONE);
        if ($branch = request()->query('branch')) {
            $this->branch_id = (string) $branch;
            $this->cash_branch_id = (string) $branch;
        }
        $this->event_date = AmmanTime::date($date);
        $now = CarbonImmutable::now(AmmanTime::ZONE);
        $start = $now->startOfHour()->addMinutes(15 * (int) round($now->minute / 15));
        $this->start = AmmanTime::time($start->format('H:i'));
        $this->end = AmmanTime::time($start->addHour()->format('H:i'));
        $this->venue = 'في الفرع';

        // BKG-02 passes ?customer= from a customer's page
        $customer = request()->query('customer');
        if (ctype_digit((string) $customer) && Customer::whereKey((int) $customer)->exists()) {
            $this->customer_id = (int) $customer;
        }

        // a copy of a henna (BKG-17, US-044-a): branch, customer, venue, times, price and notes; the date stays free
        if ($src = BookingCopy::formSource(BookingType::Henna)) {
            $this->branch_id = (string) $src->branch_id;
            $this->cash_branch_id = $this->branch_id;
            $this->customer_id = $src->customer_id;
            $this->venue = (string) $src->venue;
            $this->start = $src->starts_at ? AmmanTime::time($src->starts_at->format('H:i')) : $this->start;
            $this->end = $src->ends_at ? AmmanTime::time($src->ends_at->format('H:i')) : $this->end;
            $this->final_price = (int) $src->final_price_fils > 0 ? Money::forInput((int) $src->final_price_fils) : '';
            $this->notes = (string) $src->notes;
        }
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** «حفظ» and «حفظ وإضافة آخر» (create), «حفظ التعديلات» (edit). */
    public function save(): void
    {
        $this->submit(again: false);
    }

    public function saveAndNew(): void
    {
        $this->submit(again: true);
    }

    /** C-109 answered «متابعة»: the past date is kept and the save runs again. */
    public function continuePast(): void
    {
        $this->pastOk = true;
        $this->submit(again: false);
    }

    /** An empty paid amount follows the amount (field 8 «يساوي المبلغ») until the user types one. */
    public function updatedFinalPrice(string $value): void
    {
        if (trim($this->paid_now) === '') {
            $this->paid_now = $value;
        }
    }

    public function render()
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE);
        $paid = $this->paidFils();
        $final = (int) Money::parse($this->final_price);
        $date = AmmanTime::parseDate($this->event_date);
        $booking = $this->bookingId ? Booking::query()->find($this->bookingId) : null;
        $alreadyPaid = $booking ? (int) $booking->paid_fils : $paid;
        $title = $booking ? 'تعديل الحجز '.$booking->number : 'رسم حنة';

        return view('livewire.bookings.henna-booking-form', [
            'branches' => Branch::choices($this->branch_id !== '' ? (int) $this->branch_id : null),
            'methods' => $this->payMethods(),
            'editing' => $this->bookingId > 0,
            'title' => $title,
            'totals' => ['final' => Money::format($final), 'remaining' => Money::format(max($final - $alreadyPaid, 0))],
            'showsPayment' => $this->bookingId === 0,
            'showsComplete' => $this->bookingId === 0 && $final > 0 && $paid === $final && $date !== null && $date->lte($today->startOfDay()),
            'showsBox' => $this->bookingId === 0 && $paid > 0 && PaymentMethod::tryFrom($this->pay_method)?->movesBox(),
            'total' => HennaShare::total(auth()->id(), $today->toDateString()),
            'threshold' => Settings::int('henna_threshold'),
            'backUrl' => $this->bookingId ? route('bkg07', $this->bookingId) : route('bkg01'),
        ])->layout('components.layouts.app', ['title' => $title, 'screen' => 'BKG-04']);
    }

    /** The payment methods: cash, CliQ, bank, and «رصيد العميل» when the customer has credit. «نقاط الولاء» when the customer's balance reaches the minimum (US-084). */
    public function payMethods(): array
    {
        $methods = [];
        foreach ([PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank] as $m) {
            $methods[$m->value] = $m->label();
        }
        if ($this->customer_id && ($credit = PaymentRecorder::creditOf($this->customer_id)) > 0) {
            $methods[PaymentMethod::CustomerCredit->value] = PaymentMethod::CustomerCredit->label().' (المتاح '.Money::format($credit).')';
        }
        $customer = $this->customer_id ? (int) $this->customer_id : null;
        if (LoyaltyPoints::offered($customer)) {
            $methods[PaymentMethod::LoyaltyPoints->value] = LoyaltyPoints::methodLabel($customer);
        }

        return $methods;
    }

    private function submit(bool $again): void
    {
        $this->resetErrorBag();
        if ($this->blocked !== '') {
            $this->toast($this->blocked, 'e');

            return;
        }

        $v = $this->validated();
        if ($v === null) {
            $this->toast(msg('E-021'), 'e');
            $this->dispatch('dania-invalid');

            return;
        }
        if ($v['past'] && ! $this->pastOk) {
            $this->dispatch('confirm-past-date', date: $this->event_date);

            return;
        }

        try {
            $result = $this->bookingId ? $this->saveEdit($v) : $this->saveNew($v);
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        } catch (ValidationException $e) {
            // a rule checked again on the locked row (another payment, a box closed meanwhile)
            $map = ['amount' => 'paid_now', 'method' => 'pay_method', 'paid_date' => 'cash_branch_id'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }
            $this->dispatch('dania-invalid');

            return;
        }

        if ($result === null) {
            return;
        }

        if ($this->bookingId) {
            $this->formSaved();
            $this->toast(msg('S-103'));

            return;
        }

        if ($again) {
            session()->flash('toast', ['text' => msg('S-125', ['الرقم' => $result->number]), 'kind' => 's']);

            $this->redirectRoute('bkg04.new', ['branch' => $this->branch_id, 'date' => $v['day']], navigate: false);

            return;
        }

        session()->flash('toast', ['text' => msg('S-125', ['الرقم' => $result->number]), 'kind' => 's']);
        $this->redirectRoute('bkg07', $result, navigate: false);
    }

    /**
     * The fields checked in order (E-001, E-005, E-006, E-007, E-009, E-003, E-102, E-103), each message under its field.
     *
     * @return array<string, mixed>|null null when a field failed
     */
    private function validated(): ?array
    {
        $ok = true;
        $fail = function (string $field, string $code, array $vars = []) use (&$ok) {
            $this->addError($field, msg($code, $vars));
            $ok = false;
        };

        $branch = $this->branch_id !== '' ? Branch::query()->whereKey((int) $this->branch_id)->where('is_active', true)->first() : null;
        if (! $branch) {
            $fail('branch_id', 'E-001');
        }

        $date = $this->event_date === '' ? null : AmmanTime::parseDate($this->event_date);
        if ($this->event_date === '') {
            $fail('event_date', 'E-001');
        } elseif (! $date) {
            $fail('event_date', 'E-005');
        }

        $start = $this->start === '' ? null : AmmanTime::parseTime($this->start);
        if ($this->start === '') {
            $fail('start', 'E-001');
        } elseif (! $start) {
            $fail('start', 'E-006');
        }

        $end = $this->end === '' ? null : AmmanTime::parseTime($this->end);
        if ($this->end === '') {
            $fail('end', 'E-001');
        } elseif (! $end) {
            $fail('end', 'E-006');
        } elseif ($start && ($error = AmmanTime::checkEnd($start, $end))) {
            $fail('end', $error);
        }

        if (mb_strlen($this->venue) > 100) {
            $fail('venue', 'E-009', ['الحد' => 100]);
        }

        $final = $this->final_price === '' ? null : Money::parse($this->final_price);
        if ($this->final_price === '') {
            $fail('final_price', 'E-001');
        } elseif ($final === null || $final <= 0) {
            $fail('final_price', 'E-003');
        }

        $paid = 0;
        if ($this->bookingId === 0 && trim($this->paid_now) !== '') {
            $paid = Money::parse($this->paid_now);
            if ($paid === null || $paid < 0) {
                $fail('paid_now', 'E-003');
            } elseif ($final !== null && $paid > $final) {
                $fail('paid_now', 'E-102', ['المتبقي' => Money::number($final)]);
            }
        }

        if ($this->bookingId === 0 && $paid > 0) {
            $method = PaymentMethod::tryFrom($this->pay_method);
            if (! $method) {
                $fail('pay_method', 'E-001');
            } elseif ($method === PaymentMethod::CustomerCredit) {
                $credit = $this->customer_id ? PaymentRecorder::creditOf($this->customer_id) : 0;
                if ($credit < $paid) {
                    $fail('pay_method', 'E-103', ['الرصيد' => Money::number($credit)]);
                }
            } elseif ($method->movesBox() && $this->cash_branch_id === '') {
                $fail('cash_branch_id', 'E-001');
            }
        }

        if (mb_strlen($this->notes) > 1000) {
            $fail('notes', 'E-009', ['الحد' => 1000]);
        }

        if (! $ok || $date === null || $start === null || $end === null || $final === null) {
            return null;
        }

        $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
        $complete = $this->bookingId === 0 && $this->complete_now && $paid === $final && $date->lte($today);

        return [
            'branch_id' => (int) $branch->id,
            'customer_id' => $this->customer_id,
            'event_date' => $date->toDateString(),
            'day' => $date->toDateString(),
            'past' => $date->lt($today),
            'starts_at' => AmmanTime::parseMoment($this->event_date, $this->start),
            'ends_at' => AmmanTime::parseMoment($this->event_date, $this->end),
            'venue' => $this->venue === '' ? null : $this->venue,
            'final_price_fils' => $final,
            'notes' => $this->notes === '' ? null : $this->notes,
            'paid' => $paid,
            'method' => PaymentMethod::tryFrom($this->pay_method),
            'cash_branch_id' => (int) $this->cash_branch_id,
            'complete' => $complete,
        ];
    }

    /** @return ?Booking null when nothing was saved */
    private function saveNew(array $v): ?Booking
    {
        $user = auth()->user();

        return DB::transaction(function () use ($v, $user) {
            HennaShare::lock($user->id);
            $values = collect($v)->only(['branch_id', 'customer_id', 'event_date', 'starts_at', 'ends_at', 'venue', 'final_price_fils', 'notes'])->all();
            $booking = new Booking([
                ...$values,
                'number' => BookingNumbers::next(),
                'type' => BookingType::Henna,
                'status' => BookingStatus::Confirmed,
                'created_by' => $user->id,
                'responsible_user_id' => $user->id,
            ]);
            $booking->save();

            if ($v['paid'] > 0) {
                PaymentRecorder::record($booking->id, [
                    'amount' => $v['paid'],
                    'method' => $v['method'],
                    'branch_id' => $v['method']->movesBox() ? $v['cash_branch_id'] : null,
                    'paid_at' => CarbonImmutable::now(AmmanTime::ZONE),
                    'received_by' => $user->id,
                    'reference_no' => null,
                    'note' => null,
                ], $user);
            }

            // the confirmation effects (N-01 with a number, as the prototype sends it: open decision UC-09)
            ConfirmationEffects::apply($booking->fresh(), $user);
            HennaShare::refresh($user->id, $v['day']);

            if ($v['complete']) {
                $fresh = $booking->fresh();
                BookingCompletion::complete($fresh, (int) $fresh->version, $user);
            }

            return $booking->fresh();
        });
    }

    /** @return ?Booking the saved booking, null when a change was refused */
    private function saveEdit(array $v): ?Booking
    {
        $b = Booking::query()->findOrFail($this->bookingId);
        $oldDay = $b->event_date?->toDateString();
        $creator = (int) $b->created_by;

        $b->fill([
            'branch_id' => $v['branch_id'],
            'customer_id' => $v['customer_id'],
            'event_date' => $v['event_date'],
            'starts_at' => $v['starts_at'],
            'ends_at' => $v['ends_at'],
            'venue' => $v['venue'],
            'final_price_fils' => $v['final_price_fils'],
            'notes' => $v['notes'],
        ]);

        return DB::transaction(function () use ($b, $oldDay, $creator, $v) {
            HennaShare::lock($creator);
            $b->withAuditRows(BookingDifference::rows($b));
            if (! $this->saveVersioned($b)) {   // E-905 shown; the inputs stay
                return null;
            }
            BookingDifference::move($b, auth()->user());   // paid above the new price: to her credit (BR-080)
            HennaShare::refresh($creator, $oldDay);
            if ($oldDay !== $v['event_date']) {
                HennaShare::refresh($creator, $v['event_date']);
            }

            return $b->fresh();
        });
    }

    private function fillFrom(Booking $b): void
    {
        $this->branch_id = (string) $b->branch_id;
        $this->cash_branch_id = (string) $b->branch_id;
        $this->customer_id = $b->customer_id;
        $this->event_date = $b->event_date ? AmmanTime::date($b->event_date) : '';
        $this->start = $b->starts_at ? AmmanTime::time($b->starts_at->format('H:i')) : '';
        $this->end = $b->ends_at ? AmmanTime::time($b->ends_at->format('H:i')) : '';
        $this->venue = (string) $b->venue;
        $this->final_price = Money::number((int) $b->final_price_fils);
        $this->notes = (string) $b->notes;
    }

    private function paidFils(): int
    {
        return $this->bookingId === 0 ? (int) (Money::parse($this->paid_now) ?? 0) : 0;
    }
}
