<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Branch;
use App\Models\Media;
use App\Models\Package;
use App\Rules\Amount;
use App\Support\Audit;
use App\Support\Digits;
use App\Support\Money;
use App\Support\Photos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * CAT-06 · نموذج باقة (US-025), as the prototype's shared catalogue form: «البيانات» (names, descriptions, up to 10
 * photos), «محتوى الباقة» (type, item, quantity; «+ عنصر», «×», drag to reorder; «ملاحظة تُنسخ للحجز»), «سعر الباقة»
 * per active branch with «مجموع أسعار المحتوى» beside it, «الموقع الإلكتروني» (FSD 6.7) and «الحالة». Opened empty,
 * for a package, or as an unsaved copy of one («نسخ», ?copy), which also copies its lines.
 */
class PackageForm extends Component
{
    use WithFormFeedback, WithPhotos, WithVersion;

    #[Locked]
    public ?int $packageId = null;

    /** The package a copy was made from: its photos are copied as new files when the copy is saved. */
    #[Locked]
    public ?int $copyOf = null;

    #[Locked]
    public string $copyName = '';

    public string $name = '';

    public string $name_en = '';

    public string $description_ar = '';

    public string $description_en = '';

    /** Field 12 «ملاحظة تُنسخ للحجز» (500). */
    public string $booking_note = '';

    /**
     * Field 11 by key («l5»): type (LineType value), item id and quantity as typed. Fields are bound by key, never by
     * position, so dragging a line only changes $lineOrder.
     *
     * @var array<string, array{type: string, id: string, qty: string}>
     */
    public array $lines = [];

    /** @var list<int> the line keys in the order shown (and copied to the booking) */
    public array $lineOrder = [];

    public int $lastKey = 0;

    /** @var list<string> «type:id» of the lines the package (or its source) already held: kept even if inactive since */
    #[Locked]
    public array $keptItems = [];

    /** @var array<int|string, string> active branch id => the price typed */
    public array $prices = [];

    public bool $show_on_website = false;

    public string $price_display = 'from';

    public string $display_price = '';

    /** Once «السعر المعروض» is typed, the branch prices no longer fill it in (prototype). */
    public bool $displayTouched = false;

    public bool $is_active = true;

    /** Every request, Livewire's included: never for WH (CAT-04). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(?Package $package = null): void
    {
        $copy = ! $package?->exists && request()->integer('copy') ? Package::find(request()->integer('copy')) : null;
        $src = $package?->exists ? $package : $copy;

        foreach ($this->branches() as $b) {
            $this->prices[$b->id] = '';
        }

        if (! $src) {
            $this->photos['photos'] = [];

            return;
        }

        $this->name = $package?->exists ? $src->name : $src->name.' (نسخة)';
        $this->name_en = (string) $src->name_en;
        $this->description_ar = (string) $src->description_ar;
        $this->description_en = (string) $src->description_en;
        $this->booking_note = (string) $src->booking_note;
        foreach ($src->itemList() as [$type, $id, $qty]) {
            $this->keptItems[] = $type.':'.$id;
            $this->addLine($type, (string) $id, (string) $qty);
        }
        foreach ($src->priceMap() as $branchId => $fils) {
            if (array_key_exists($branchId, $this->prices)) {
                $this->prices[$branchId] = Money::forInput($fils);
            }
        }
        $this->show_on_website = $src->show_on_website;
        $this->price_display = $src->price_display;
        $this->display_price = $src->display_price_fils === null ? '' : Money::forInput($src->display_price_fils);
        $this->displayTouched = $src->display_price_fils !== null;
        $this->is_active = $src->is_active;
        $this->loadPhotos('photos', $src, Package::PHOTOS);

        if ($package?->exists) {
            $this->packageId = $package->id;
            $this->keepVersion($package);
        } else {
            $this->copyOf = $copy->id;
            $this->copyName = $copy->name;
        }
    }

    /** The active branches, one price each (BR-011). */
    public function branches()
    {
        return Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get();
    }

    public function package(): ?Package
    {
        return $this->packageId ? Package::find($this->packageId) : null;
    }

    /* ---------- content (CAT-06 field 11, buttons 5 to 7) ---------- */

    /** «النوع» choices: خدمة، كوشة، غرض تأجير، منتج. */
    public function types(): array
    {
        return array_map(fn ($t) => $t[0], Package::ITEM_TYPES);
    }

