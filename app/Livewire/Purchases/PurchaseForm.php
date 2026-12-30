<?php

namespace App\Livewire\Purchases;

use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Rules\Amount;
use App\Rules\DateField;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Digits;
use App\Support\Money;
use App\Support\PurchaseNumbers;
use App\Support\PurchaseOrders;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * SUP-05 · نموذج أمر شراء (US-033): SA, AD and EM; WH never. «البيانات» (supplier with «+ مورد جديد», order date,
 * expected date), «الأصناف» (product, quantity, unit price defaulting to the last purchase price, line total; «+ صنف»,
 * «×»), «الإجمالي العام» (the supplier's payable) and «ملاحظات» (shown to WH in WH-05). Saving a new order gives it
 * its number, its payable and N-25; editing an awaiting one updates them (E-603, E-605) with N-18. A received or
 * cancelled order opens read-only. From SUP-04, INV-03 (?product=) and SUP-03 (?supplier=).
 */
class PurchaseForm extends Component
{
    use WithFormFeedback, WithVersion;

    #[Locked]
    public ?int $purchaseId = null;

    public string $supplier_id = '';

    public string $order_date = '';

    public string $expected_date = '';

    /**
     * The lines by key («l5»): product, quantity and unit price as typed. Fields are bound by key, never by
     * position, so removing a line never moves another line's values.
     *
     * @var array<string, array{product_id: string, qty: string, unit: string}>
     */
    public array $lines = [];

    /** @var list<int> the line keys in the order shown */
    public array $lineOrder = [];

    public int $lastKey = 0;

    public string $notes = '';

    /** Every request, Livewire's included: never for WH (SUP-05). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(?Purchase $purchase = null): void
    {
        if ($purchase?->exists) {
            $this->purchaseId = $purchase->id;
            $this->keepVersion($purchase);
            $this->supplier_id = (string) $purchase->supplier_id;
            $this->order_date = AmmanTime::date($purchase->order_date);
            $this->expected_date = AmmanTime::date($purchase->expected_date);
            $this->notes = (string) $purchase->notes;
            foreach ($purchase->lines as $l) {
                $this->addLine((string) $l->product_id, (string) $l->qty, Money::forInput((int) $l->unit_cost_fils));
            }

            return;
        }

        $today = AmmanTime::date(CarbonImmutable::today(AmmanTime::ZONE));
        $this->order_date = $today;
        $this->expected_date = $today;
        $supplier = Supplier::active()->find(request()->integer('supplier'));
        $this->supplier_id = $supplier ? (string) $supplier->id : '';
        $product = Product::query()->where('is_active', true)->find(request()->integer('product'));
        $product ? $this->addLine((string) $product->id, '1', $this->defaultUnit($product)) : $this->addLine();
    }

    public function purchase(): ?Purchase
    {
        return $this->purchaseId ? Purchase::with(['supplier', 'lines.product', 'payable'])->find($this->purchaseId) : null;
    }

    /** A received or cancelled order opens read-only (SUP-04 #4). */
    public function readOnly(): bool
    {
        $p = $this->purchase();

        return $p !== null && ! $p->isAwaiting();
    }

    /** Field 1: active suppliers (C-603), plus the order's own. */
    public function suppliers(): array
    {
        return Supplier::query()->where(fn ($q) => $q->where('is_active', true)->when($this->purchase()?->supplier_id, fn ($q, $id) => $q->orWhere('id', $id)))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Field 4: active products, plus the ones already on the order (shown «(معطّل)»). */
    public function products(): array
    {
        $kept = array_filter(array_column($this->lines, 'product_id'));

        return Product::query()->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $kept ?: [0]))
            ->orderBy('name')->get(['id', 'name', 'is_active'])
            ->mapWithKeys(fn (Product $p) => [$p->id => $p->name.($p->is_active ? '' : ' (معطّل)')])->all();
    }

    /* ---------- lines (buttons 1 and 2) ---------- */

    /** #1 «+ صنف»: an empty line, quantity 1. */
    public function addLine(string $productId = '', string $qty = '1', string $unit = ''): void
    {
        $key = ++$this->lastKey;
        $this->lines['l'.$key] = ['product_id' => $productId, 'qty' => $qty, 'unit' => $unit];
        $this->lineOrder[] = $key;
        $this->resetErrorBag('lines');
    }

    /** #2 «×» on a line. */
    public function removeLine(int $key): void
    {
        unset($this->lines['l'.$key]);
        $this->lineOrder = array_values(array_diff($this->lineOrder, [$key]));
    }

    /** The lines in the order shown: key => line. */
    public function orderedLines(): array
    {
        $out = [];
        foreach ($this->lineOrder as $k) {
            if (isset($this->lines['l'.$k])) {
                $out[$k] = $this->lines['l'.$k];
            }
        }

        return $out;
    }

    /** A product chosen: the unit price starts at its last purchase price when the field is empty. */
    public function updatedLines(mixed $value, string $path): void
    {
        [$line, $field] = array_pad(explode('.', $path, 2), 2, null);
        if ($field !== 'product_id' || ! isset($this->lines[$line]) || trim($this->lines[$line]['unit']) !== '') {
            return;
        }
        $product = Product::find((int) $value);
        if ($product) {
            $this->lines[$line]['unit'] = $this->defaultUnit($product);
        }
    }

    private function defaultUnit(Product $p): string
    {
        return Money::forInput((int) ($p->last_purchase_cost_fils ?? $p->avg_cost_fils ?? 0));
    }

    /** A line's total in fils, or null while its quantity or price is not valid. */
    public function lineTotal(array $line): ?int
    {
        $unit = Money::parse(trim($line['unit']));

        $qty = Digits::quantity($line['qty']);

        return $qty !== null && $unit !== null ? $qty * $unit : null;
    }

    /** Field 5 «الإجمالي العام»: the sum of the valid lines, integer fils. */
    public function total(): int
    {
        return array_sum(array_map(fn ($l) => $this->lineTotal($l) ?? 0, $this->lines));
    }

    /* ---------- «+ مورد جديد» (button 3) ---------- */

    /** The short SUP-02 saved a supplier for this form: it is chosen (S-601 is its own toast). */
    #[On('supplier-saved')]
    public function supplierSaved(int $id, ?string $picker = null): void
    {
        if ($picker === 'po' && ! $this->purchaseId) {
            $this->supplier_id = (string) $id;
            $this->resetErrorBag('supplier_id');
        }
    }

    /* ---------- «حفظ» (button 4) ---------- */

    public function save()
    {
        if ($this->readOnly()) {
            $this->toast(msg('E-605'), 'e');

            return null;
        }
        $this->notes = trim($this->notes);

        $rules = [
            'supplier_id' => ['required', Rule::in(array_map('strval', array_keys($this->suppliers())))],
            'order_date' => ['required', new DateField],
            'expected_date' => ['required', new DateField],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
        $messages = [
            'supplier_id.required' => msg('E-001'), 'supplier_id.in' => msg('E-001'),
            'order_date.required' => msg('E-001'), 'expected_date.required' => msg('E-001'),
            'notes.max' => msg('E-009', ['الحد' => 500]),
        ];
        $products = array_map('strval', array_keys($this->products()));
        foreach (array_keys($this->lines) as $k) {
            $rules["lines.$k.product_id"] = ['required', Rule::in($products)];
            $rules["lines.$k.qty"] = ['required', fn ($a, $v, $fail) => Digits::quantity((string) $v) === null ? $fail(msg('E-008')) : null];
            $rules["lines.$k.unit"] = ['required', Amount::zeroOrMore()];
            $messages["lines.$k.product_id.required"] = msg('E-001');
            $messages["lines.$k.product_id.in"] = msg('E-001');
            $messages["lines.$k.qty.required"] = msg('E-001');
            $messages["lines.$k.unit.required"] = msg('E-001');
        }

        $extra = [];
        if ($this->lines === []) {
            $extra['lines'] = msg('E-604');
        }
        $from = AmmanTime::parseDate($this->order_date);
        $to = AmmanTime::parseDate($this->expected_date);
        if ($from && $to && $to->lt($from)) {
            $extra['expected_date'] = msg('E-016');
        }

        try {
            $this->validateForm($rules, $messages);
        } catch (ValidationException $e) {
            foreach ($extra as $k => $m) {
                if (! $e->validator->errors()->has($k)) {
                    $e->validator->errors()->add($k, $m);
                }
            }
            throw $e;
        }
        if ($extra) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages($extra);
        }

        try {
            $purchase = DB::transaction(fn () => $this->purchaseId ? $this->update($from, $to) : $this->create($from, $to));
        } catch (ValidationException $e) {
            $this->dispatch('dania-invalid');
            throw $e;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        if (! $purchase) {
            return null; // E-904, E-905 or E-605: the inputs stay
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-602'), 'kind' => 's']);

        return $this->redirectRoute('sup04', navigate: false);
    }

    /** @return list<array{product_id: int, qty: int, unit_cost_fils: int, total_fils: int}> */
    private function lineValues(): array
    {
        return array_values(array_map(fn ($l) => [
            'product_id' => (int) $l['product_id'], 'qty' => (int) Digits::quantity($l['qty']),
            'unit_cost_fils' => Money::parse(trim($l['unit'])), 'total_fils' => $this->lineTotal($l),
        ], $this->orderedLines()));
    }

    private function saveLines(Purchase $p, array $lines): void
    {
        $p->lines()->delete();
        foreach ($lines as $i => $l) {
            $p->lines()->create([...$l, 'sort' => $i + 1]);
        }
    }

    private function create(CarbonImmutable $from, CarbonImmutable $to): Purchase
    {
        $lines = $this->lineValues();
        $p = Purchase::create([
            'number' => PurchaseNumbers::next(), 'supplier_id' => (int) $this->supplier_id,
            'order_date' => $from, 'expected_date' => $to, 'notes' => $this->notes === '' ? null : $this->notes,
            'status' => PurchaseStatus::Awaiting, 'total_fils' => array_sum(array_column($lines, 'total_fils')),
            'created_by' => auth()->id(),
        ]);
        $this->saveLines($p, $lines);
        PurchaseOrders::createPayable($p);
        DB::afterCommit(fn () => PurchaseOrders::notifyNew($p->fresh()));

        return $p;
    }

    private function update(CarbonImmutable $from, CarbonImmutable $to): ?Purchase
    {
        $p = Purchase::query()->lockForUpdate()->find($this->purchaseId);
        if (! $p) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        if (! $p->isAwaiting()) {
            $this->toast(msg('E-605'), 'e', true);

            return null;
        }
        if ((int) $p->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $lines = $this->lineValues();
        $total = array_sum(array_column($lines, 'total_fils'));
        $paid = (int) ($p->payable()->value('paid_fils') ?? 0);
        if ($total < $paid) {
            throw ValidationException::withMessages(['lines' => msg('E-603', ['المدفوع' => Money::number($paid)])]);
        }

        $old = $p->lines()->get(['product_id', 'qty', 'unit_cost_fils'])->map(fn ($l) => [
            'product_id' => (int) $l->product_id, 'qty' => (int) $l->qty, 'unit_cost_fils' => (int) $l->unit_cost_fils,
        ])->all();
        $new = array_map(fn ($l) => ['product_id' => $l['product_id'], 'qty' => $l['qty'], 'unit_cost_fils' => $l['unit_cost_fils']], $lines);

        // what the warehouse sees changed (prototype): the date, the products and quantities, the supplier
        $what = array_values(array_filter([
            $p->expected_date->toDateString() !== $to->toDateString() ? 'الموعد' : null,
            array_map(fn ($l) => [$l['product_id'], $l['qty']], $old) !== array_map(fn ($l) => [$l['product_id'], $l['qty']], $new) ? 'الأصناف' : null,
            (int) $p->supplier_id !== (int) $this->supplier_id ? 'المورد' : null,
        ]));

        $p->fill([
            'supplier_id' => (int) $this->supplier_id, 'order_date' => $from, 'expected_date' => $to,
            'notes' => $this->notes === '' ? null : $this->notes, 'total_fils' => $total,
        ]);
        if ($old !== $new) {
            $p->withAuditRows([Audit::row('الأصناف', Purchase::linesText($old), Purchase::linesText($new))]);
        }
        if (! $p->isDirty() && $p->extraAuditRows === []) {
            return $p; // nothing changed
        }
        if (! $this->saveVersioned($p)) {
            return null;
        }
        if ($old !== $new) {
            $this->saveLines($p, $lines);
        }
        PurchaseOrders::updatePayable($p);
        DB::afterCommit(fn () => PurchaseOrders::notifyChanged($p, $what));

        return $p;
    }

    public function render()
    {
        $p = $this->purchase();
        $title = $p ? 'أمر الشراء '.$p->number : 'أمر شراء جديد';

        return view('livewire.purchases.purchase-form', ['title' => $title, 'po' => $p])
            ->layout('components.layouts.app', ['title' => $title, 'screen' => 'SUP-05']);
    }
}
