<?php

namespace App\Livewire\Bookings;

use App\Enums\LineType;
use App\Models\BookingItem;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Supplier;
use App\Support\AmmanTime;
use App\Support\BookingConflicts;
use App\Support\BookingLines;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * BKG-08 · إضافة بند أو تعديله (US-034-a, US-034-b): a window over BKG-03 step 2 for a service, a kosha, a stock item
 * («غرض من المخزون») or a product. Fields 1–7 for all four; field 8 (the product type) and field 9 (the delivery date of
 * a made-to-order product) come with US-034-b. It saves nothing itself: the row goes back to the form, which saves it with
 * the booking (as BKG-09 does).
 *
 * Checks: W-101 shows when another booking holds a kosha or a stock item at the same time, and never blocks. E-109 blocks
 * a ready product above what is in stock, less what the other lines of this form already hold (A-43). A made-to-order
 * product needs a delivery date (E-001), which starts at today plus its lead days (A-72), else at the booking date.
 */
class LineEditor extends Component
{
    /** The window's titles by line type (BKG-08 «العنوان حسب النوع»). */
    public const TITLES = [
        'service' => 'إضافة خدمة', 'kosha' => 'إضافة كوشة',
        'inventory_item' => 'إضافة غرض من المخزون', 'product' => 'إضافة منتج',
        'external_item' => 'إضافة غرض من مورد',
        'other_request' => 'إضافة طلب آخر', 'external_payment' => 'إضافة مدفوع خارجي',
    ];

    /** US-034-d: the kinds with a name and an amount and no quantity (BKG-08 fields 15–17). */
    public const AMOUNT_KINDS = [LineType::OtherRequest->value, BookingLines::EXTERNAL_PAYMENT];

    /** The label of field 2 by line type (a supplier item has no catalogue: its name is typed in field 11). */
    public const ITEM_LABELS = [
        'service' => 'الخدمة', 'kosha' => 'الكوشة', 'inventory_item' => 'الغرض', 'product' => 'المنتج',
        'external_item' => 'الغرض',
        'other_request' => 'الطلب', 'external_payment' => 'المدفوع',
    ];

    #[Locked]
    public ?int $branchId = null;

    #[Locked]
    public ?int $bookingId = null;

    #[Locked]
    public ?int $index = null;

    #[Locked]
    public array $prefill = [];

    /** The event's times as the form has them when the window opens (BookingConflicts::find). */
    #[Locked]
    public array $timing = [];

    /** The booking's date (Y-m-d): the default delivery date of a made-to-order product when it has no lead days. */
    #[Locked]
    public ?string $eventDate = null;

    /** Stock the other lines of the form already hold: «النوع:رقم» => qty (BookingLines::heldElsewhere). */
    #[Locked]
    public array $held = [];

    public string $kind = 'service';

    public bool $editing = false;

    public string $itemId = '';

    public string $qty = '1';

    public string $unit = '';

    /** Field 9 as typed (dd/mm/yyyy), for a made-to-order product. */
    public string $due = '';

    public string $note = '';

    /** Kosha: group name => the chosen option ('' for none). */
    public array $choices = [];

    /** Supplier item (US-034-c, BKG-08 fields 10–14): the supplier's id, the item's name, its cost to the supplier, and
     *  the pickup and return times (dd/mm/yyyy and a typed time, CMP-09). Field 5 (unit) is the customer's price. */
    public string $supplierId = '';

    public string $extName = '';

    /** Field 17 «الجهة المستفيدة» of an external payment (US-034-d). */
    public string $payee = '';

    public string $unitCost = '';

    public string $pickup = '';

    public string $pickupTime = '';

    public string $back = '';

    public string $backTime = '';

