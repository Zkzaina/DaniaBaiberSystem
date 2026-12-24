<?php

namespace App\Livewire\Bookings;

use App\Enums\LineType;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Support\AmmanTime;
use App\Support\BookingConflicts;
use App\Support\BookingLines;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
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
    ];

    /** The label of field 2 by line type. */
    public const ITEM_LABELS = [
        'service' => 'الخدمة', 'kosha' => 'الكوشة', 'inventory_item' => 'الغرض', 'product' => 'المنتج',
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
        $this->resetErrorBag();
        $item = $this->item();
        $name = $item?->name ?? $this->prefill['name'] ?? null;

        if ($this->itemId === '' || $name === null) {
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

        $due = null;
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
            'ref_id' => (int) $this->itemId,
            'name' => (string) $name,
            'qty' => $qty,
            'unit' => $unit,
            'edited' => $unit !== $base,
            'options' => $this->kind === LineType::Kosha->value ? BookingLines::optionsText($this->choices) : null,
            'note' => trim($this->note) === '' ? null : trim($this->note),
            'due' => $due,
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

        $class = Package::ITEM_TYPES[$this->kind][1];
        $items = $this->editing ? collect() : $class::selectable()->get();

        return view('livewire.bookings.line-editor', [
            'items' => $items,
            'item' => $item,
            'itemName' => $item?->name ?? $this->prefill['name'] ?? '—',
            'itemLabel' => self::ITEM_LABELS[$this->kind],
            'groups' => $this->groups(),
            'warning' => $warning,
            'isKosha' => $this->kind === LineType::Kosha->value,
            'isProduct' => $item instanceof Product,
            'madeToOrder' => $item instanceof Product && ! $item->isReady(),
            'title' => self::TITLES[$this->kind],
        ]);
    }
}
