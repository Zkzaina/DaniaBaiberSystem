<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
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
use App\Models\Product;
use App\Support\AmmanTime;
use App\Support\BookingCompletion;
use App\Support\BookingCopy;
use App\Support\BookingLineChanges;
use App\Support\BookingLines;
use App\Support\BookingNumbers;
use App\Support\BookingTransport;
use App\Support\ConfirmationEffects;
use App\Support\Money;
use App\Support\PaymentRecorder;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-06 «نموذج بيع منتجات» (US-047): a sale of ready and made-to-order products. A sale is saved at once as Confirmed (it
 * has no draft). Ready products leave stock on save (BR-066; a shortage refuses with E-109), made-to-order lines start as
 * «مطلوب», and the payment goes through PaymentRecorder like every customer payment. «إنهاء البيع الآن» (A-32) completes the
 * sale when it is paid in full and has no made-to-order line. No commission (BR-150); loyalty points are offered like customer credit (US-084),
 * creating only. A confirmed sale opens in edit mode (US-087, route bkg06): ChangesConfirmedBooking.
 */
class SaleBookingForm extends Component
{
    use ChangesConfirmedBooking;
    use WithBookingParts;
    use WithFormFeedback;
    use WithPhotos;
    use WithVersion;

    /** The kinds of row BKG-06 takes: products, other requests and external payments (field 13). */
    private const LINE_KINDS = [LineType::Product->value, LineType::OtherRequest->value, BookingLines::EXTERNAL_PAYMENT];

    /** The confirmed sale being changed; 0 for a new one. */
    #[Locked]
    public int $bookingId = 0;

    public string $branch_id = '';

    /** P1, optional. */
    public string $event_type_id = '';

    public string $map_url = '';

    public ?int $customer_id = null;

    /** dd/mm/yyyy, the sale's date (P2). */
    public string $sale_date = '';

    /** «pickup» («استلام من الفرع») or «delivery» («توصيل»). */
    public string $delivery_method = 'pickup';

    public string $address = '';

    /** Field P6, empty when nothing is paid now. */
    public string $paid_now = '';

    /** P7, ticked by default (the prototype). It shows only when the sale can be completed. */
    public bool $complete_now = true;

    public string $notes = '';

    public function mount(?int $booking = null): void
    {
        $this->photos['photos'] = [];
        if ($booking !== null) {
            $this->openSaved($booking);

            return;
        }
        $user = auth()->user();
        $this->branch_id = (string) ($user->branch_id ?: Branch::choices()->first()?->id);
        $this->cash_branch_id = $this->branch_id;
        $this->sale_date = AmmanTime::date(CarbonImmutable::now(AmmanTime::ZONE));

        // BKG-02 passes ?date= and ?customer=
        if ($date = AmmanTime::parseDate((string) request()->query('date'))) {
            $this->sale_date = AmmanTime::date($date);
        }
        if ($customer = request()->query('customer')) {
            if (ctype_digit((string) $customer) && Customer::whereKey((int) $customer)->exists()) {
                $this->customer_id = (int) $customer;
            }
        }

        // a copy of a sale (BKG-17, US-044-a): branch, customer, delivery, price, notes and the products; the date stays free
        if ($src = BookingCopy::formSource(BookingType::Sale)) {
            $this->branch_id = (string) $src->branch_id;
            $this->cash_branch_id = $this->branch_id;
            $this->customer_id = $src->customer_id;
            $this->event_type_id = (string) ($src->event_type_id ?? '');
            $this->map_url = (string) $src->map_url;
            $this->delivery_method = $src->delivery_method === 'delivery' ? 'delivery' : 'pickup';
            $this->address = (string) $src->delivery_address;
            $this->final_price = (int) $src->final_price_fils > 0 ? Money::forInput((int) $src->final_price_fils) : '';
            $this->finalEdited = (bool) $src->final_price_edited;
            $this->notes = (string) $src->notes;
            $this->lines = array_values(array_map(fn (array $r) => [...$r, 'id' => null], array_filter(BookingLines::rowsOf($src), fn (array $r) => in_array($r['type'], self::LINE_KINDS, true))));
        }
    }