    public function mount(
        ?int $branchId = null,
        string $kind = 'service',
        ?int $index = null,
        array $prefill = [],
        array $timing = [],
        ?string $eventDate = null,
        array $held = [],
        ?int $bookingId = null,
    ): void {
        $this->branchId = $branchId;
        $this->bookingId = $bookingId;
        $this->index = $index;
        $this->prefill = $prefill;
        $this->timing = $timing;
        $this->eventDate = $eventDate;
        $this->held = $held;
        $this->kind = array_key_exists($kind, self::TITLES) ? $kind : LineType::Service->value;

        if ($prefill) {
            $this->editing = true;
            $this->kind = (string) $prefill['type'];
            $this->itemId = (string) $prefill['ref_id'];
            $this->qty = (string) $prefill['qty'];
            $this->unit = Money::forInput((int) $prefill['unit']);
            $this->due = ($prefill['due'] ?? null) ? CarbonImmutable::parse($prefill['due'])->format('d/m/Y') : '';
            $this->note = (string) ($prefill['note'] ?? '');
            if (in_array($this->kind, self::AMOUNT_KINDS, true)) {
                $this->extName = (string) ($prefill['name'] ?? '');
                $this->payee = (string) ($prefill['payee'] ?? '');
            }
            if ($this->kind === LineType::ExternalItem->value) {
                $this->supplierId = (string) ($prefill['supplier'] ?? '');
                $this->extName = (string) ($prefill['name'] ?? '');
                $this->unitCost = Money::forInput((int) ($prefill['cost'] ?? 0));
                [$this->pickup, $this->pickupTime] = $this->splitMoment($prefill['pickup'] ?? null);
                [$this->back, $this->backTime] = $this->splitMoment($prefill['back'] ?? null);
            }
            $saved = BookingLines::optionsOf($prefill['options'] ?? null);
            $this->choices = $this->kind === LineType::Kosha->value
                ? collect(array_keys($this->groups()))->mapWithKeys(fn ($group) => [$group => $saved[$group] ?? ''])->all()
                : [];
        }
    }

    /** Add mode: the chosen item, at its price at this branch (the price can then be changed for this booking). */
    public function pick(string $id): void
    {
        if ($this->editing) {
            return;
        }
        $this->itemId = $id;
        $item = $this->item();
        $this->unit = Money::forInput((int) ($item?->priceFor((int) $this->branchId) ?? 0));
        $this->qty = '1';
        $this->due = '';
        if ($item instanceof Product && ! $item->isReady()) {
            $day = BookingLines::defaultDue($item, $this->eventDate);
            $this->due = $day ? CarbonImmutable::parse($day)->format('d/m/Y') : '';
        }
        $this->choices = array_fill_keys(array_keys($this->groups()), '');
    }