    /**
     * The items a line of this type may hold: active ones, by name, plus those the package already held (shown
     * «(معطّل)», CAT-06 «سطر عنصر معطّل يظهر بخط باهت»).
     *
     * @return array<int, string> id => name
     */
    public function options(string $type): array
    {
        $class = Package::ITEM_TYPES[$type][1] ?? null;
        if (! $class) {
            return [];
        }
        $kept = array_map(fn ($k) => (int) substr($k, strlen($type) + 1), array_values(array_filter($this->keptItems, fn ($k) => str_starts_with($k, $type.':'))));

        return $class::withTrashed()->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'))->orWhereIn('id', $kept ?: [0]))
            ->orderBy('name')->get(['id', 'name', 'is_active', 'deleted_at'])
            ->mapWithKeys(fn ($r) => [$r->id => $r->name.($r->is_active && ! $r->trashed() ? '' : ' (معطّل)')])->all();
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

    /** The lines to compare and save: a list of [type, id, qty] (filled lines only). */
    private function lineList(): array
    {
        $out = [];
        foreach ($this->orderedLines() as $l) {
            if ($l['id'] !== '' && Digits::quantity($l['qty']) !== null) {
                $out[] = [$l['type'], (int) $l['id'], Digits::quantity($l['qty'])];
            }
        }

        return $out;
    }

    /** #5 «+ عنصر»: an empty line (a service, quantity 1). */
    public function addLine(string $type = 'service', string $id = '', string $qty = '1'): void
    {
        $key = ++$this->lastKey;
        $this->lines['l'.$key] = ['type' => array_key_exists($type, Package::ITEM_TYPES) ? $type : 'service', 'id' => $id, 'qty' => $qty];
        $this->lineOrder[] = $key;
        $this->resetErrorBag('lines');
    }

    /** #6 «×» on a line. */
    public function removeLine(int $key): void
    {
        unset($this->lines['l'.$key]);
        $this->lineOrder = array_values(array_diff($this->lineOrder, [$key]));
        $this->resetErrorBag(['lines', 'lines.l'.$key]);
    }

    /** #7 dragging a line: the new order of the line keys (public/js/dania-sortable.js). */
    public function reorderLines(array $keys): void
    {
        $keys = array_map('intval', $keys);
        $this->lineOrder = [...array_values(array_intersect($keys, $this->lineOrder)), ...array_values(array_diff($this->lineOrder, $keys))];
    }

    /** A type changed: the item is chosen again (prototype). */
    public function updatedLines(mixed $value, string $path): void
    {
        [$line, $field] = array_pad(explode('.', $path, 2), 2, null);
        if ($field === 'type' && isset($this->lines[$line])) {
            $this->lines[$line]['id'] = '';
        }
    }

    /** «مجموع أسعار المحتوى» per active branch (US-025 review), for the lines filled so far. */
    public function contentSums(): array
    {
        return Package::contentSums($this->lineList(), $this->branches());
    }

    /** W-651 above the lines when some of them are inactive. */
    public function inactiveWarning(): ?string
    {
        $names = Package::inactiveNames($this->lineList());

        return $names ? msg('W-651', ['الأسماء' => implode('، ', $names)]) : null;
    }

    /**
     * Field 11: at least one line (E-654); each line an item of its type (E-001; active, or already in the
     * package), a quantity of 1 or more (E-008), never the same item twice (E-655, AC-2).
     *
     * @return array<string, string> error key => message
     */
    private function lineErrors(): array
    {
        if ($this->orderedLines() === []) {
            return ['lines' => msg('E-654')];
        }
        $errors = [];
        $seen = [];
        foreach ($this->orderedLines() as $k => $l) {
            $ok = $l['id'] !== '' && array_key_exists((int) $l['id'], $this->options($l['type']));
            $pair = $l['type'].':'.$l['id'];
            $msg = match (true) {
                ! $ok => msg('E-001'),
                Digits::quantity($l['qty']) === null => msg('E-008'),
                in_array($pair, $seen, true) => msg('E-655'),
                default => null,
            };
            $seen[] = $pair;
            if ($msg) {
                $errors["lines.l$k"] = $msg;
            }
        }

        return $errors;
    }

    /* ---------- website price ---------- */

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

    /* ---------- «حفظ» ---------- */

    public function save()
    {
        $this->name = trim($this->name);
        $this->name_en = trim($this->name_en);
        $web = $this->show_on_website;

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'name_en' => [$web ? 'required' : 'nullable', 'string', 'max:100'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'booking_note' => ['nullable', 'string', 'max:500'],
            'price_display' => ['required', 'in:'.implode(',', array_keys(Package::PRICE_DISPLAYS))],
            'display_price' => [$web && $this->price_display !== 'hide' ? 'required' : 'nullable', Amount::zeroOrMore()],
        ];
        $messages = [
            'name.required' => msg('E-001'), 'name_en.required' => msg('E-001'),
            'booking_note.max' => msg('E-009', ['الحد' => 500]),
            'display_price.required' => msg('E-001'),
            'name.max' => msg('E-009', ['الحد' => 100]), 'name_en.max' => msg('E-009', ['الحد' => 100]),
            'description_ar.max' => msg('E-009', ['الحد' => 1000]), 'description_en.max' => msg('E-009', ['الحد' => 1000]),
        ];
        foreach (array_keys($this->prices) as $id) {
            $rules["prices.$id"] = ['required', Amount::zeroOrMore()];
            $messages["prices.$id.required"] = msg('E-001');
        }

        $extra = $this->lineErrors();
        if (Package::nameTaken($this->name, $this->packageId)) {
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
            $package = DB::transaction(fn () => $this->packageId ? $this->update() : $this->create());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        if (! $package) {
            return null; // E-904 or E-905: the inputs stay
        }

        $this->formSaved();
        session()->flash('toast', ['text' => $this->copyOf ? msg('S-654', ['الاسم' => $package->name]) : msg('S-653'), 'kind' => 's']);

        return $this->redirectRoute('cat05', navigate: false);
    }

    private function values(): array
    {
        $text = fn (string $v) => trim($v) === '' ? null : trim($v);

        return [
            'name' => $this->name,
            'name_en' => $text($this->name_en),
            'description_ar' => $text($this->description_ar),
            'description_en' => $text($this->description_en),
            'booking_note' => $text($this->booking_note),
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

    private function create(): Package
    {
        $k = Package::create($this->values());
        $k->saveItems($this->lineList());
        $k->savePrices($this->priceFils());
        $this->copySourcePhotos($k);
        $this->savePhotos('photos', $k, Package::PHOTOS);

        return $k;
    }

    private function update(): ?Package
    {
        $k = Package::lockForUpdate()->find($this->packageId);
        if (! $k) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        if ((int) $k->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $photosBefore = Media::of($k, Package::PHOTOS)->pluck('id')->all();
        $photosAfter = array_column($this->photos['photos'] ?? [], 'id');
        $photoRow = $photosBefore !== $photosAfter
            ? [Audit::row('الصور', count($photosBefore).' صور', count($this->photos['photos'] ?? []).' صور')] : [];
        $lines = $this->lineList();
        $before = $k->itemList();
        $lineRows = $before !== $lines ? [Audit::row('محتوى الباقة', Package::itemsText($before), Package::itemsText($lines))] : [];

        $k->fill($this->values());
        $k->withAuditRows([...$lineRows, ...$k->savePrices($this->priceFils()), ...$photoRow]);
        if (! $k->isDirty() && $k->extraAuditRows === []) {
            return $k; // nothing changed
        }
        if (! $this->saveVersioned($k)) {
            return null;
        }
        if ($lineRows !== []) {
            $k->saveItems($lines);
        }
        $this->savePhotos('photos', $k, Package::PHOTOS);

        return $k;
    }

    /** «نسخ»: the source's photos still in the form become new files of the copy (US-023 review). */
    private function copySourcePhotos(Package $copy): void
    {
        if (! $this->copyOf) {
            return;
        }
        $source = Package::withTrashed()->find($this->copyOf);
        foreach ($this->photos['photos'] ?? [] as $i => $item) {
            $m = $item['id'] ? Media::find($item['id']) : null;
            if ($m && $source && $m->owner_type === $source->getMorphClass() && (int) $m->owner_id === $source->id) {
                $this->photos['photos'][$i]['id'] = Photos::copy($m, $copy, Package::PHOTOS, $i, (int) auth()->id())->id;
            }
        }
    }

    /** «حذف» in the form, before C-002: E-651 when the package is used (A-81). */
    public function canDelete(): bool
    {
        $k = $this->package();
        if (! $k) {
            $this->toast(msg('E-904'), 'e');

            return false;
        }
        if ($k->isUsed()) {
            $this->toast(msg('E-651'), 'e');

            return false;
        }

        return true;
    }

    /** «حذف» after C-002: to the recycle bin, then back to CAT-03 with S-002. */
    public function delete()
    {
        if (! $this->canDelete()) {
            return null;
        }
        $this->package()->delete();
        session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);

        return $this->redirectRoute('cat05', navigate: false);
    }

    public function render()
    {
        $title = $this->packageId ? $this->package()?->name ?? 'باقة' : 'باقة جديدة';

        return view('livewire.catalogue.package-form', ['title' => $title])
            ->layout('components.layouts.app', ['title' => $title, 'screen' => 'CAT-06']);
    }
}
