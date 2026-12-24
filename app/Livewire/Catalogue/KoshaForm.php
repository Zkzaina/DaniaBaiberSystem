<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Branch;
use App\Models\Kosha;
use App\Models\Media;
use App\Models\StockLocation;
use App\Rules\Amount;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Photos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * CAT-04 · نموذج كوشة وخياراتها (US-024), as the prototype's shared catalogue form: «البيانات» (names, descriptions,
 * up to 10 photos), «الموقع» (active branches then «المستودع», default «المستودع»), «مجموعات الخيارات» (a new kosha
 * opens with «الثيمة» «الألوان» «الورد», each with one empty option; «+ مجموعة», «×» after C-651, «+ خيار», «×»,
 * drag to reorder), «الأسعار», «الموقع الإلكتروني» (FSD 6.7) and «الحالة». Opened empty, for a kosha, or as an
 * unsaved copy of one («نسخ», ?copy), which also copies its groups and options.
 */
class KoshaForm extends Component
{
    use WithFormFeedback, WithPhotos, WithVersion;

    #[Locked]
    public ?int $koshaId = null;

    /** The kosha a copy was made from: its photos are copied as new files when the copy is saved. */
    #[Locked]
    public ?int $copyOf = null;

    #[Locked]
    public string $copyName = '';

    public string $name = '';

    public string $name_en = '';

    public string $description_ar = '';

    public string $description_en = '';

    public string $location_id = '';

    /**
     * The groups by key («g5»): name, options by key («v7» => text) and the options' order. Fields are bound by key,
     * never by position, so dragging a row only changes an order list and each text stays with its own field.
     *
     * @var array<string, array{name: string, values: array<string, string>, order: list<int>}>
     */
    public array $groups = [];

    /** @var list<int> the group keys in the order shown (and saved, and offered by BKG-03) */
    public array $groupOrder = [];

    /** The last key given to a group or an option. */
    public int $lastKey = 0;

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

