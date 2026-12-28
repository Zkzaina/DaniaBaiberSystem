<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Support\AmmanTime;
use App\Support\BookingConfirmation;
use App\Support\BookingLines;
use App\Support\BookingNumbers;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * BKG-05 «نموذج حجز تأجير أغراض» (US-046): one page for renting items from stock. The rental's pickup and return are kept in
 * delivery_at and return_at, and mirrored in starts_at and ends_at so the item conflict check (W-101, BR-036) reads them.
 * - «حفظ كمسودة» checks the branch and the pickup only (A-35).
 * - «حفظ وتأكيد» checks everything: E-104 (at least one rented item), E-106 (the return after the pickup), the address for a
 *   delivery (A-38), the price. Then BookingConfirmation::confirm() runs the confirmation effects (N-01, N-10, N-17 and the
 *   warehouse preparation task of the items kept in «المستودع»).
 * Only items are rented here; the other sections (deposit, security, transport, photos) come with their stories.
 */
class RentalBookingForm extends Component
{
    use WithFormFeedback;
    use WithVersion;

    #[Locked]
    public int $bookingId = 0;

    /** E-118 when the booking is cancelled or completed: the form opens, but nothing saves. */
    public string $blocked = '';

    public string $branch_id = '';

    public ?int $customer_id = null;

    public string $pickup_date = '';

    public string $pickup_time = '';

    public string $return_date = '';

    public string $return_time = '';

    /** «pickup» («استلام من الفرع») or «delivery» («توصيل»). */
    public string $delivery_method = 'pickup';

    public string $address = '';

    public string $final_price = '';

    public string $notes = '';

    /** The rented items (inventory_item rows, as BKG-08 hands them back). */
    public array $lines = [];

    /** The open BKG-08 window: kind, index, prefill and what the other lines hold. Null when closed. */
    public ?array $lineWindow = null;

