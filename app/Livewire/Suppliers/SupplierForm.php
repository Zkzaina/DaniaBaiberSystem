<?php

namespace App\Livewire\Suppliers;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Supplier;
use App\Rules\PhoneNumber;
use App\Support\Phone;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * SUP-02 · نموذج مورد (US-031): a window in two modes (FSD SUP-02).
 * - full (from SUP-01 and SUP-03 «تعديل», US-032): every field;
 * - short (from BKG-08 «+ مورد جديد», US-034-c, and SUP-05, US-033): name and phone only; it returns with the
 *   supplier chosen through the «supplier-saved» event {id, picker}.
 * Open it with the browser event «open-supplier-form» {id?, short?, picker?}. SA, AD and EM only; WH never.
 * The name is used once outside the trash (E-014); a supplier without a phone is saved with W-601 (BR-127);
 * WhatsApp defaults to the phone and follows it until it is edited.
 */
class SupplierForm extends Component
{
    use WithFormFeedback, WithVersion;

    #[Locked]
    public bool $open = false;

    #[Locked]
    public bool $short = false;

    /** The supplier being edited; null for «مورد جديد». */
    #[Locked]
    public ?int $supplierId = null;

    /** The screen that opened the short mode: it receives the new supplier. */
    #[Locked]
    public ?string $picker = null;

    public string $name = '';

    public string $supplies = '';

    public string $phone = '';

    public string $whatsapp = '';

    public string $notes = '';

    public bool $isActive = true;

    /** Every request, Livewire's included: never for WH (SUP-01). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    #[On('open-supplier-form')]
    public function openForm(?int $id = null, bool $short = false, ?string $picker = null): void
    {
        $this->resetErrorBag();
        $this->reset('name', 'supplies', 'phone', 'whatsapp', 'notes', 'isActive');
        $this->supplierId = null;
        // the short mode is for a new supplier only (prototype)
        $this->short = $short && ! $id;
        $this->picker = $picker;

        if ($id) {
            $supplier = Supplier::find($id);
            if (! $supplier) {
                $this->toast(msg('E-904'), 'e');

                return;
            }
            $this->supplierId = $supplier->id;
            $this->keepVersion($supplier);
            $this->name = $supplier->name;
            $this->supplies = (string) $supplier->supplies;
            $this->phone = Phone::format($supplier->phone);
            $this->whatsapp = Phone::format($supplier->whatsapp);
            $this->notes = (string) $supplier->notes;
            $this->isActive = $supplier->is_active;
        }

        $this->open = true;
    }

    #[On('close-supplier-form')]
    public function closeForm(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    /** #1 «حفظ». */
    public function save(): void
    {
        if (! $this->open) {
            return;
        }

        $this->name = trim($this->name);
        $this->validateForm([
            'name' => ['required', 'string', 'max:100'],
            'supplies' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', new PhoneNumber],
            'whatsapp' => $this->short ? [] : ['nullable', new PhoneNumber],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => msg('E-001'),
            'name.max' => msg('E-009', ['الحد' => 100]),
            'supplies.max' => msg('E-009', ['الحد' => 100]),
            'notes.max' => msg('E-009', ['الحد' => 1000]),
        ]);

        if (Supplier::nameTaken($this->name, $this->supplierId)) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['name' => msg('E-014')]);
        }

        try {
            $supplier = $this->supplierId ? $this->update() : Supplier::create($this->values(null));
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if (! $supplier) {
            return; // E-904 or E-905: the inputs stay in the window
        }

        $this->formSaved();
        $this->open = false;
        $this->toast(msg('S-601'));
        $this->dispatch('supplier-saved', id: $supplier->id, picker: $this->picker);
    }

    private function update(): ?Supplier
    {
        $supplier = Supplier::find($this->supplierId);
        if (! $supplier) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }

        $supplier->fill($this->values($supplier));
        if (! $supplier->isDirty()) {
            return $supplier;
        }

        return $this->saveVersioned($supplier) ? $supplier : null;
    }

    /** The saved values. WhatsApp defaults to the phone and follows it until it is edited (SUP-02 field 4). */
    private function values(?Supplier $was): array
    {
        $phone = Phone::parse($this->phone);
        $values = ['name' => $this->name, 'phone' => $phone];
        if ($this->short) {
            return $values + ['whatsapp' => $phone, 'is_active' => true];
        }

        $whatsapp = Phone::parse($this->whatsapp);
        $followed = $was && $was->whatsapp === $was->phone && $whatsapp === $was->whatsapp;
        $text = fn (string $v) => trim($v) !== '' ? trim($v) : null;

        return $values + [
            'whatsapp' => (! $whatsapp || $followed) ? $phone : $whatsapp,
            'supplies' => $text($this->supplies),
            'notes' => $text($this->notes),
            'is_active' => $this->isActive,
        ];
    }

    public function render()
    {
        return view('livewire.suppliers.supplier-form');
    }
}
