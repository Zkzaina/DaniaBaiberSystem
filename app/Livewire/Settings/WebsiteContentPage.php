<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\Media;
use App\Support\Audit;
use App\Support\AuditHistory;
use App\Support\Photos;
use App\Support\WebsiteCatalogue;
use App\Support\WebsiteContent;
use App\Support\WebsiteDefaults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * SET-12 · محتوى الموقع (US-018), for SA and AD only,
 * also on Livewire's own requests. One tab is edited at a time; switching with unsaved changes asks C-001 in the
 * page. «عربي» / «English» only switch which language's fields show. «حفظ ونشر» saves the tab and publishes at once
 * (S-811), with E-905 when someone saved the tab after it was opened. «معاينة الموقع» keeps the unsaved tab under a
 * short token and opens the preview in a new tab (manual QA).
 *
 * Photos (CMP-06, on the public «website» disk): the hero (up to 5, at least one), the «من نحن» photo (one, optional)
 * and the «المعرض» gallery (up to 60, each with a category and a caption, drag to reorder). Like the texts, they are
 * stored only on «حفظ ونشر».
 */
class WebsiteContentPage extends Component
{
    use WithFormFeedback;
    use WithPhotos {
        WithPhotos::addPhoto as private queuePhoto;
        WithPhotos::removePhoto as private dropPhoto;
    }

    public const TABS = ['home' => 'الرئيسية', 'about' => 'من نحن', 'gallery' => 'المعرض', 'contact' => 'التواصل', 'seo' => 'محركات البحث'];

    public const LIMITS = ['title' => 80, 'sub' => 200, 'cta' => 30, 'about' => 2000, 'link' => 300, 'seo_title' => 60, 'seo_desc' => 160];

    #[Url]
    public string $tab = 'home';

    /** The open tab's fields, as edited. */
    public array $form = [];

    #[Locked]
    public int $version = 0;

    public function boot(): void
    {
        abort_unless(Gate::allows(AuditHistory::GATE), 403);
    }

    public function mount(): void
    {
        $this->show($this->tab);
    }

    /** #1 a tab (C-001 is asked in the page first when there are changes): the tab opens as saved. */
    public function show(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'home';
        $this->resetErrorBag();
        $row = WebsiteContent::row($this->tab);
        $this->form = $this->normalise($this->tab, $row->content);
        $this->version = $row->version;
        $this->photos = [];
        $this->removedPhotos = [];
        if ($field = $this->photoField()) {
            $this->loadPhotos($field, $row, $field);
        }
    }

    /** The open tab's photo field (also its media collection), or null for a tab without photos. */
    public function photoField(): ?string
    {
        return WebsiteContent::PHOTOS[$this->tab][0] ?? null;
    }

    protected function photoLimit(string $field): int
    {
        return collect(WebsiteContent::PHOTOS)->firstWhere(0, $field)[1] ?? Photos::MAX_PER_FIELD;
    }

    /** The saved content with every field present (so the form always has its keys). */
    private function normalise(string $tab, array $content): array
    {
        $defaults = WebsiteDefaults::sections()[$tab];
        $out = array_replace_recursive($defaults, $content);
        if ($tab === 'home') {
            $out['featured'] = array_values((array) ($content['featured'] ?? []));
        }
        if ($tab === 'contact') {
            $out['wa_branch_id'] = WebsiteContent::whatsappBranch([$tab => $content])?->id;
        }
        if ($tab === 'gallery') {   // one item per saved photo, in the photos' order (gallery_images)
            $out['items'] = WebsiteContent::gallery()->map(fn ($g) => $this->galleryItem($g))->all();
        }

        return $out;
    }

    private function galleryItem(array $item = []): array
    {
        return ['cat' => $item['cat'] ?? 'other', 'cap' => ['ar' => $item['cap']['ar'] ?? '', 'en' => $item['cap']['en'] ?? '']];
    }

    public function dirty(): bool
    {
        return $this->photosChanged() || $this->clean($this->tab, $this->form) != $this->clean($this->tab, $this->normalise($this->tab, WebsiteContent::row($this->tab)->content));
    }

    /** Trims the texts and links before comparing and saving. */
    private function clean(string $tab, array $form): array
    {
        array_walk_recursive($form, function (&$v) {
            if (is_string($v)) {
                $v = trim($v);
            }
        });
        if ($tab === 'contact') {
            $form['wa_branch_id'] = $form['wa_branch_id'] === null || $form['wa_branch_id'] === '' ? null : (int) $form['wa_branch_id'];
        }

        return $form;
    }

    /** A photo added, deleted or moved since the tab was opened. */
    private function photosChanged(): bool
    {
        $field = $this->photoField();

        return $field !== null && array_column($this->photos[$field] ?? [], 'id')
            !== Media::of(WebsiteContent::row($this->tab), $field)->pluck('id')->all();
    }