    public function mount(?int $booking = null): void
    {
        $user = auth()->user();
        $this->branch_id = (string) ($user->branch_id ?: Branch::choices()->first()?->id);

        if ($booking !== null) {
            $b = Booking::query()->find($booking);
            abort_if($b === null || $b->type !== BookingType::Rental, 404);
            if ($b->status !== BookingStatus::Draft) {
                // a confirmed rental is changed from BKG-07 (US-087); a cancelled or completed one says E-118 here
                if (in_array($b->status, [BookingStatus::Cancelled, BookingStatus::Completed], true)) {
                    $this->bookingId = $b->id;
                    $this->keepVersion($b);
                    $this->fillFrom($b);
                    $this->blocked = msg('E-118');

                    return;
                }
                $this->redirectRoute('bkg07', ['booking' => $b->id], navigate: false);

                return;
            }
            $this->bookingId = $b->id;
            $this->keepVersion($b);
            $this->fillFrom($b);

            return;
        }

        // BKG-02 passes ?date= (the pickup day) and ?customer=
        $date = AmmanTime::parseDate((string) request()->query('date'));
        if ($date) {
            $this->pickup_date = AmmanTime::date($date);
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

    /** «حفظ كمسودة» (after C-102 in the browser). */
    public function saveDraft(): void
    {
        $this->save(confirm: false);
    }

    /** «حفظ وتأكيد» (after C-103 in the browser) or «حفظ التعديلات» of a draft: a new rental is confirmed at once. */
    public function saveConfirm(): void
    {
        $this->save(confirm: true);
    }

    #[On('line-saved')]
    public function saveLine(array $row, ?int $index = null): void
    {
        if ($index !== null && isset($this->lines[$index])) {
            $old = $this->lines[$index];
            $this->lines[$index] = [...$row, 'uid' => $old['uid'], 'id' => $old['id'], 'parent' => null];
        } else {
            $this->lines[] = [...$row, 'uid' => BookingLines::uid(), 'id' => null, 'parent' => null];
        }
        $this->lineWindow = null;
    }

    #[On('line-closed')]
    public function closeLine(): void
    {
        $this->lineWindow = null;
    }

    #[On('line-removed')]
    public function dropLine(?int $index = null): void
    {
        if ($index !== null) {
            $this->removeLine($index);
        }
        $this->lineWindow = null;
    }

    /** «+ غرض من المخزون» (BKG-03 #11, same window): opens BKG-08 for an item of stock. */
    public function openLine(?int $index = null): void
    {
        $kind = LineType::InventoryItem->value;
        $this->lineWindow = [
            'kind' => $kind,
            'index' => $index,
            'prefill' => $index !== null ? $this->lines[$index] : [],
            'held' => BookingLines::heldElsewhere($this->lines, $index !== null ? $this->lines[$index]['uid'] : null),
        ];
    }

    public function removeLine(int $index): void
    {
        if (isset($this->lines[$index])) {
            unset($this->lines[$index]);
            $this->lines = array_values($this->lines);
        }
    }

    public function closeWindow(): void
    {
        $this->lineWindow = null;
    }

    public function render()
    {
        $timing = $this->timing();
        $booking = $this->bookingId ? Booking::query()->find($this->bookingId) : null;
        $title = $booking ? 'تعديل الحجز '.$booking->number : 'تأجير أغراض';
        $final = Money::parse($this->final_price) ?? 0;

        return view('livewire.bookings.rental-booking-form', [
            'branches' => Branch::choices($this->branch_id !== '' ? (int) $this->branch_id : null),
            'editing' => $this->bookingId > 0,
            'timing' => $timing,
            'title' => $title,
            'totals' => ['final' => Money::format($final), 'remaining' => Money::format(max($final - (int) $booking?->paid_fils, 0))],
            'pickupDay' => AmmanTime::parseDate($this->pickup_date)?->toDateString(),
            'backUrl' => $this->bookingId ? route('bkg07', $this->bookingId) : route('bkg01'),
            'lineRows' => $this->lines,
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
        $this->resetErrorBag();
        if ($this->blocked !== '') {
            $this->toast($this->blocked, 'e');

            return;
        }

        $v = $this->validated($confirm);
        if ($v === null) {
            $this->toast(msg('E-021'), 'e');
            $this->dispatch('dania-invalid');

            return;
        }

        try {
            $booking = $this->persist($v, $confirm);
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
            if (! collect($this->lines)->contains(fn (array $r) => $r['type'] === LineType::InventoryItem->value)) {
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

        if (mb_strlen($this->notes) > 1000) {
            $fail('notes', 'E-009', ['الحد' => 1000]);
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

    /** Writes the booking, its items and the confirmation in one transaction; null when E-905 refused the save. */
    private function persist(array $v, bool $confirm): ?Booking
    {
        $user = auth()->user();
        $pickup = $v['pickup'];
        $return = $v['return'];

        $values = [
            'branch_id' => $v['branch_id'],
            'customer_id' => $v['customer_id'],
            'event_date' => $pickup?->toDateString(),
            'starts_at' => $pickup,
            'ends_at' => $return,
            'delivery_at' => $pickup,
            'return_at' => $return,
            'delivery_method' => $this->delivery_method === 'delivery' ? 'delivery' : 'pickup',
            'delivery_address' => $this->delivery_method === 'delivery' && trim($this->address) !== '' ? $this->address : null,
            'notes' => trim($this->notes) === '' ? null : $this->notes,
            'final_price_fils' => $v['final_price_fils'],
        ];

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
                $b = Booking::query()->findOrFail($this->bookingId);
                $b->fill($values);
                if (! $this->saveVersioned($b)) {
                    return null;
                }
            }

            BookingLines::syncDraft($b, $this->lines, $user, $creating);

            if ($confirm) {
                BookingConfirmation::confirm($b->fresh(), $user);   // N-01, N-10, N-17 and the warehouse tasks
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
        $this->notes = (string) $b->notes;
        $this->lines = BookingLines::rowsOf($b);
    }
}
