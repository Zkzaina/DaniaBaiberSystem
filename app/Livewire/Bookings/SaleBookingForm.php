<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Support\AmmanTime;
use App\Support\BookingCompletion;
use App\Support\BookingCopy;
use App\Support\BookingLines;
use App\Support\BookingNumbers;
use App\Support\ConfirmationEffects;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use App\Support\PaymentRecorder;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * BKG-06 «نموذج بيع منتجات» (US-047): a sale of ready and made-to-order products. A sale is saved at once as Confirmed (it
 * has no draft). Ready products leave stock on save (BR-066; a shortage refuses with E-109), made-to-order lines start as
 * «مطلوب», and the payment goes through PaymentRecorder like every customer payment. «إنهاء البيع الآن» (A-32) completes the
 * sale when it is paid in full and has no made-to-order line. No commission (BR-150); loyalty points are offered like customer credit (US-084),
 * creating only: changing a confirmed sale is US-087.
 */
class SaleBookingForm extends Component
{
    use WithFormFeedback;

    /** The kinds of row BKG-06 takes: products, other requests and external payments (field 13). */
    private const LINE_KINDS = [LineType::Product->value, LineType::OtherRequest->value, BookingLines::EXTERNAL_PAYMENT];

    public string $branch_id = '';

    public ?int $customer_id = null;

    /** dd/mm/yyyy, the sale's date (P2). */
    public string $sale_date = '';

    /** «pickup» («استلام من الفرع») or «delivery» («توصيل»). */
    public string $delivery_method = 'pickup';

    public string $address = '';

    public string $final_price = '';

    /** The final price follows the suggested price until it is typed by hand (BR-034). */
    public bool $finalEdited = false;

    /** Field P6, empty when nothing is paid now. */
    public string $paid_now = '';

    public string $pay_method = 'cash';

    public string $cash_branch_id = '';

    /** P7, ticked by default (the prototype). It shows only when the sale can be completed. */
    public bool $complete_now = true;

    public string $notes = '';

    /** The sold products (product rows, as BKG-08 hands them back). */
    public array $lines = [];

    /** The open BKG-08 window: kind, index, prefill and what the other lines hold. Null when closed. */
    public ?array $lineWindow = null;