    /** A confirmed sale in edit mode; a completed or cancelled one goes back to its page with E-118. */
    private function openSaved(int $id): void
    {
        $b = Booking::query()->find($id);
        abort_if($b === null || $b->type !== BookingType::Sale, 404);
        if (! self::isChangeable($b)) {
            session()->flash('toast', ['text' => msg('E-118'), 'kind' => 'e']);
            $this->redirectRoute('bkg07', ['booking' => $b->id], navigate: false);

            return;
        }
        $this->bookingId = $b->id;
        $this->editing = true;
        $this->keepVersion($b);
        $this->branch_id = (string) $b->branch_id;
        $this->event_type_id = (string) ($b->event_type_id ?? '');
        $this->customer_id = $b->customer_id;
        $this->sale_date = $b->event_date ? AmmanTime::date($b->event_date) : '';
        $this->delivery_method = $b->delivery_method === 'delivery' ? 'delivery' : 'pickup';
        $this->address = (string) $b->delivery_address;
        $this->map_url = (string) $b->map_url;
        $this->notes = (string) $b->notes;
        $this->lines = BookingLines::rowsOf($b);
        $this->final_price = Money::forInput((int) $b->final_price_fils);
        $this->finalEdited = (bool) $b->final_price_edited || (int) $b->final_price_fils !== $this->suggested();
        $this->fillTransport($b);
        $this->loadPhotos('photos', $b, Booking::PHOTOS);
    }

