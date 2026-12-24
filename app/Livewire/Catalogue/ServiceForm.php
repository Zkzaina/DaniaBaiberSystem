<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Branch;
use App\Models\Media;
use App\Models\Service;
use App\Rules\Amount;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Photos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * CAT-02 · نموذج خدمة (US-023), as the prototype's shared catalogue form: «البيانات» (names, descriptions, up to 10
 * photos), «الأسعار» (one required price per active branch, zero allowed), «الموقع الإلكتروني» (FSD 6.7) and
 * «الحالة». Opened empty, for a service (?id), or as an unsaved copy of one («نسخ», ?copy).
 */
class ServiceForm extends Component
{
    use WithFormFeedback, WithPhotos, WithVersion;

    #[Locked]
    public ?int $serviceId = null;

    /** The service a copy was made from: its photos are copied as new files when the copy is saved. */
    #[Locked]
    public ?int $copyOf = null;

    #[Locked]
    public string $copyName = '';

    public string $name = '';

    public string $name_en = '';

    public string $description_ar = '';

    public string $description_en = '';

    /** @var array<int|string, string> active branch id => the price typed */
    public array $prices = [];

    public bool $show_on_website = false;

    public string $price_display = 'from';

    public string $display_price = '';

    /** Once «السعر المعروض» is typed, the branch prices no longer fill it in (prototype). */
    public bool $displayTouched = false;

    public bool $is_active = true;

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(?Service $service = null): void
    {
        $copy = ! $service?->exists && request()->integer('copy') ? Service::find(request()->integer('copy')) : null;
        $src = $service?->exists ? $service : $copy;

        foreach ($this->branches() as $b) {
            $this->prices[$b->id] = '';
        }

        if ($src) {
            $this->name = $service?->exists ? $src->name : $src->name.' (نسخة)';
            $this->name_en = (string) $src->name_en;
            $this->description_ar = (string) $src->description_ar;
            $this->description_en = (string) $src->description_en;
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
            $this->loadPhotos('photos', $src, Service::PHOTOS);
            $this->fillDisplayPrice(true);
        } else {
            $this->photos['photos'] = [];
        }

        if ($service?->exists) {
            $this->serviceId = $service->id;
            $this->keepVersion($service);
        } elseif ($copy) {
            $this->copyOf = $copy->id;
            $this->copyName = $copy->name;
        }
    }

    /** The active branches, one price each (BR-011). */
    public function branches()
    {
        return Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get();
    }

    public function service(): ?Service
    {
        return $this->serviceId ? Service::find($this->serviceId) : null;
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
        $this->name = trim($this->name);
        $this->name_en = trim($this->name_en);
        $web = $this->show_on_website;
        $showPrice = $web && $this->price_display !== 'hide';

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'name_en' => [$web ? 'required' : 'nullable', 'string', 'max:100'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'price_display' => ['required', 'in:'.implode(',', array_keys(Service::PRICE_DISPLAYS))],
            'display_price' => [$showPrice ? 'required' : 'nullable', Amount::zeroOrMore()],
        ];
        $messages = [
            'name.required' => msg('E-001'), 'name_en.required' => msg('E-001'),
            'name.max' => msg('E-009', ['الحد' => 100]), 'name_en.max' => msg('E-009', ['الحد' => 100]),
            'description_ar.max' => msg('E-009', ['الحد' => 1000]), 'description_en.max' => msg('E-009', ['الحد' => 1000]),
            'display_price.required' => msg('E-001'),
        ];
        foreach (array_keys($this->prices) as $id) {
            $rules["prices.$id"] = ['required', Amount::zeroOrMore()];
            $messages["prices.$id.required"] = msg('E-001');
        }

        $extra = [];
        if (Service::nameTaken($this->name, $this->serviceId)) {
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
            $service = DB::transaction(fn () => $this->serviceId ? $this->update() : $this->create());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        if (! $service) {
            return null; // E-904 or E-905: the inputs stay
        }

        $this->formSaved();
        session()->flash('toast', ['text' => $this->copyOf ? msg('S-654', ['الاسم' => $service->name]) : msg('S-651'), 'kind' => 's']);

        return $this->redirectRoute('cat01', navigate: false);
    }

    private function values(): array
    {

        return [
            'name' => $this->name,
            'name_en' => $this->name_en === '' ? null : $this->name_en,
            'description_ar' => trim($this->description_ar) === '' ? null : trim($this->description_ar),
            'description_en' => trim($this->description_en) === '' ? null : trim($this->description_en),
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

    private function create(): Service
    {
        $s = Service::create($this->values());
        $s->savePrices($this->priceFils());
        $this->copySourcePhotos($s);
        $this->savePhotos('photos', $s, Service::PHOTOS);

        return $s;
    }

    private function update(): ?Service
    {
        $s = Service::lockForUpdate()->find($this->serviceId);
        if (! $s) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        if ((int) $s->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $photosBefore = Media::of($s, Service::PHOTOS)->pluck('id')->all();
        $photosAfter = array_column($this->photos['photos'] ?? [], 'id');
        $photoRow = $photosBefore !== $photosAfter
            ? [Audit::row('الصور', count($photosBefore).' صور', count($this->photos['photos'] ?? []).' صور')] : [];

        $s->fill($this->values());
        $s->withAuditRows([...$s->savePrices($this->priceFils()), ...$photoRow]);
        if (! $s->isDirty() && $s->extraAuditRows === []) {
            return $s; // nothing changed
        }
        if (! $this->saveVersioned($s)) {
            return null;
        }
        $this->savePhotos('photos', $s, Service::PHOTOS);

        return $s;
    }

    /** «نسخ»: the source's photos still in the form become new files of the copy (US-023 review). */
    private function copySourcePhotos(Service $copy): void
    {
        if (! $this->copyOf) {
            return;
        }
        $source = Service::withTrashed()->find($this->copyOf);
        foreach ($this->photos['photos'] ?? [] as $i => $item) {
            $m = $item['id'] ? Media::find($item['id']) : null;
            if ($m && $source && $m->owner_type === $source->getMorphClass() && (int) $m->owner_id === $source->id) {
                $this->photos['photos'][$i]['id'] = Photos::copy($m, $copy, Service::PHOTOS, $i, (int) auth()->id())->id;
            }
        }
    }

    /** «حذف» in the form, before C-002: E-651 when the service is used (A-81). */
    public function canDelete(): bool
    {
        $s = $this->service();
        if (! $s) {
            $this->toast(msg('E-904'), 'e');

            return false;
        }
        if ($s->isUsed()) {
            $this->toast(msg('E-651'), 'e');

            return false;
        }

        return true;
    }

    /** «حذف» after C-002: to the recycle bin, then back to CAT-01 with S-002. */
    public function delete()
    {
        if (! $this->canDelete()) {
            return null;
        }
        $this->service()->delete();
        session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);

        return $this->redirectRoute('cat01', navigate: false);
    }

    public function render()
    {
        $title = $this->serviceId ? $this->service()?->name ?? 'خدمة' : 'خدمة جديدة';

        return view('livewire.catalogue.service-form', ['title' => $title])
            ->layout('components.layouts.app', ['title' => $title, 'screen' => 'CAT-02']);
    }
}