    public function mount(): void
    {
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
            $this->delivery_method = $src->delivery_method === 'delivery' ? 'delivery' : 'pickup';
            $this->address = (string) $src->delivery_address;
            $this->final_price = (int) $src->final_price_fils > 0 ? Money::forInput((int) $src->final_price_fils) : '';
            $this->finalEdited = (bool) $src->final_price_edited;
            $this->notes = (string) $src->notes;
            $this->lines = array_values(array_map(fn (array $r) => [...$r, 'id' => null], array_filter(BookingLines::rowsOf($src), fn (array $r) => $r['type'] === LineType::Product->value)));
        }
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** «حفظ» (after the confirmation in the browser): the sale is saved, its stock taken and its payment recorded. */
    public function save(): void
    {
        $this->resetErrorBag();
        $v = $this->validated();
        if ($v === null) {
            $this->toast(msg('E-021'), 'e');
            $this->dispatch('dania-invalid');

            return;
        }

        try {
            $booking = $this->persist($v);
        } catch (ValidationException $e) {
            // a rule checked again on the locked rows: a payment over the remaining, a method, a closed box (E-401)
            $map = ['amount' => 'paid_now', 'method' => 'pay_method', 'paid_date' => 'cash_branch_id'];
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
        $this->syncFinal();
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

    /**
     * «+ منتج» (BKG-03 #13), «+ طلب آخر» (#14), «+ مدفوع خارجي» (#15), and «تعديل» on a row (its index): BKG-08 over the form.
     */
    public function openLine(string $kind, ?int $index = null): void
    {
        if ($index !== null) {
            $kind = (string) ($this->lines[$index]['type'] ?? '');
        }
        if (! in_array($kind, self::LINE_KINDS, true)) {
            return;
        }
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
        $this->syncFinal();
    }

    public function closeWindow(): void
    {
        $this->lineWindow = null;
    }

    /** Field 14 «السعر المقترح»: every line at its price; an external payment is a cost, not a price (BR-083, BR-085). */
    public function suggested(): int
    {
        return BookingLines::suggested($this->lines);
    }

    /** BKG-06 #18 «اعتماد السعر المقترح»: the final price is the suggested one again, and follows it. */
    public function acceptSuggested(): void
    {
        $this->finalEdited = false;
        $this->syncFinal();
    }

    /** Typed by hand: from now on the final price no longer follows the suggested price. */
    public function updatedFinalPrice(): void
    {
        $this->finalEdited = true;
    }

    /** Keeps the final price on the suggested price until it is typed by hand. */
    private function syncFinal(): void
    {
        if (! $this->finalEdited) {
            $suggested = $this->suggested();
            $this->final_price = $suggested > 0 ? Money::forInput($suggested) : '';
        }
    }

    /** Under field 15: «أقل من المقترح بـ {س} د.أ» or «أعلى من المقترح بـ {س} د.أ»; null when equal or empty. */
    public function finalDiff(): ?string
    {
        if (trim($this->final_price) === '') {
            return null;
        }
        $diff = (int) (Money::parse($this->final_price) ?? 0) - $this->suggested();

        return $diff === 0 ? null : msg($diff < 0 ? 'PRICE-LOW' : 'PRICE-HIGH', ['س' => Money::number(abs($diff))]);
    }

    /** The rows as the screen lists them: name, kind and amount. */
    private function rowsView(): array
    {
        $kinds = [
            LineType::Product->value => 'منتج',
            LineType::OtherRequest->value => 'طلب آخر',
            BookingLines::EXTERNAL_PAYMENT => 'مدفوع خارجي',
        ];
        $rows = [];
        foreach ($this->lines as $i => $r) {
            $rows[] = [
                'index' => $i,
                'name' => $r['name'],
                'kindValue' => $r['type'],
                'kind' => $kinds[$r['type']] ?? $r['type'],
                'qty' => (int) $r['qty'],
                'amount' => Money::format(BookingLines::total($r)),
            ];
        }

        return $rows;
    }

    public function render()
    {
        $paid = Money::parse($this->paid_now) ?? 0;
        $final = Money::parse($this->final_price) ?? 0;
        $method = PaymentMethod::tryFrom($this->pay_method);
        $suggested = $this->suggested();

        return view('livewire.bookings.sale-booking-form', [
            'branches' => Branch::choices($this->branch_id !== '' ? (int) $this->branch_id : null),
            'methods' => $this->payMethods(),
            'showsBox' => $paid > 0 && $method?->movesBox(),
            'showsComplete' => $this->canComplete($paid, $final),
            'lineRows' => $this->rowsView(),
            'backUrl' => route('bkg01'),
            'suggestedText' => Money::format($suggested),
            'finalDiff' => $this->finalDiff(),
            'differs' => trim($this->final_price) !== '' && (int) $final !== $suggested,
            'totals' => ['final' => Money::format($final), 'remaining' => Money::format(max($final - $paid, 0))],
        ])->layout('components.layouts.app', ['title' => 'بيع منتجات', 'screen' => 'BKG-06']);
    }

    /** Field 23: cash, CliQ, bank, and «رصيد العميل» when the customer has credit. «نقاط الولاء» when the customer's balance reaches the minimum (US-084). */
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
            $this->addError('lines', msg('E-105'));
            $ok = false;
        } else {
            // the same product twice in the form must still fit the stock (E-109)
            foreach ($products->groupBy('ref_id') as $refId => $rows) {
                $product = Product::query()->find($refId);
                if ($product && $product->kind === ProductKind::Ready && (int) $rows->sum('qty') > (int) $product->quantity) {
                    $this->addError('lines', msg('E-109', ['المنتج' => $product->name, 'المتوفر' => (int) $product->quantity]));
                    $ok = false;
                }
            }
        }

        // a price accepts zero (CMP-07, E-004)
        $final = null;
        if (trim($this->final_price) === '') {
            $fail('final_price', 'E-001');
        } elseif (($final = Money::parse($this->final_price)) === null || $final < 0) {
            $fail('final_price', 'E-004');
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
                'branch_id' => $v['branch_id'],
                'customer_id' => $this->customer_id,
                'event_date' => $v['event_date'],
                'delivery_method' => $this->delivery_method === 'delivery' ? 'delivery' : 'pickup',
                'delivery_address' => $this->delivery_method === 'delivery' && trim($this->address) !== '' ? $this->address : null,
                'notes' => trim($this->notes) === '' ? null : $this->notes,
                'final_price_fils' => $v['final_price_fils'],
                'number' => BookingNumbers::next(),
                'type' => BookingType::Sale,
                'status' => BookingStatus::Confirmed,
                'created_by' => $user->id,
                'responsible_user_id' => $user->id,
            ]);
            $booking->save();
            BookingLines::syncDraft($booking, $this->lines, $user, true);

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

            ConfirmationEffects::apply($booking->fresh(), $user);

            if ($v['complete']) {
                $fresh = $booking->fresh();
                BookingCompletion::complete($fresh, (int) $fresh->version, $user);
            }

            return $booking->fresh();
        });
    }
}
