<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Livewire\Bookings\Concerns\ChangesConfirmedBooking;
use App\Livewire\Bookings\Concerns\WithBookingParts;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingConfirmation;
use App\Support\BookingLines;
use App\Support\BookingNumbers;
use App\Support\BookingTransport;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\SecurityDeposits;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-05 «نموذج حجز تأجير أغراض» (US-046): one page for renting items from stock. The rental's pickup and return are kept in
 * delivery_at and return_at, and mirrored in starts_at and ends_at so the item conflict check (W-101, BR-036) reads them.
 * - «حفظ كمسودة» checks the branch and the pickup only (A-35).
 * - «حفظ وتأكيد» checks everything: E-104 (at least one rented item), E-106 (the return after the pickup), the address for a
 *   delivery (A-38), the price. Then BookingConfirmation::confirm() runs the confirmation effects (N-01, N-10, N-17 and the
 *   warehouse preparation task of the items kept in «المستودع»).
 *   The deposit is required (E-101, fields 22–25) and goes through PaymentRecorder, which confirms the booking, and the
 *   security deposit (26–28) is recorded with it, as BKG-03 does.
 * - A confirmed, postponed, delivered or returned rental opens in edit mode (US-087): ChangesConfirmedBooking.
 * The lines are items of stock, supplier items, other requests and external payments (FSD BKG-05, field 13).
 */
class RentalBookingForm extends Component
{
    use ChangesConfirmedBooking;
    use WithBookingParts;
    use WithFormFeedback;
    use WithPhotos;
    use WithVersion;

    #[Locked]
    public int $bookingId = 0;

    /** E-118 when the booking is cancelled or completed: the form opens, but nothing saves. */
    public string $blocked = '';

    public string $branch_id = '';

    /** R1, optional. */
    public string $event_type_id = '';

    public string $map_url = '';

    public ?int $customer_id = null;

    public string $pickup_date = '';

    public string $pickup_time = '';

    public string $return_date = '';

    public string $return_time = '';

    /** «pickup» («استلام من الفرع») or «delivery» («توصيل»). */
    public string $delivery_method = 'pickup';

    public string $address = '';

    public string $notes = '';