    protected function lineKinds(): array
    {
        return self::LINE_KINDS;
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** «حفظ» (after the confirmation in the browser): the sale is saved, its stock taken and its payment recorded. */
    public function save(): void
    {
        if ($this->editing) {
            return;   // a confirmed sale is saved with «حفظ التعديلات» (US-087)
        }
        $v = $this->checked();
        if ($v === null || ! $this->once('save', [...$v, 'customer' => $this->customer_id, 'lines' => $this->lines])) {
            return;
        }

        try {
            $booking = $this->persist($v);
        } catch (ValidationException $e) {
            // a rule checked again on the locked rows: a payment over the remaining, a method, a closed box (E-401)
            $map = ['amount' => 'paid_now', 'method' => 'pay_method', 'paid_date' => 'cash_branch_id', 'driver' => 'transport_key'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? 'paid_now', $messages[0]);
            }
            $this->dispatch('dania-invalid');

            return;
        } catch (Refusal $e) {
            // E-109 at the stock take, or E-107/E-126 at completion: nothing was written
            $this->toast(msg($e->refusal[0], $e->refusal[1] ?? []), 'e');

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-126', ['الرقم' => $booking->number]), 'kind' => 's']);   // the page changes
        $this->redirectRoute('bkg07', ['booking' => $booking->id], navigate: false);
    }

    private function checked(): ?array
    {
        $this->resetErrorBag();
        $v = $this->validated();
        if ($v === null) {
            $this->toast(msg('E-021'), 'e');
            $this->dispatch('dania-invalid');
        }

        return $v;
    }

    protected function changedValues(): ?array
    {
        $v = $this->checked();

        return $v === null ? null : $this->columns($v);
    }

    /** The columns of the booking (BKG-06 fields). */
    private function columns(array $v): array
    {
        $delivery = $this->delivery_method === 'delivery';

        return [
            'branch_id' => $v['branch_id'],
            'event_type_id' => $this->event_type_id !== '' ? (int) $this->event_type_id : null,
            'customer_id' => $this->customer_id,
            'event_date' => $v['event_date'],
            'delivery_method' => $delivery ? 'delivery' : 'pickup',
            'delivery_address' => $delivery && trim($this->address) !== '' ? $this->address : null,
            'map_url' => trim($this->map_url) === '' ? null : trim($this->map_url),
            'notes' => trim($this->notes) === '' ? null : $this->notes,
            'final_price_fils' => $v['final_price_fils'],
            'final_price_edited' => $this->finalEdited,
        ];
    }

    /** Sale lines have no time of their own: products are not checked by W-101 (BR-036). */
    public function timing(): array
    {
        return [];
    }

    public function branches(): Collection
    {
        return Branch::choices($this->branch_id !== '' ? (int) $this->branch_id : null);
    }

    public function render()
    {
        $paid = Money::parse($this->paid_now) ?? 0;
        $final = Money::parse($this->final_price) ?? 0;
        $method = PaymentMethod::tryFrom($this->pay_method);
        $suggested = $this->suggested();
        $booking = $this->bookingId ? Booking::query()->find($this->bookingId) : null;
        $title = $booking ? 'تعديل الحجز '.$booking->number : 'بيع منتجات';
        $day = AmmanTime::parseDate($this->sale_date)?->toDateString();
        $ready = $booking && $day && Money::parse($this->final_price) !== null && $this->branch_id !== ''
            ? $this->columns(['branch_id' => (int) $this->branch_id, 'event_date' => $day, 'final_price_fils' => $final]) : null;

        return view('livewire.bookings.sale-booking-form', [
            'title' => $title,
            'branches' => $this->branches(),
            'eventTypes' => EventType::choices($booking?->event_type_id),
            'transportTypes' => TransportType::cases(),
            'transportOptions' => BookingTransport::options(),
            'changes' => $booking ? $this->changeRows($ready) : [],
            'saleDay' => $day,
            'methods' => $this->payMethods(),
            'showsBox' => $paid > 0 && $method?->movesBox(),
            'showsComplete' => $this->canComplete($paid, $final),
            'lineRows' => array_map(fn (array $row) => ['row' => $row, 'warning' => null], $this->lines),
            'backUrl' => $booking ? route('bkg07', $booking->id) : route('bkg01'),
            'suggestedText' => Money::format($suggested),
            'finalDiff' => $this->finalDiff(),
            'differs' => trim($this->final_price) !== '' && (int) $final !== $suggested,
            'totals' => ['final' => Money::format($final), 'remaining' => Money::format(max($final - ($booking ? (int) $booking->paid_fils : $paid), 0))],
        ])->layout('components.layouts.app', ['title' => $title, 'screen' => 'BKG-06']);
    }

    /** P7 shows when the sale is paid in full and no product is made to order (A-32). */
    private function canComplete(int $paid, int $final): bool
    {
        return $paid > 0 && $paid === $final && ! $this->hasMadeToOrder();
    }

    /** Whether a row is a made-to-order product (its delivery date is required in BKG-08, field 9). */
    private function hasMadeToOrder(): bool
    {
        foreach ($this->lines as $row) {
            if (($row['type'] ?? null) !== LineType::Product->value) {
                continue;
            }
            $product = Product::query()->find($row['ref_id'] ?? 0);
            if ($product && $product->kind === ProductKind::MadeToOrder) {
                return true;
            }
        }

        return false;
    }

    /**
     * The checks in the form's order. Every field shows its own message (FSD E-001, E-003, E-004, E-005, E-009, E-102, E-105,
     * E-109). The payment rules that need the locked booking (E-102, E-103, E-401) are checked again when it is saved.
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

        $date = null;
        if (trim($this->sale_date) === '') {
            $fail('sale_date', 'E-001');
        } elseif (! ($date = AmmanTime::parseDate($this->sale_date))) {
            $fail('sale_date', 'E-005');
        }

        if ($this->delivery_method === 'delivery' && trim($this->address) === '') {
            $fail('address', 'E-001');
        } elseif (mb_strlen($this->address) > 300) {
            $fail('address', 'E-009', ['الحد' => 300]);
        }

        $products = collect($this->lines)->where('type', LineType::Product->value);
        if ($products->isEmpty()) {
            if ($this->hadLine(LineType::Product)) {
                $this->addError('lines', msg('E-105'));
                $ok = false;
            }
        } else {
            $mine = $this->editing ? BookingLineChanges::held(Booking::query()->find($this->bookingId)) : [];   // already taken by this sale
            // the same product twice in the form must still fit the stock (E-109)
            foreach ($products->groupBy('ref_id') as $refId => $rows) {
                $product = Product::query()->find($refId);
                $free = (int) $product?->quantity + ($mine[LineType::Product->value.':'.$refId] ?? 0);
                if ($product && $product->kind === ProductKind::Ready && (int) $rows->sum('qty') > $free) {
                    $this->addError('lines', msg('E-109', ['المنتج' => $product->name, 'المتوفر' => $free]));
                    $ok = false;
                }
            }
        }

        // the final price is above zero in every booking (Leen, 29-12-2026), as BKG-03 field 15 says
        $final = null;
        if (trim($this->final_price) === '') {
            $fail('final_price', 'E-001');
        } elseif (($final = Money::parse($this->final_price)) === null || $final <= 0) {
            $fail('final_price', 'E-003');
        }

        // a payment is above zero when it is typed (CMP-07, E-003); an empty field means nothing is paid now
        $paid = 0;
        if (trim($this->paid_now) !== '') {
            $paid = Money::parse($this->paid_now);
            if ($paid === null || $paid <= 0) {
                $fail('paid_now', 'E-003');
            } elseif ($final !== null && $paid > $final) {
                $fail('paid_now', 'E-102', ['المتبقي' => Money::number($final)]);
            }
        }

        if ($paid > 0 && PaymentMethod::tryFrom($this->pay_method)?->movesBox() && $this->cash_branch_id === '') {
            $fail('cash_branch_id', 'E-001');
        }

        if ($this->event_type_id !== '' && ! EventType::query()->whereKey((int) $this->event_type_id)->exists()) {
            $fail('event_type_id', 'E-001');
        }
        if (trim($this->map_url) !== '' && (mb_strlen(trim($this->map_url)) > 500 || ! preg_match('#^https://\S+$#', trim($this->map_url)))) {
            $fail('map_url', 'E-017');
        }
        if (mb_strlen(trim($this->reference_no)) > 50) {
            $fail('reference_no', 'E-009', ['الحد' => 50]);
        }
        if (! $this->editing) {
            try {
                $this->checkTransport();
            } catch (ValidationException $e) {
                $this->addError('transport_key', $e->errors()['transport_key'][0]);
                $ok = false;
            }
        }

        if (mb_strlen($this->notes) > 1000) {
            $fail('notes', 'E-009', ['الحد' => 1000]);
        }

        if (! $ok || $branch === null || $date === null || $final === null) {
            return null;
        }

        return [
            'branch_id' => (int) $branch->id,
            'event_date' => $date->toDateString(),
            'final_price_fils' => $final,
            'paid' => (int) $paid,
            'method' => PaymentMethod::tryFrom($this->pay_method) ?? PaymentMethod::Cash,
            'cash_branch_id' => (int) ($this->cash_branch_id !== '' ? $this->cash_branch_id : $branch->id),
            'complete' => $this->complete_now && $this->canComplete((int) $paid, $final),
        ];
    }

    /**
     * One transaction: the sale and its rows, the payment (E-102, E-103, E-401 through PaymentRecorder), the confirmation
     * effects (the stock take, E-109; N-01 when the customer has a number), then «إنهاء البيع الآن» (E-107, E-126). A refusal
     * anywhere rolls the whole sale back.
     */
    private function persist(array $v): Booking
    {
        $user = auth()->user();

        return DB::transaction(function () use ($v, $user) {
            $booking = new Booking([
                ...$this->columns($v),
                'number' => BookingNumbers::next(),
                'type' => BookingType::Sale,
                'status' => BookingStatus::Confirmed,
                'created_by' => $user->id,
                'responsible_user_id' => $user->id,
            ]);
            $booking->save();
            $this->savePhotos('photos', $booking, Booking::PHOTOS);
            $this->saveDriver($booking);
            BookingLines::syncDraft($booking, $this->lines, $user, true);

            if ($v['paid'] > 0) {
                PaymentRecorder::record($booking->id, [
                    'amount' => $v['paid'],
                    'method' => $v['method'],
                    'branch_id' => $v['method']->movesBox() ? $v['cash_branch_id'] : null,
                    'paid_at' => CarbonImmutable::now(AmmanTime::ZONE),
                    'received_by' => $user->id,
                    'reference_no' => $this->showsReference() && trim($this->reference_no) !== '' ? trim($this->reference_no) : null,
                    'note' => null,
                ], $user);
            }

            ConfirmationEffects::apply($booking->fresh(), $user);

            if ($v['complete']) {
                $fresh = $booking->fresh();
                BookingCompletion::complete($fresh, (int) $fresh->version, $user);
            }

            return $booking->fresh();
        });
    }
}
