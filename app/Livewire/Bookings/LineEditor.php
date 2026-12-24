<?php

namespace App\Livewire\Bookings;

use App\Enums\LineType;
use App\Models\Kosha;
use App\Models\Service;
use App\Support\BookingConflicts;
use App\Support\BookingLines;
use App\Support\Money;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-08 · إضافة بند أو تعديله (US-034-a): a window over BKG-03 step 2 for a service or a kosha (fields 1–7). The product
 * and supplier fields come with US-034-b and US-034-c. It saves nothing itself: the row goes back to the form, which
 * saves it with the booking (as BKG-09 does). W-101 shows when another booking holds a kosha at the same time; it never
 * blocks. A kosha's quantity is always 1; its options come from its own option groups.
 */
class LineEditor extends Component
{
    #[Locked]
    public ?int $branchId = null;

    #[Locked]
    public ?int $index = null;

    #[Locked]
    public array $prefill = [];

    /** The event's times as the form has them when the window opens (BookingConflicts::find). */
    #[Locked]
    public array $timing = [];

    public string $kind = 'service';

    public bool $editing = false;

    public string $itemId = '';

    public string $qty = '1';

    public string $unit = '';

    public string $note = '';

    /** Kosha: group name => the chosen option ('' for none). */
    public array $choices = [];

    public function mount(?int $branchId = null, string $kind = 'service', ?int $index = null, array $prefill = [], array $timing = []): void
    {
        $this->branchId = $branchId;
        $this->index = $index;
        $this->prefill = $prefill;
        $this->timing = $timing;
        $this->kind = in_array($kind, [LineType::Service->value, LineType::Kosha->value], true) ? $kind : LineType::Service->value;

        if ($prefill) {
            $this->editing = true;
            $this->kind = (string) $prefill['type'];
            $this->itemId = (string) $prefill['ref_id'];
            $this->qty = (string) $prefill['qty'];
            $this->unit = Money::forInput((int) $prefill['unit']);
            $this->note = (string) ($prefill['note'] ?? '');
            $saved = BookingLines::optionsOf($prefill['options'] ?? null);
            $this->choices = $this->kind === LineType::Kosha->value
                ? collect(array_keys($this->groups()))->mapWithKeys(fn ($group) => [$group => $saved[$group] ?? ''])->all()
                : [];
        }
    }

    /** Add mode only: a service or a kosha (the window's kind). */
    public function setKind(string $kind): void
    {
        if ($this->editing || ! in_array($kind, [LineType::Service->value, LineType::Kosha->value], true)) {
            return;
        }
        $this->kind = $kind;
        $this->itemId = '';
        $this->unit = '';
        $this->choices = [];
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
        if ($this->kind === LineType::Service->value) {
            if (trim($this->qty) === '') {
                $this->failField('qty', msg('E-001'));
            }
            if (! ctype_digit(trim($this->qty)) || (int) $this->qty < 1) {
                $this->failField('qty', msg('E-008'));
            }
            $qty = (int) $this->qty;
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

    private function item(): Service|Kosha|null
    {
        if ($this->itemId === '') {
            return null;
        }

        return $this->kind === LineType::Kosha->value
            ? Kosha::find((int) $this->itemId)
            : Service::find((int) $this->itemId);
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
        $warning = null;
        if ($item && $this->kind === LineType::Kosha->value) {
            $clash = BookingConflicts::find(LineType::Kosha->value, (int) $item->id, 1, 1, $this->timing);
            if ($clash) {
                $warning = msg('W-101', ['الغرض' => $item->name, 'الحجز' => $clash['booking']->number, 'المتاح' => $clash['available']]);
            }
        }

        $items = $this->kind === LineType::Kosha->value ? Kosha::selectable()->get() : Service::selectable()->get();

        return view('livewire.bookings.line-editor', [
            'items' => $items,
            'item' => $item,
            'groups' => $this->groups(),
            'warning' => $warning,
            'isKosha' => $this->kind === LineType::Kosha->value,
            'title' => $this->kind === LineType::Kosha->value ? 'إضافة كوشة' : 'إضافة خدمة',
        ]);
    }
}