    public function save(): void
    {
        if ($this->kind === LineType::ExternalItem->value) {
            $this->saveExternal();

            return;
        }
        if (in_array($this->kind, self::AMOUNT_KINDS, true)) {
            $this->saveAmount();

            return;
        }

        $this->resetErrorBag();
        $item = $this->item();
        $name = $item?->name ?? $this->prefill['name'] ?? null;

        // a saved line may have no catalogue row behind it: it is edited by the name it kept
        if ($name === null || ($this->itemId === '' && ! $this->editing)) {
            $this->failField('item', msg('E-001'));
        }

        $qty = 1;
        if ($this->kind !== LineType::Kosha->value) {
            if (trim($this->qty) === '') {
                $this->failField('qty', msg('E-001'));
            }
            if (! ctype_digit(trim($this->qty)) || (int) $this->qty < 1) {
                $this->failField('qty', msg('E-008'));
            }
            $qty = (int) $this->qty;
        }

        if ($item instanceof Product && $item->isReady()) {
            $free = max(0, (int) $item->quantity - (int) ($this->held[$this->kind.':'.$item->id] ?? 0));
            if ($qty > $free) {
                $this->failField('qty', msg('E-109', ['المنتج' => $item->name, 'المتوفر' => $free]));
            }
        }

        $due = $item ? null : ($this->prefill['due'] ?? null);
        if ($item instanceof Product && ! $item->isReady()) {
            if (trim($this->due) === '') {
                $this->failField('due', msg('E-001'));
            }
            $date = AmmanTime::parseDate($this->due);
            if ($date === null) {
                $this->failField('due', msg('E-005'));
            }
            $due = $date->toDateString();
        }

        if (trim($this->unit) === '') {
            $this->failField('unit', msg('E-001'));
        }
        $unit = Money::parse($this->unit);
        if ($unit === null || $unit < 0) {
            $this->failField('unit', msg('E-004'));
        }

        if (mb_strlen($this->note) > 255) {
            $this->failField('note', msg('E-009', ['الحد' => 255]));
        }

        $base = (int) ($item?->priceFor((int) $this->branchId) ?? $unit);

        $this->dispatch('line-saved', row: [
            'type' => $this->kind,
            'ref_id' => $this->itemId === '' ? null : (int) $this->itemId,
            'name' => (string) $name,
            'qty' => $qty,
            'unit' => $unit,
            'edited' => $unit !== $base,
            'options' => $this->kind === LineType::Kosha->value ? BookingLines::optionsText($this->choices) : null,
            'note' => trim($this->note) === '' ? null : trim($this->note),
            'due' => $due,
        ], index: $this->index);
    }

    /**
     * US-034-d (BKG-08 fields 15–17): an other request («طلب آخر», BR-085) or an external payment («مدفوع خارجي», BR-083).
     * Both have a name and an amount and no quantity. An other request may be 0 or more (E-004) and joins the suggested
     * price; an external payment must be more than 0 (E-003) and is a cost, so it stays out of the price. The payee is for
     * external payments only. Nothing is saved here: the form saves the row with the booking.
     */
    private function saveAmount(): void
    {
        $this->resetErrorBag();
        $isPayment = $this->kind === BookingLines::EXTERNAL_PAYMENT;

        // Field 15: the name.
        $name = trim($this->extName);
        if ($name === '') {
            $this->failField('extName', msg('E-001'));
        }
        if (mb_strlen($name) > 100) {
            $this->failField('extName', msg('E-009', ['الحد' => 100]));
        }

        // Field 16: the amount.
        if (trim($this->unit) === '') {
            $this->failField('unit', msg('E-001'));
        }
        $amount = Money::parse($this->unit);
        if ($amount === null || ($isPayment ? $amount <= 0 : $amount < 0)) {
            $this->failField('unit', msg($isPayment ? 'E-003' : 'E-004'));
        }

        // Field 17: the payee (external payments only).
        $payee = $isPayment ? trim($this->payee) : '';
        if (mb_strlen($payee) > 100) {
            $this->failField('payee', msg('E-009', ['الحد' => 100]));
        }

        $this->dispatch('line-saved', row: [
            'type' => $this->kind,
            'ref_id' => null,
            'name' => $name,
            'qty' => 1,
            'unit' => $amount,
            'edited' => false,
            'options' => null,
            'note' => null,
            'due' => null,
            'payee' => $payee === '' ? null : $payee,
        ], index: $this->index);
    }

    /** BKG-03 #17 «حذف البند»: the form asks C-104 first, then removes the row. */
    public function remove(): void
    {
        $this->dispatch('line-removed', index: $this->index);
    }

    public function close(): void
    {
        $this->dispatch('line-closed');
    }