    public function mount(?Kosha $kosha = null): void
    {
        $copy = ! $kosha?->exists && request()->integer('copy') ? Kosha::find(request()->integer('copy')) : null;
        $src = $kosha?->exists ? $kosha : $copy;

        foreach ($this->branches() as $b) {
            $this->prices[$b->id] = '';
        }

        if (! $src) {
            $this->location_id = (string) StockLocation::warehouse()->id;   // «المستودع» by default
            foreach (Kosha::SUGGESTED_GROUPS as $name) {
                $this->addGroup($name);
            }
            $this->photos['photos'] = [];

            return;
        }

        $this->name = $kosha?->exists ? $src->name : $src->name.' (نسخة)';
        $this->name_en = (string) $src->name_en;
        $this->description_ar = (string) $src->description_ar;
        $this->description_en = (string) $src->description_en;
        $this->location_id = (string) $src->location_id;
        foreach ($src->groupList() as [$name, $values]) {
            $g = $this->addGroup($name, false);
            foreach ($values as $v) {
                $this->addValue($g, $v);
            }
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
        $this->loadPhotos('photos', $src, Kosha::PHOTOS);

        if ($kosha?->exists) {
            $this->koshaId = $kosha->id;
            $this->keepVersion($kosha);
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

    /** Field 11: the active branches then «المستودع», plus the location the kosha already has (A-70). */
    public function locations(): array
    {
        return StockLocation::choices($this->kosha()?->location_id);
    }

    public function kosha(): ?Kosha
    {
        return $this->koshaId ? Kosha::find($this->koshaId) : null;
    }

    /* ---------- option groups (CAT-04 buttons 5 to 9) ---------- */

    /** The groups in the order shown: key => group. */
    public function orderedGroups(): array
    {
        $out = [];
        foreach ($this->groupOrder as $k) {
            if (isset($this->groups['g'.$k])) {
                $out[$k] = $this->groups['g'.$k];
            }
        }

        return $out;
    }

    /** #5 «+ مجموعة»: an empty group with one empty option. Returns its key. */
    public function addGroup(string $name = '', bool $withOption = true): int
    {
        $key = ++$this->lastKey;
        $this->groups['g'.$key] = ['name' => $name, 'values' => [], 'order' => []];
        $this->groupOrder[] = $key;
        if ($withOption) {
            $this->addValue($key);
        }
        $this->resetValidation();

        return $key;
    }

    /** #6 «×» on a group, after C-651: removed from the form; old bookings keep their choices as text. */
    public function removeGroup(int $key): void
    {
        unset($this->groups['g'.$key]);
        $this->groupOrder = array_values(array_diff($this->groupOrder, [$key]));
        $this->resetValidation();
    }

    /** #7 «+ خيار». */
    public function addValue(int $groupKey, string $text = ''): void
    {
        if (! isset($this->groups['g'.$groupKey])) {
            return;
        }
        $key = ++$this->lastKey;
        $this->groups['g'.$groupKey]['values']['v'.$key] = $text;
        $this->groups['g'.$groupKey]['order'][] = $key;
    }

    /** #8 «×» on an option. */
    public function removeValue(int $groupKey, int $valueKey): void
    {
        if (isset($this->groups['g'.$groupKey])) {
            unset($this->groups['g'.$groupKey]['values']['v'.$valueKey]);
            $this->groups['g'.$groupKey]['order'] = array_values(array_diff($this->groups['g'.$groupKey]['order'], [$valueKey]));
        }
    }

    /** #9 dragging a group: the new order of the group keys (public/js/dania-sortable.js). */
    public function reorderGroups(array $keys): void
    {
        $this->groupOrder = $this->reordered($this->groupOrder, $keys);
        $this->resetValidation();
    }

    /** #9 dragging an option inside its group. */
    public function reorderValues(int $groupKey, array $keys): void
    {
        if (isset($this->groups['g'.$groupKey])) {
            $this->groups['g'.$groupKey]['order'] = $this->reordered($this->groups['g'.$groupKey]['order'], $keys);
        }
    }

    /** The keys in the order given; keys the list did not name keep their place at the end. */
    private function reordered(array $order, array $keys): array
    {
        $keys = array_map('intval', $keys);

        return [...array_values(array_intersect($keys, $order)), ...array_values(array_diff($order, $keys))];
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

    /**
     * Fields 12 and 13 (BR-012): every group needs a name (E-001), 50 characters at most (E-009), not used by
     * an earlier group of this kosha (E-652); and at least one option (E-653), each 50 characters at most (E-009),
     * none repeated in the group (E-652). Empty option fields are left out.
     *
     * @return array<string, string> error key => message
     */
    private function groupErrors(): array
    {
        $errors = [];
        $seen = [];
        foreach ($this->orderedGroups() as $k => $g) {
            $name = trim($g['name']);
            if ($name === '') {
                $errors["groups.g$k.name"] = msg('E-001');
            } elseif (mb_strlen($name) > 50) {
                $errors["groups.g$k.name"] = msg('E-009', ['الحد' => 50]);
            } elseif (in_array($name, $seen, true)) {
                $errors["groups.g$k.name"] = msg('E-652');
            }
            $seen[] = $name;

            $values = $this->texts($g);
            if ($values === []) {
                $errors["groups.g$k.values"] = msg('E-653');
            } elseif (collect($values)->contains(fn ($v) => mb_strlen($v) > 50)) {
                $errors["groups.g$k.values"] = msg('E-009', ['الحد' => 50]);
            } elseif (count(array_unique($values)) !== count($values)) {
                $errors["groups.g$k.values"] = msg('E-652');
            }
        }

        return $errors;
    }

    /** The options typed in a group, in order, trimmed, empty ones left out. */
    private function texts(array $group): array
    {
        $texts = array_map(fn ($k) => trim((string) ($group['values']['v'.$k] ?? '')), $group['order']);

        return array_values(array_filter($texts, fn ($v) => $v !== ''));
    }

    /** The groups to save: a list of [name, [options]] in the form's order. */
    private function groupList(): array
    {
        return array_values(array_map(fn ($g) => [trim($g['name']), $this->texts($g)], $this->orderedGroups()));
    }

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
            'location_id' => ['required', Rule::in(array_map('strval', array_keys($this->locations())))],
            'price_display' => ['required', 'in:'.implode(',', array_keys(Kosha::PRICE_DISPLAYS))],
            'display_price' => [$web && $this->price_display !== 'hide' ? 'required' : 'nullable', Amount::zeroOrMore()],
        ];
        $messages = [
            'name.required' => msg('E-001'), 'name_en.required' => msg('E-001'),
            'location_id.required' => msg('E-001'), 'location_id.in' => msg('E-001'),
            'display_price.required' => msg('E-001'),
            'name.max' => msg('E-009', ['الحد' => 100]), 'name_en.max' => msg('E-009', ['الحد' => 100]),
            'description_ar.max' => msg('E-009', ['الحد' => 1000]), 'description_en.max' => msg('E-009', ['الحد' => 1000]),
        ];
        foreach (array_keys($this->prices) as $id) {
            $rules["prices.$id"] = ['required', Amount::zeroOrMore()];
            $messages["prices.$id.required"] = msg('E-001');
        }

        $extra = $this->groupErrors();
        if (Kosha::nameTaken($this->name, $this->koshaId)) {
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
            $kosha = DB::transaction(fn () => $this->koshaId ? $this->update() : $this->create());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        if (! $kosha) {
            return null; // E-904 or E-905: the inputs stay
        }

        $this->formSaved();
        session()->flash('toast', ['text' => $this->copyOf ? msg('S-654', ['الاسم' => $kosha->name]) : msg('S-652'), 'kind' => 's']);

        return $this->redirectRoute('cat03', navigate: false);
    }

    private function values(): array
    {
        $text = fn (string $v) => trim($v) === '' ? null : trim($v);

        return [
            'name' => $this->name,
            'name_en' => $text($this->name_en),
            'description_ar' => $text($this->description_ar),
            'description_en' => $text($this->description_en),
            'location_id' => (int) $this->location_id,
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

    private function create(): Kosha
    {
        $k = Kosha::create($this->values());
        $k->saveGroups($this->groupList());
        $k->savePrices($this->priceFils());
        $this->copySourcePhotos($k);
        $this->savePhotos('photos', $k, Kosha::PHOTOS);

        return $k;
    }

    private function update(): ?Kosha
    {
        $k = Kosha::lockForUpdate()->find($this->koshaId);
        if (! $k) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        if ((int) $k->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $photosBefore = Media::of($k, Kosha::PHOTOS)->pluck('id')->all();
        $photosAfter = array_column($this->photos['photos'] ?? [], 'id');
        $photoRow = $photosBefore !== $photosAfter
            ? [Audit::row('الصور', count($photosBefore).' صور', count($this->photos['photos'] ?? []).' صور')] : [];
        $groups = $this->groupList();
        $groupRows = Kosha::groupRows($k->groupList(), $groups);

        $k->fill($this->values());
        $k->withAuditRows([...$groupRows, ...$k->savePrices($this->priceFils()), ...$photoRow]);
        if (! $k->isDirty() && $k->extraAuditRows === []) {
            return $k; // nothing changed
        }
        if (! $this->saveVersioned($k)) {
            return null;
        }
        if ($groupRows !== []) {
            $k->saveGroups($groups);
        }
        $this->savePhotos('photos', $k, Kosha::PHOTOS);

        return $k;
    }

    /** «نسخ»: the source's photos still in the form become new files of the copy (US-023 review). */
    private function copySourcePhotos(Kosha $copy): void
    {
        if (! $this->copyOf) {
            return;
        }
        $source = Kosha::withTrashed()->find($this->copyOf);
        foreach ($this->photos['photos'] ?? [] as $i => $item) {
            $m = $item['id'] ? Media::find($item['id']) : null;
            if ($m && $source && $m->owner_type === $source->getMorphClass() && (int) $m->owner_id === $source->id) {
                $this->photos['photos'][$i]['id'] = Photos::copy($m, $copy, Kosha::PHOTOS, $i, (int) auth()->id())->id;
            }
        }
    }

    /** «حذف» in the form, before C-002: E-651 when the kosha is used (A-81). */
    public function canDelete(): bool
    {
        $k = $this->kosha();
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
        $this->kosha()->delete();
        session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);

        return $this->redirectRoute('cat03', navigate: false);
    }

    public function render()
    {
        $title = $this->koshaId ? $this->kosha()?->name ?? 'كوشة' : 'كوشة جديدة';

        return view('livewire.catalogue.kosha-form', ['title' => $title])
            ->layout('components.layouts.app', ['title' => $title, 'screen' => 'CAT-04']);
    }
}