    /* ---------- photos: hero, «من نحن», gallery ---------- */

    /** After each upload (E-010, E-011, E-012, E-013 as CMP-06); a gallery photo starts as «أخرى» with no caption. */
    public function addPhoto(string $field, int $max = Photos::MAX_PER_FIELD): void
    {
        if ($field !== $this->photoField()) {
            $this->photoUpload = null;

            return;
        }
        $this->resetErrorBag($field);
        $this->queuePhoto($field, $this->photoLimit($field));
        if ($field === 'gallery') {
            while (count($this->form['items'] ?? []) < count($this->photos['gallery'] ?? [])) {
                $this->form['items'][] = $this->galleryItem();
            }
        }
    }

    /** «×» or the gallery's delete, after C-003 in the page. */
    public function removePhoto(string $field, int $index): void
    {
        if ($field !== $this->photoField() || ! isset($this->photos[$field][$index])) {
            return;
        }
        $this->dropPhoto($field, $index);
        if ($field === 'gallery') {
            $items = $this->form['items'] ?? [];
            array_splice($items, $index, 1);
            $this->form['items'] = $items;
        }
    }

    /** The gallery's new order after a drag: the old positions, top to bottom. */
    public function reorderGallery(array $order): void
    {
        $n = count($this->photos['gallery'] ?? []);
        $order = array_map('intval', $order);
        $sorted = $order;
        sort($sorted);
        if ($this->tab !== 'gallery' || $sorted !== range(0, $n - 1) || $n === 0) {
            return;
        }
        $this->photos['gallery'] = array_map(fn ($i) => $this->photos['gallery'][$i], $order);
        $this->form['items'] = array_map(fn ($i) => $this->form['items'][$i] ?? $this->galleryItem(), $order);
    }

    /* ---------- #4 «+ عنصر مميز» and «×» ---------- */

    public function addFeatured(string $key): void
    {
        $this->resetErrorBag('form.featured');
        $featured = (array) ($this->form['featured'] ?? []);
        if (count($featured) >= WebsiteContent::FEATURED_MAX) {
            $this->addError('form.featured', msg('E-815'));

            return;
        }
        if (! in_array($key, $featured, true) && WebsiteCatalogue::visible()->has($key)) {
            $featured[] = $key;
            $this->form['featured'] = $featured;
        }
    }

    public function removeFeatured(int $index): void
    {
        $featured = (array) ($this->form['featured'] ?? []);
        unset($featured[$index]);
        $this->form['featured'] = array_values($featured);
        $this->resetErrorBag('form.featured');
    }

    /* ---------- #5 «معاينة الموقع» ---------- */

    /** Keeps the unsaved tab under a token; the page opens the returned address in a new tab. */
    public function preview(): string
    {
        $section = $this->clean($this->tab, $this->form);
        if ($field = $this->photoField()) {
            $urls = array_column($this->photoItems($field), 'url');
            if ($this->tab === 'gallery') {
                $section['items'] = array_map(fn ($item, $url) => ['url' => $url] + $item, $section['items'] ?? [], $urls);
            } else {
                $section['photos'] = array_values(array_filter($urls));
            }
        }
        $sections = [$this->tab => $section];

        return route('set12preview', ['token' => WebsiteContent::storePreview($sections), 'page' => $this->previewPage()]);
    }

    public function previewPage(): string
    {
        return ['contact' => 'WEB-08', 'gallery' => 'WEB-07'][$this->tab] ?? 'WEB-01';
    }

    /* ---------- #6 «حفظ ونشر» ---------- */

