<?php

namespace App\Livewire\Catalogue;

use App\Enums\ProductKind;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\Media;
use App\Models\Product;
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
 * INV-04 · نموذج منتج (US-027), as the prototype's shared catalogue form: «البيانات» (names, descriptions, up to 10
 * photos), «النوع والمخزون» (جاهز: quantity, the opening cost at creation, then the average cost read-only;
 * حسب الطلب: the lead time, empty by default), «الأسعار» (one sale price per active branch), «الموقع الإلكتروني»
 * (FSD 6.7) and «الحالة» (notes, «نشط»). A quantity change writes a «manual» movement and «تعديل كمية».
 * Switching to «حسب الطلب» keeps the quantity, unused (FSD INV-04).
 */
class ProductForm extends Component
{
    use WithFormFeedback, WithPhotos, WithVersion;

    #[Locked]
    public ?int $productId = null;

    public string $name = '';

    public string $name_en = '';

    public string $description_ar = '';

    public string $description_en = '';

    public string $kind = 'ready';

    public string $location_id = '';

    public string $quantity = '0';

    /** P3: typed at creation only (A-71). */
    public string $opening_cost = '';

    public string $lead_days = '';

    /** @var array<int|string, string> active branch id => the sale price typed */
    public array $prices = [];

    public bool $show_on_website = false;

    public string $price_display = 'from';

    public string $display_price = '';

    /** Once «السعر المعروض» is typed, the branch prices no longer fill it in (prototype). */
    public bool $displayTouched = false;

    public string $notes = '';

    public bool $is_active = true;

    /** Every request, Livewire's included: never for WH (INV-04). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(?Product $product = null): void
    {
        foreach ($this->branches() as $b) {
            $this->prices[$b->id] = '';
        }

        if (! $product?->exists) {
            $this->location_id = (string) StockLocation::warehouse()->id;   // «المستودع» by default
            $this->photos['photos'] = [];

            return;
        }

        $this->productId = $product->id;
        $this->keepVersion($product);
        $this->name = $product->name;
        $this->name_en = (string) $product->name_en;
        $this->description_ar = (string) $product->description_ar;
        $this->description_en = (string) $product->description_en;
        $this->kind = $product->kind->value;
        $this->location_id = (string) $product->location_id;
        $this->quantity = (string) $product->quantity;
        $this->lead_days = $product->lead_days === null ? '' : (string) $product->lead_days;
        foreach ($product->priceMap() as $branchId => $fils) {
            if (array_key_exists($branchId, $this->prices)) {
                $this->prices[$branchId] = Money::forInput($fils);
            }
        }
        $this->show_on_website = $product->show_on_website;
        $this->price_display = $product->price_display;
        $this->display_price = $product->display_price_fils === null ? '' : Money::forInput($product->display_price_fils);
        $this->displayTouched = $product->display_price_fils !== null;
        $this->notes = (string) $product->notes;
        $this->is_active = $product->is_active;
        $this->loadPhotos('photos', $product, Product::PHOTOS);
    }

    public function branches()
    {
        return Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get();
    }

    public function locations(): array
    {
        return StockLocation::choices($this->product()?->location_id);
    }

    public function product(): ?Product
    {
        return $this->productId ? Product::find($this->productId) : null;
    }

    public function ready(): bool
    {
        return $this->kind === ProductKind::Ready->value;
    }

    /** A branch price typed: «السعر المعروض» follows the lowest price until it is typed (A-73, prototype). */
    public function updatedPrices(): void
    {
        $this->fillDisplayPrice();
    }

    public function updatedShowOnWebsite(): void
    {
        if ($this->show_on_website && trim($this->display_price) === '') {
            $this->fillDisplayPrice(true);
        }
    }

    public function updatedDisplayPrice(): void
    {
        $this->displayTouched = true;
    }

    private function fillDisplayPrice(bool $partial = false): void
    {
        if (! $this->show_on_website || $this->displayTouched || $this->price_display === 'hide') {
            return;
        }
        $typed = collect($this->prices)->map(fn ($p) => Money::parse((string) $p))->filter(fn ($f) => $f !== null);
        if ($typed->isNotEmpty() && ($partial || $typed->count() === count($this->prices))) {
            $this->display_price = Money::forInput($typed->min());
        }
    }