    public function mount(?int $booking = null): void
    {
        $user = auth()->user();
        $this->branch_id = (string) ($user->branch_id ?: Branch::choices()->first()?->id);
        $this->cash_branch_id = $this->branch_id;
        $this->photos['photos'] = [];

        if ($booking !== null) {
            $b = Booking::query()->find($booking);
            abort_if($b === null || $b->type !== BookingType::Rental, 404);
            if ($b->status === BookingStatus::Postponed && $b->postponed_without_date) {
                $this->redirectRoute('bkg07', ['booking' => $b->id], navigate: false);   // its date comes first, in BKG-13 (US-040)

                return;
            }
            if (in_array($b->status, [BookingStatus::Cancelled, BookingStatus::Completed], true)) {
                $this->blocked = msg('E-118');
            }
            $this->editing = self::isChangeable($b);
            $this->bookingId = $b->id;
            $this->keepVersion($b);
            $this->fillFrom($b);

            return;
        }

        // BKG-02 passes ?date= (the pickup day) and ?customer=
        $date = AmmanTime::parseDate((string) request()->query('date'));
        if ($date) {
            $this->pickup_date = AmmanTime::date($date);
            $this->updatedPickupDate();
        }
        if ($customer = request()->query('customer')) {
            if (ctype_digit((string) $customer) && Customer::whereKey((int) $customer)->exists()) {
                $this->customer_id = (int) $customer;
            }
        }
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function lineKinds(): array
    {
        return [LineType::InventoryItem->value, LineType::ExternalItem->value, LineType::OtherRequest->value, BookingLines::EXTERNAL_PAYMENT];
    }

    public function branches(): Collection
    {
        return Branch::choices($this->branch_id !== '' ? (int) $this->branch_id : null);
    }

    /** R3: the return starts one day after the pickup, at the same time, until it is typed. */
    public function updatedPickupDate(): void
    {
        $day = AmmanTime::parseDate($this->pickup_date);
        if ($day && trim($this->return_date) === '') {
            $this->return_date = AmmanTime::date($day->addDay());
        }
    }

    public function updatedPickupTime(): void
    {
        if (trim($this->return_time) === '' && AmmanTime::parseTime($this->pickup_time) !== null) {
            $this->return_time = $this->pickup_time;
        }
    }

    /** Before C-102: a draft's checks. */
    public function checkDraft(): bool
    {
        return $this->checked(confirm: false) !== null;
    }

    /** Before C-103: every check of «حفظ وتأكيد»; the deposit as C-103 shows it, or null when a field is wrong. */
    public function checkConfirm(): ?string
    {
        return $this->checked(confirm: true) === null ? null : Money::number((int) Money::parse($this->deposit));
    }

    /** «حفظ كمسودة» (after C-102 in the browser). */
    public function saveDraft(): void
    {
        $this->save(confirm: false);
    }

    /** «حفظ وتأكيد» (after C-103 in the browser): the booking, its deposit and its confirmation at once. */
    public function saveConfirm(): void
    {
        $this->save(confirm: true);
    }

    public function render()
    {
        $timing = $this->timing();
        $booking = $this->bookingId ? Booking::query()->find($this->bookingId) : null;
        $fines = $booking ? BookingBalance::activeFines($booking) : 0;
        $typed = $this->editing ? 0 : max(0, (int) Money::parse($this->deposit));
        $title = $booking ? 'تعديل الحجز '.$booking->number : 'تأجير أغراض';
        $final = Money::parse($this->final_price) ?? 0;

        return view('livewire.bookings.rental-booking-form', [
            'branches' => $this->branches(),
            'eventTypes' => EventType::choices($booking?->event_type_id),
            'saved' => $this->bookingId > 0,
            'transportTypes' => TransportType::cases(),
            'transportOptions' => BookingTransport::options(),
            'suggested' => $this->suggested(),
            'finalDiff' => $this->finalDiff(),
            'differs' => trim($this->final_price) !== '' && $final !== $this->suggested(),
            'changes' => $this->editing ? $this->changeRows($this->readyValues()) : [],
            'timing' => $timing,
            'title' => $title,
            'totals' => ['final' => Money::format($final), 'remaining' => Money::format(max($final + $fines - (int) $booking?->paid_fils - $typed, 0))],
            'pickupDay' => AmmanTime::parseDate($this->pickup_date)?->toDateString(),
            'backUrl' => $this->bookingId ? route('bkg07', $this->bookingId) : route('bkg01'),
            'lineRows' => array_map(fn (array $row) => ['row' => $row, 'warning' => $this->clashFor($row)], $this->lines),
        ])->layout('components.layouts.app', ['title' => $title, 'screen' => 'BKG-05']);
    }

    /** The pickup and the return as Amman local times, for BKG-08's item check (W-101); empty until both are valid. */
    public function timing(): array
    {
        $start = $this->moment($this->pickup_date, $this->pickup_time);
        $end = $this->moment($this->return_date, $this->return_time);
        if (! $start || ! $end) {
            return [];
        }

        return [
            'date' => $start->toDateString(),
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $end->format('Y-m-d H:i:s'),
        ];
    }

    /** One place for both saves: the checks, then the booking, its items and (for «حفظ وتأكيد») the confirmation. */
    private function save(bool $confirm): void
    {
        if ($this->editing) {
            return;   // a confirmed rental is saved with «حفظ التعديلات» (US-087)
        }
        $v = $this->checked($confirm);
        if ($v === null) {
            return;
        }
        if (! $this->once($confirm ? 'saveConfirm' : 'saveDraft', [...$v, 'booking' => $this->bookingId, 'lines' => $this->lines, 'v' => $this->version])) {
            return;   // the second tap of the same save
        }

        try {
            $booking = $this->persist($v, $confirm);
        } catch (ValidationException $e) {
            // a rule checked again on the locked row: another payment, the credit, or a box closed meanwhile
            $map = ['amount' => 'deposit', 'method' => 'pay_method', 'paid_date' => 'cash_branch_id', 'driver' => 'transport_key'];
            foreach ($e->errors() as $key => $messages) {
                $key === 'booking' ? $this->toast($messages[0], 'e', true) : $this->addError($map[$key] ?? $key, $messages[0]);
            }
            $this->dispatch('dania-invalid');

            return;
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1] ?? []), 'e', true);

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }
        if ($booking === null) {
            return;   // E-905 is shown; the inputs stay
        }

        $this->formSaved();
        // the page changes: the message waits for the next one
        session()->flash('toast', ['text' => msg($confirm ? 'S-102' : ($this->bookingId ? 'S-103' : 'S-101'), ['الرقم' => $booking->number]), 'kind' => 's']);
        $this->redirectRoute('bkg07', ['booking' => $booking->id], navigate: false);
    }

    /** The checks with E-118 first and E-021 at the end; null when something is wrong. */
    private function checked(bool $confirm): ?array
    {
        $this->resetErrorBag();
        if ($this->blocked !== '') {
            $this->toast($this->blocked, 'e');

            return null;
        }
        $v = $this->validated($confirm);
        if ($v === null) {
            $this->toast(msg('E-021'), 'e');
            $this->dispatch('dania-invalid');
        }

        return $v;
    }

    protected function changedValues(): ?array
    {
        $v = $this->checked(confirm: true);

        return $v === null ? null : $this->columns($v);
    }

    /** The columns for «مراجعة التغييرات» while the form is open: null until the dates and the price can be read. */
    private function readyValues(): ?array
    {
        $pickup = $this->moment($this->pickup_date, $this->pickup_time);
        $return = $this->moment($this->return_date, $this->return_time);
        $price = Money::parse($this->final_price);

        return $pickup && $return && $price !== null && $this->branch_id !== ''
            ? $this->columns(['branch_id' => (int) $this->branch_id, 'customer_id' => $this->customer_id, 'pickup' => $pickup, 'return' => $return, 'final_price_fils' => $price])
            : null;
    }

    /**
     * The checks in the form's order. A draft needs the branch and the pickup (A-35); «حفظ وتأكيد» needs all of them.
     *
     * @return array<string, mixed>|null null when a field failed; the message is under the field
     */
    private function validated(bool $confirm): ?array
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

        $pickup = $this->moment($this->pickup_date, $this->pickup_time, 'pickup_date', 'pickup_time', $fail);

        // a draft may have no return yet (A-35), but the one typed is checked and kept
        $return = null;
        if ($confirm || trim($this->return_date) !== '' || trim($this->return_time) !== '') {
            $return = $this->moment($this->return_date, $this->return_time, 'return_date', 'return_time', $fail);
            if ($pickup && $return && ! $return->gt($pickup)) {
                $fail('return_date', 'E-106');   // BKG-05 R3: under the field
            }
        }
        if (mb_strlen($this->address) > 300) {
            $fail('address', 'E-009', ['الحد' => 300]);
        }
        if ($confirm) {
            if ($this->delivery_method === 'delivery' && trim($this->address) === '') {
                $fail('address', 'E-001');
            }
            if (! collect($this->lines)->contains(fn (array $r) => $r['type'] === LineType::InventoryItem->value) && $this->hadLine(LineType::InventoryItem)) {
                $this->addError('lines', msg('E-104'));   // BKG-05 R6, shown under the list of items
                $ok = false;
            }
            $price = trim($this->final_price) === '' ? null : Money::parse($this->final_price);
            if (trim($this->final_price) === '') {
                $fail('final_price', 'E-001');
            } elseif ($price === null || $price <= 0) {
                $fail('final_price', 'E-003');
            }
        }

        $ok = $this->passes($this->partRules($confirm && ! $this->editing)) && $ok;
        if ($ok && ! $this->editing) {
            $ok = $this->passesParts($confirm);
        }

        if (! $ok) {
            return null;
        }

        return [
            'branch_id' => (int) $branch->id,
            'customer_id' => $this->customer_id,
            'pickup' => $pickup,
            'return' => $return,
            'final_price_fils' => $confirm ? (int) Money::parse($this->final_price) : (int) (Money::parse($this->final_price) ?? 0),
        ];
    }

    private function partRules(bool $deposit): array
    {
        return [
            'event_type_id' => ['nullable', 'in:'.EventType::choices($this->event_type_id !== '' ? (int) $this->event_type_id : null)->pluck('id')->implode(',')],
            'map_url' => ['nullable', 'string', 'max:500', 'regex:#^https://\S+$#'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...($this->editing ? [] : $this->securityRules()),
            ...($deposit ? $this->depositRules(true) : []),
        ];
    }

    /** The rules of the shared fields, with their messages under the fields. */
    private function passes(array $rules): bool
    {
        $this->map_url = trim($this->map_url);
        foreach (['deposit', 'security', 'reference_no'] as $field) {
            $this->{$field} = trim($this->{$field});
        }
        $check = Validator::make($this->only(array_keys($rules)), $rules, [
            'event_type_id.in' => msg('E-001'), 'map_url.regex' => msg('E-017'), 'map_url.max' => msg('E-017'),
            'notes.max' => msg('E-009', ['الحد' => 1000]), 'deposit.required' => msg('E-101'),
            'pay_method.required' => msg('E-001'), 'pay_method.in' => msg('E-001'),
            'cash_branch_id.required' => msg('E-001'), 'cash_branch_id.in' => msg('E-001'), 'reference_no.max' => msg('E-009', ['الحد' => 50]),
        ]);
        foreach ($check->errors()->toArray() as $key => $messages) {
            $this->addError($key, $messages[0]);
        }

        return ! $check->fails();
    }

    /** The driver (E-001), the security deposit (E-120) and, to confirm, E-102, E-103, the points and E-401 on the deposit. */
    private function passesParts(bool $confirm): bool
    {
        try {
            $this->checkTransport();
            $this->checkSecurity($confirm);
            if ($confirm) {
                $this->checkDeposit((int) Money::parse($this->final_price) - (int) (Booking::query()->find($this->bookingId)?->paid_fils ?? 0));
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return false;
        }

        return true;
    }

    /** The booking's columns. The pickup and the return are mirrored in starts_at and ends_at (W-101 reads them). */
    private function columns(array $v): array
    {
        $delivery = $this->delivery_method === 'delivery';

        return [
            'branch_id' => $v['branch_id'],
            'event_type_id' => $this->event_type_id !== '' ? (int) $this->event_type_id : null,
            'customer_id' => $v['customer_id'],
            'event_date' => $v['pickup']?->toDateString(),
            'starts_at' => $v['pickup'],
            'ends_at' => $v['return'],
            'delivery_at' => $v['pickup'],
            'return_at' => $v['return'],
            'delivery_method' => $delivery ? 'delivery' : 'pickup',
            'delivery_address' => $delivery && trim($this->address) !== '' ? $this->address : null,
            'map_url' => $this->map_url === '' ? null : $this->map_url,
            'notes' => trim($this->notes) === '' ? null : $this->notes,
            'final_price_fils' => $v['final_price_fils'],
            'final_price_edited' => $this->finalEdited,
        ];
    }

    /**
     * The booking, its photos, driver and lines, then (to confirm) its deposit, which confirms it (BR-032), and the security
     * deposit: one transaction. Null when E-905 refused the save.
     */
    private function persist(array $v, bool $confirm): ?Booking
    {
        $user = auth()->user();
        $values = $this->columns($v);

        return DB::transaction(function () use ($values, $confirm, $user) {
            $creating = $this->bookingId === 0;
            if ($creating) {
                $b = new Booking([
                    ...$values,
                    'number' => BookingNumbers::next(),
                    'type' => BookingType::Rental,
                    'status' => BookingStatus::Draft,
                    'created_by' => $user->id,
                    'responsible_user_id' => $user->id,
                ]);
                $b->save();
            } else {
                $b = Booking::query()->lockForUpdate()->findOrFail($this->bookingId);
                if ($b->status !== BookingStatus::Draft) {   // confirmed from another screen meanwhile
                    throw new Refusal(['E-905', []]);
                }
                $b->fill($values);
                if (! $this->saveVersioned($b)) {
                    return null;
                }
            }

            $this->savePhotos('photos', $b, Booking::PHOTOS);
            $this->saveDriver($b);
            BookingLines::syncDraft($b, $this->lines, $user, $creating);

            if ($confirm) {
                $this->recordDeposit($b);   // N-01, N-10, N-17 and the warehouse tasks come with the confirmation
                $this->recordSecurity($b->fresh());
            } else {
                SecurityDeposits::keepDraft($b, (int) Money::parse($this->security), $this->securityType(), null);
            }

            return $b->fresh();
        });
    }

    /** A date and a time typed in CMP-09 and CMP-08 style, as one Amman moment; the errors go under the named fields. */
    private function moment(string $date, string $time, ?string $dateField = null, ?string $timeField = null, ?\Closure $fail = null): ?CarbonImmutable
    {
        $d = trim($date) === '' ? null : AmmanTime::parseDate($date);
        $t = trim($time) === '' ? null : AmmanTime::parseTime($time);

        if ($fail !== null) {
            if (trim($date) === '') {
                $fail($dateField, 'E-001');
            } elseif (! $d) {
                $fail($dateField, 'E-005');
            }
            if (trim($time) === '') {
                $fail($timeField, 'E-001');
            } elseif ($t === null) {
                $fail($timeField, 'E-006');
            }
        }

        if (! $d || $t === null) {
            return null;
        }

        return CarbonImmutable::parse($d->toDateString().' '.$t, AmmanTime::ZONE);
    }

    private function fillFrom(Booking $b): void
    {
        $this->branch_id = (string) $b->branch_id;
        $this->customer_id = $b->customer_id;
        $this->pickup_date = $b->delivery_at ? AmmanTime::date($b->delivery_at) : '';
        $this->pickup_time = $b->delivery_at ? AmmanTime::time($b->delivery_at->format('H:i')) : '';
        $this->return_date = $b->return_at ? AmmanTime::date($b->return_at) : '';
        $this->return_time = $b->return_at ? AmmanTime::time($b->return_at->format('H:i')) : '';
        $this->delivery_method = (string) ($b->delivery_method ?: 'pickup');
        $this->address = (string) $b->delivery_address;
        $this->final_price = $b->final_price_fils ? Money::number((int) $b->final_price_fils) : '';
        $this->finalEdited = (bool) $b->final_price_edited || ($b->final_price_fils && (int) $b->final_price_fils !== BookingLines::suggested(BookingLines::rowsOf($b)));
        $this->notes = (string) $b->notes;
        $this->event_type_id = (string) ($b->event_type_id ?? '');
        $this->map_url = (string) $b->map_url;
        $this->cash_branch_id = $this->branch_id;
        $this->lines = BookingLines::rowsOf($b);
        $this->fillTransport($b);
        $this->fillSecurity($b);
        $this->loadPhotos('photos', $b, Booking::PHOTOS);
    }
}