    /**
     * US-034-c · a supplier item (BKG-03 #12 «+ غرض من مورد»): checks fields 10–14 and the customer price (field 5), then
     * hands the row back. Its cost is not part of the customer's price (BR-071); the contract check is US-052's.
     * A draft sends nothing and creates no payable (A-25): the form saves the row with the booking.
     */
    private function saveExternal(): void
    {
        $this->resetErrorBag();

        // Field 10: an active supplier. A saved line keeps its own supplier even when it is disabled now (A-58).
        $supplierId = (int) $this->supplierId;
        $kept = $this->editing && $supplierId !== 0 && $supplierId === (int) ($this->prefill['supplier'] ?? 0);
        if ($supplierId === 0 || (! $kept && ! Supplier::active()->whereKey($supplierId)->exists())) {
            $this->failField('supplier', msg('E-001'));
        }
        $supplier = Supplier::withTrashed()->find($supplierId);

        // Field 11: the name of the item.
        $name = trim($this->extName);
        if ($name === '') {
            $this->failField('extName', msg('E-001'));
        }
        if (mb_strlen($name) > 100) {
            $this->failField('extName', msg('E-009', ['الحد' => 100]));
        }

        // Quantity.
        if (trim($this->qty) === '') {
            $this->failField('qty', msg('E-001'));
        }
        if (! ctype_digit(trim($this->qty)) || (int) $this->qty < 1) {
            $this->failField('qty', msg('E-008'));
        }

        // Field 12: the cost to the supplier (zero allowed).
        if (trim($this->unitCost) === '') {
            $this->failField('unitCost', msg('E-001'));
        }
        $cost = Money::parse($this->unitCost);
        if ($cost === null || $cost < 0) {
            $this->failField('unitCost', msg('E-004'));
        }

        // Field 5: the customer's unit price, typed (a supplier item has no catalogue price); zero allowed.
        if (trim($this->unit) === '') {
            $this->failField('unit', msg('E-001'));
        }
        $unit = Money::parse($this->unit);
        if ($unit === null || $unit < 0) {
            $this->failField('unit', msg('E-004'));
        }

        // Fields 13 and 14: the pickup and the return to the supplier; the return is not before the pickup (E-106).
        $pickup = $this->dateTime($this->pickup, $this->pickupTime, 'pickup', 'pickupTime');
        $back = $this->dateTime($this->back, $this->backTime, 'back', 'backTime');
        if ($pickup && $back && $back->lessThan($pickup)) {
            $this->failField('back', msg('E-106'));
        }

        if (mb_strlen($this->note) > 255) {
            $this->failField('note', msg('E-009', ['الحد' => 255]));
        }

        $this->dispatch('line-saved', row: [
            'type' => LineType::ExternalItem->value,
            'ref_id' => null,
            'name' => $name,
            'qty' => (int) $this->qty,
            'unit' => $unit,
            'edited' => false,
            'options' => null,
            'note' => trim($this->note) === '' ? null : trim($this->note),
            'due' => null,
            'supplier' => $supplierId,
            'supplier_name' => $supplier?->name,
            'cost' => $cost,
            'pickup' => $pickup?->format('Y-m-d H:i'),
            'back' => $back?->format('Y-m-d H:i'),
        ], index: $this->index);
    }

    /** «+ مورد جديد» (field 10): the short SUP-02 saved a supplier for this line, which is chosen. */
    #[On('supplier-saved')]
    public function supplierSaved(int $id, ?string $picker = null): void
    {
        if ($picker === 'line' && $this->kind === LineType::ExternalItem->value) {
            $this->supplierId = (string) $id;
            $this->resetErrorBag('supplier');
        }
    }

    /** Field 10's choices: the active suppliers by name (A-58); a saved line keeps its own, even when disabled. */
    private function supplierChoices(): Collection
    {
        $list = Supplier::active()->orderBy('name')->get(['id', 'name']);
        $kept = $this->editing ? (int) ($this->prefill['supplier'] ?? 0) : 0;
        if ($kept && ! $list->contains('id', $kept) && ($old = Supplier::withTrashed()->find($kept))) {
            $list->push($old);
        }

        return $list->sortBy('name')->values();
    }

