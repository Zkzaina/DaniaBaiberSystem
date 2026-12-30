<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Media;
use App\Models\StockLocation;
use App\Rules\Amount;
use App\Support\Audit;
use App\Support\Digits;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * INV-02 · نموذج غرض (US-026), as the prototype's shared form: «البيانات» (names, up to 10 photos), «الموقع والكمية»
 * (a branch or «المستودع», the total quantity, «يُؤجَّر»), «الأسعار» (one per active branch) and «الحالة» (notes,
 * «نشط»). A quantity change writes a «manual» movement and its own audit line «تعديل كمية» (A-69).
 */
class ItemForm extends Component
{
    use WithFormFeedback, WithPhotos, WithVersion;

    #[Locked]
    public ?int $itemId = null;

    public string $name = '';

    public string $name_en = '';

    public string $location_id = '';

    public string $quantity = '1';

    public bool $is_rentable = true;

    /** @var array<int|string, string> active branch id => the price typed */
    public array $prices = [];

    public string $notes = '';

    public bool $is_active = true;

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(?InventoryItem $item = null): void
    {
        foreach ($this->branches() as $b) {
            $this->prices[$b->id] = '';
        }

        if ($item?->exists) {
            $this->itemId = $item->id;
            $this->keepVersion($item);
            $this->name = $item->name;
            $this->name_en = (string) $item->name_en;
            $this->location_id = (string) $item->location_id;
            $this->quantity = (string) $item->quantity;
            $this->is_rentable = $item->is_rentable;
            $this->notes = (string) $item->notes;
            $this->is_active = $item->is_active;
            foreach ($item->priceMap() as $branchId => $fils) {
                if (array_key_exists($branchId, $this->prices)) {
                    $this->prices[$branchId] = Money::forInput($fils);
                }
            }
            $this->loadPhotos('photos', $item, InventoryItem::PHOTOS);
        } else {
            $this->location_id = (string) StockLocation::warehouse()->id;   // «المستودع» by default
            $this->photos['photos'] = [];
        }
    }

    public function branches()
    {
        return Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get();
    }

    public function locations(): array
    {
        return StockLocation::choices($this->item()?->location_id);
    }

    public function item(): ?InventoryItem
    {
        return $this->itemId ? InventoryItem::find($this->itemId) : null;
    }

    public function save()
    {
        $this->name = trim($this->name);
        $this->name_en = trim($this->name_en);
        $this->quantity = trim(Digits::latin($this->quantity));

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'location_id' => ['required', Rule::in(array_map('strval', array_keys($this->locations())))],
            // zero or more (gaps log): E-008 for a negative or decimal number
            'quantity' => ['required', 'regex:/^\d{1,9}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
        $messages = [
            'name.required' => msg('E-001'), 'location_id.required' => msg('E-001'), 'location_id.in' => msg('E-001'),
            'quantity.required' => msg('E-001'), 'quantity.regex' => msg('E-008'),
            'name.max' => msg('E-009', ['الحد' => 100]), 'name_en.max' => msg('E-009', ['الحد' => 100]),
            'notes.max' => msg('E-009', ['الحد' => 500]),
        ];
        foreach (array_keys($this->prices) as $id) {
            $rules["prices.$id"] = ['required', Amount::zeroOrMore()];
            $messages["prices.$id.required"] = msg('E-001');
        }

        $taken = InventoryItem::nameTaken($this->name, $this->itemId);
        try {
            $this->validateForm($rules, $messages);
        } catch (ValidationException $e) {
            if ($taken) {
                $e->validator->errors()->add('name', msg('E-014'));
            }
            throw $e;
        }
        if ($taken) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['name' => msg('E-014')]);
        }

        try {
            $item = DB::transaction(fn () => $this->itemId ? $this->update() : $this->create());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        if (! $item) {
            return null; // E-904 or E-905: the inputs stay
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-504'), 'kind' => 's']);

        return $this->redirectRoute('inv01', navigate: false);
    }

    private function values(): array
    {
        return [
            'name' => $this->name,
            'name_en' => $this->name_en === '' ? null : $this->name_en,
            'location_id' => (int) $this->location_id,
            'is_rentable' => $this->is_rentable,
            'notes' => trim($this->notes) === '' ? null : trim($this->notes),
            'is_active' => $this->is_active,
        ];
    }

    private function priceFils(): array
    {
        return array_map(fn ($v) => Money::parse((string) $v), $this->prices);
    }

    private function create(): InventoryItem
    {
        $item = InventoryItem::create([...$this->values(), 'quantity' => (int) $this->quantity]);
        $item->recordMovement((int) $this->quantity, InventoryMovement::OPENING, (int) auth()->id());
        $item->savePrices($this->priceFils());
        $this->savePhotos('photos', $item, InventoryItem::PHOTOS);

        return $item;
    }

    private function update(): ?InventoryItem
    {
        $item = InventoryItem::lockForUpdate()->find($this->itemId);
        if (! $item) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        if ((int) $item->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $photosBefore = Media::of($item, InventoryItem::PHOTOS)->pluck('id')->all();
        $photoRow = $photosBefore !== array_column($this->photos['photos'] ?? [], 'id')
            ? [Audit::row('الصور', count($photosBefore).' صور', count($this->photos['photos'] ?? []).' صور')] : [];

        $from = $item->quantity;
        $to = (int) $this->quantity;
        $item->fill([...$this->values(), 'quantity' => $to]);
        $item->withAuditRows([...$item->savePrices($this->priceFils()), ...$photoRow]);
        if (! $item->isDirty() && $item->extraAuditRows === []) {
            return $item; // nothing changed
        }
        if (! $this->saveVersioned($item)) {
            return null;
        }
        if ($from !== $to) {
            $item->recordMovement($to - $from, InventoryMovement::MANUAL, (int) auth()->id());
            Audit::log('adjust_qty', $item, [Audit::row('الكمية الكلية', (string) $from, (string) $to)]);
        }
        $this->savePhotos('photos', $item, InventoryItem::PHOTOS);

        return $item;
    }

    /** «حذف» in the form, before C-002: E-501 when the item is used (A-81). */
    public function canDelete(): bool
    {
        $item = $this->item();
        if (! $item) {
            $this->toast(msg('E-904'), 'e');

            return false;
        }
        if ($item->isUsed()) {
            $this->toast(msg('E-501'), 'e');

            return false;
        }

        return true;
    }

    /** «حذف» after C-002: to the recycle bin, then back to INV-01 with S-002. */
    public function delete()
    {
        if (! $this->canDelete()) {
            return null;
        }
        $this->item()->delete();
        session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);

        return $this->redirectRoute('inv01', navigate: false);
    }

    public function render()
    {
        $title = $this->itemId ? $this->item()?->name ?? 'غرض' : 'غرض جديد';

        return view('livewire.catalogue.item-form', ['title' => $title])
            ->layout('components.layouts.app', ['title' => $title, 'screen' => 'INV-02']);
    }
}