    public function save(): void
    {
        if (! $this->dirty()) {
            return;
        }

        // every error at once: the fields, the hero photo (at least one, E-001) and more than 8 featured items (E-815)
        [$rules, $messages] = $this->rules();
        $errors = Validator::make(['form' => $this->form], $rules, $messages)->errors()->toArray();
        if ($this->tab === 'home' && ($this->photos['hero'] ?? []) === []) {
            $errors['hero'] = [msg('E-001')];
        }
        if ($this->tab === 'home' && count((array) ($this->form['featured'] ?? [])) > WebsiteContent::FEATURED_MAX) {
            $errors['form.featured'] = [msg('E-815')];
        }
        if ($errors) {
            $this->dispatch('dania-invalid');

            throw ValidationException::withMessages($errors);
        }

        $form = $this->clean($this->tab, $this->form);
        if ($this->tab === 'home') {
            $form['featured'] = WebsiteCatalogue::only($form['featured'])->keys()->all();
        }

        try {
            $saved = DB::transaction(function () use ($form) {
                $row = WebsiteContent::row($this->tab);
                $row = $row->newQuery()->lockForUpdate()->find($row->id);
                if ($row->version !== $this->version) {
                    return false;
                }
                if ($field = $this->photoField()) {
                    Photos::sync($row, $field, $this->photos[$field] ?? [], $this->removedPhotos, (int) auth()->id());
                }
                if ($this->tab === 'gallery') {   // category and caption of each photo, in the new order
                    $items = array_values($form['items'] ?? []);
                    foreach (Media::of($row, 'gallery')->pluck('id') as $i => $id) {
                        $item = $this->galleryItem($items[$i] ?? []);
                        GalleryImage::query()->updateOrCreate(['media_id' => $id], [
                            'category' => $item['cat'], 'caption_ar' => $item['cap']['ar'], 'caption_en' => $item['cap']['en'], 'sort' => $i,
                        ]);
                    }
                    $form = [];
                }
                $row->forceFill(['content' => $form, 'version' => $row->version + 1, 'updated_by' => auth()->id()])->save();
                Audit::log(Audit::UPDATE, $row, [Audit::row(self::TABS[$this->tab], 'المحتوى السابق', 'منشور')]);

                return $row;
            });
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if (! $saved) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }

        $this->version = $saved->version;
        $this->form = $this->normalise($this->tab, $saved->content);
        $this->removedPhotos = [];
        if ($field = $this->photoField()) {
            $this->loadPhotos($field, $saved, $field);
        }
        $this->formSaved();
        $this->toast(msg('S-811'));
    }

    /** @return array{0: array, 1: array} rules and messages of the open tab */
    private function rules(): array
    {
        $L = self::LIMITS;
        $rules = [];
        $messages = [];
        $text = function (string $key, int $max, bool $required = false) use (&$rules, &$messages) {
            $rules[$key] = [$required ? 'required' : 'nullable', 'string', 'max:'.$max];
            $messages[$key.'.required'] = msg('E-001');
            $messages[$key.'.max'] = msg('E-009', ['الحد' => $max]);
        };

        switch ($this->tab) {
            case 'home':
                $text('form.title.ar', $L['title'], true);
                $text('form.title.en', $L['title']);
                foreach (['ar', 'en'] as $lang) {
                    $text("form.sub.$lang", $L['sub']);
                    $text("form.cta.$lang", $L['cta']);
                }
                break;
            case 'about':
                $text('form.text.ar', $L['about']);
                $text('form.text.en', $L['about']);
                break;
            case 'gallery':
                $rules['form.items.*.cat'] = ['required', 'in:'.implode(',', array_keys(WebsiteContent::GALLERY_CATEGORIES))];
                $messages['form.items.*.cat.required'] = $messages['form.items.*.cat.in'] = msg('E-001');
                foreach (['ar', 'en'] as $lang) {
                    $rules["form.items.*.cap.$lang"] = ['nullable', 'string', 'max:'.WebsiteContent::CAPTION_MAX];
                    $messages["form.items.*.cap.$lang.max"] = msg('E-009', ['الحد' => WebsiteContent::CAPTION_MAX]);
                }
                break;
            case 'contact':
                foreach (['instagram', 'facebook', 'tiktok'] as $k) {
                    $rules["form.$k"] = ['nullable', 'string', 'max:'.$L['link'], 'regex:/^https:\/\/\S+$/'];
                    $messages["form.$k.max"] = msg('E-009', ['الحد' => $L['link']]);
                    $messages["form.$k.regex"] = msg('E-017');
                }
                $active = Branch::query()->where('is_active', true)->pluck('id')->all();
                $rules['form.wa_branch_id'] = ['required', 'in:'.implode(',', $active ?: [0])];
                $messages['form.wa_branch_id.required'] = $messages['form.wa_branch_id.in'] = msg('E-001');
                break;
            case 'seo':
                foreach (array_keys(WebsiteDefaults::SEO_PAGES) as $page) {
                    foreach (['ar', 'en'] as $lang) {
                        $text("form.$page.title.$lang", $L['seo_title']);
                        $text("form.$page.desc.$lang", $L['seo_desc']);
                    }
                }
                break;
        }

        return [$rules, $messages];
    }

    public function render()
    {
        $featured = $this->tab === 'home' ? WebsiteCatalogue::only((array) ($this->form['featured'] ?? [])) : collect();

        return view('livewire.settings.website', [
            'featured' => $featured,
            'choices' => $this->tab === 'home' ? WebsiteCatalogue::visible()->except($featured->keys()->all()) : collect(),
            'branches' => $this->tab === 'contact' ? Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get() : collect(),
            'isDirty' => $this->dirty(),
        ])->layout('components.layouts.app', ['title' => 'محتوى الموقع', 'screen' => 'SET-12']);
    }
}