    /** Field 11's suggestions: the names of earlier supplier items of the chosen supplier (BR-068). */
    private function nameSuggestions(): array
    {
        $supplier = (int) $this->supplierId;
        if ($supplier === 0) {
            return [];
        }

        return BookingItem::query()
            ->where('line_type', LineType::ExternalItem->value)->where('supplier_id', $supplier)
            ->distinct()->orderBy('name_snapshot')->limit(20)->pluck('name_snapshot')->all();
    }

    /** A date and a time typed on CMP-09, read as one moment in Amman time: both or neither (E-001 on the missing one). */
    private function dateTime(string $date, string $time, string $dateField, string $timeField): ?CarbonImmutable
    {
        $hasDate = trim($date) !== '';
        $hasTime = trim($time) !== '';
        if (! $hasDate && ! $hasTime) {
            return null;
        }
        if (! $hasDate) {
            $this->failField($dateField, msg('E-001'));
        }
        $day = AmmanTime::parseDate($date);
        if ($day === null) {
            $this->failField($dateField, msg('E-005'));
        }
        if (! $hasTime) {
            $this->failField($timeField, msg('E-001'));
        }
        $hm = AmmanTime::parseTime($time);
        if ($hm === null) {
            $this->failField($timeField, msg('E-006'));
        }

        return CarbonImmutable::parse($day->toDateString().' '.$hm, AmmanTime::ZONE);
    }

    /** A saved «Y-m-d H:i» as the date and the time the fields show: ['dd/mm/yyyy', 'h:mm ص'], or two empty strings. */
    private function splitMoment(?string $moment): array
    {
        if (! $moment) {
            return ['', ''];
        }
        $at = CarbonImmutable::parse($moment, AmmanTime::ZONE);

        return [AmmanTime::date($at), AmmanTime::time($at->format('H:i'))];
    }

    private function item(): ?Model
    {
        if ($this->itemId === '') {
            return null;
        }
        $class = Package::ITEM_TYPES[$this->kind][1] ?? null;

        return $class ? $class::find((int) $this->itemId) : null;
    }

    /** Kosha: its option groups in their order, group name => options. */
    private function groups(): array
    {
        if ($this->kind !== LineType::Kosha->value) {
            return [];
        }
        $id = $this->editing ? (int) $this->prefill['ref_id'] : (int) $this->itemId;
        $kosha = $id ? Kosha::find($id) : null;

        return $kosha ? $kosha->optionLists() : [];
    }

    private function failField(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    public function render()
    {
        $item = $this->item();
        $warning = $item
            ? BookingConflicts::warning(
                $this->kind,
                (int) $item->id,
                (string) $item->name,
                $this->kind === LineType::Kosha->value ? 1 : max(1, (int) $this->qty),
                $this->timing,
                $this->held,
                $this->bookingId,
            )
            : null;

        $class = Package::ITEM_TYPES[$this->kind][1] ?? null;
        $items = $this->editing || $class === null ? collect() : $class::selectable()->get();

        return view('livewire.bookings.line-editor', [
            'items' => $items,
            'item' => $item,
            'itemName' => $item?->name ?? $this->prefill['name'] ?? '—',
            'itemLabel' => self::ITEM_LABELS[$this->kind],
            'groups' => $this->groups(),
            'warning' => $warning,
            'isKosha' => $this->kind === LineType::Kosha->value,
            'isProduct' => $item instanceof Product,
            'isExternal' => $this->kind === LineType::ExternalItem->value,
            'isAmount' => in_array($this->kind, self::AMOUNT_KINDS, true),
            'isPayment' => $this->kind === BookingLines::EXTERNAL_PAYMENT,
            'supplierChoices' => $this->kind === LineType::ExternalItem->value ? $this->supplierChoices() : collect(),
            'nameSuggestions' => $this->kind === LineType::ExternalItem->value ? $this->nameSuggestions() : [],
            'madeToOrder' => $item instanceof Product && ! $item->isReady(),
            'title' => self::TITLES[$this->kind],
        ]);
    }
}