    public function save()
    {
        foreach (['name', 'name_en', 'quantity', 'lead_days', 'opening_cost'] as $f) {
            $this->{$f} = trim($this->{$f});
        }
        $this->quantity = Digits::latin($this->quantity);
        $this->lead_days = Digits::latin($this->lead_days);
        $web = $this->show_on_website;
        $ready = $this->ready();
        $creating = ! $this->productId;

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'name_en' => [$web ? 'required' : 'nullable', 'string', 'max:100'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'kind' => ['required', Rule::enum(ProductKind::class)],
            'location_id' => ['required', Rule::in(array_map('strval', array_keys($this->locations())))],
            // zero or more (gaps log): E-008 for a negative or decimal number
            'quantity' => $ready ? ['required', 'regex:/^\d{1,9}$/'] : [],
            'opening_cost' => $creating && $ready ? ['nullable', Amount::zeroOrMore()] : [],
            'lead_days' => $ready ? [] : ['nullable', 'regex:/^\d{1,4}$/'],
            'price_display' => ['required', 'in:'.implode(',', array_keys(Product::PRICE_DISPLAYS))],
            'display_price' => [$web && $this->price_display !== 'hide' ? 'required' : 'nullable', Amount::zeroOrMore()],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
        $messages = [
            'name.required' => msg('E-001'), 'name_en.required' => msg('E-001'), 'kind.required' => msg('E-001'), 'kind' => msg('E-001'),
            'location_id.required' => msg('E-001'), 'location_id.in' => msg('E-001'),
            'quantity.required' => msg('E-001'), 'quantity.regex' => msg('E-008'), 'lead_days.regex' => msg('E-008'),
            'display_price.required' => msg('E-001'),
            'name.max' => msg('E-009', ['الحد' => 100]), 'name_en.max' => msg('E-009', ['الحد' => 100]),
            'description_ar.max' => msg('E-009', ['الحد' => 1000]), 'description_en.max' => msg('E-009', ['الحد' => 1000]),
            'notes.max' => msg('E-009', ['الحد' => 500]),
        ];
        foreach (array_keys($this->prices) as $id) {
            $rules["prices.$id"] = ['required', Amount::zeroOrMore()];
            $messages["prices.$id.required"] = msg('E-001');
        }

        $extra = [];
        if (Product::nameTaken($this->name, $this->productId)) {
            $extra['name'] = msg('E-014');
        }
        if ($web && ($this->photos['photos'] ?? []) === []) {
            $extra['photos'] = msg('E-506');
        }

        try {
            $this->validateForm($rules, $messages);
        } catch (ValidationException $e) {
            foreach ($extra as $k => $m) {
                $e->validator->errors()->add($k, $m);
            }
            throw $e;
        }
        if ($extra) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages($extra);
        }

        try {
            $product = DB::transaction(fn () => $creating ? $this->create() : $this->update());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        if (! $product) {
            return null; // E-904 or E-905: the inputs stay
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-504'), 'kind' => 's']);

        return $this->redirectRoute('inv03', navigate: false);
    }

    private function values(?Product $was): array
    {
        $text = fn (string $v) => trim($v) === '' ? null : trim($v);

        return [
            'name' => $this->name,
            'name_en' => $text($this->name_en),
            'description_ar' => $text($this->description_ar),
            'description_en' => $text($this->description_en),
            'kind' => $this->kind,
            'location_id' => (int) $this->location_id,
            // the lead time belongs to made-to-order products; a ready one keeps what it had
            'lead_days' => $this->ready() ? $was?->lead_days : ($this->lead_days === '' ? null : (int) $this->lead_days),
            'notes' => $text($this->notes),
            'show_on_website' => $this->show_on_website,
            'price_display' => $this->price_display,
            // empty when hidden or off the website: the public pages then use the lowest branch price (A-73)
            'display_price_fils' => Money::parse($this->display_price),
            'is_active' => $this->is_active,
        ];
    }

    private function priceFils(): array
    {
        return array_map(fn ($v) => Money::parse((string) $v), $this->prices);
    }

    private function create(): Product
    {
        $ready = $this->ready();
        $opening = $ready ? Money::parse($this->opening_cost) : null;
        $qty = $ready ? (int) $this->quantity : 0;

        $product = Product::create([
            ...$this->values(null),
            'quantity' => $qty,
            'opening_cost_fils' => $opening,
            'avg_cost_fils' => $opening ?? 0,   // A-71
        ]);
        if ($ready) {
            $product->recordMovement($qty, InventoryMovement::OPENING, (int) auth()->id());
        }
        $product->savePrices($this->priceFils());
        $this->savePhotos('photos', $product, Product::PHOTOS);

        return $product;
    }

    private function update(): ?Product
    {
        $product = Product::lockForUpdate()->find($this->productId);
        if (! $product) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        if ((int) $product->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $photosBefore = Media::of($product, Product::PHOTOS)->pluck('id')->all();
        $photoRow = $photosBefore !== array_column($this->photos['photos'] ?? [], 'id')
            ? [Audit::row('الصور', count($photosBefore).' صور', count($this->photos['photos'] ?? []).' صور')] : [];

        // «حسب الطلب» keeps the quantity it had, unused (FSD INV-04)
        $from = $product->quantity;
        $to = $this->ready() ? (int) $this->quantity : $from;

        $product->fill([...$this->values($product), 'quantity' => $to]);
        $product->withAuditRows([...$product->savePrices($this->priceFils()), ...$photoRow]);
        if (! $product->isDirty() && $product->extraAuditRows === []) {
            return $product; // nothing changed
        }
        if (! $this->saveVersioned($product)) {
            return null;
        }
        if ($from !== $to) {
            $product->recordMovement($to - $from, InventoryMovement::MANUAL, (int) auth()->id());
            Audit::log('adjust_qty', $product, [Audit::row('الكمية', (string) $from, (string) $to)]);
        }
        $this->savePhotos('photos', $product, Product::PHOTOS);

        return $product;
    }

    /** «حذف» in the form, before C-002: E-501 when the product is used (A-81). */
    public function canDelete(): bool
    {
        $product = $this->product();
        if (! $product) {
            $this->toast(msg('E-904'), 'e');

            return false;
        }
        if ($product->isUsed()) {
            $this->toast(msg('E-501'), 'e');

            return false;
        }

        return true;
    }

    /** «حذف» after C-002: to the recycle bin, then back to INV-03 with S-002. */
    public function delete()
    {
        if (! $this->canDelete()) {
            return null;
        }
        $this->product()->delete();
        session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);

        return $this->redirectRoute('inv03', navigate: false);
    }

    public function render()
    {
        $title = $this->productId ? $this->product()?->name ?? 'منتج' : 'منتج جديد';

        return view('livewire.catalogue.product-form', ['title' => $title])
            ->layout('components.layouts.app', ['title' => $title, 'screen' => 'INV-04']);
    }
}
