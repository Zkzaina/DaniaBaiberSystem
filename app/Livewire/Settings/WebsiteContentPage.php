<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\Media;
use App\Models\WebsiteContent as Row;
use App\Support\Audit;
use App\Support\AuditHistory;
use App\Support\Photos;
use App\Support\WebsiteCatalogue;
use App\Support\WebsiteContent;
use App\Support\WebsiteDefaults;
use App\Support\WebsiteLanding;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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
 *
 * «صفحة الهبوط» (30-12-2026) and its two lists of photos, «مشاهد الحكاية» (up to 8) and «أفكار الديكور» (up to 20), are the
 * landing front of WEB-01 (App\Support\WebsiteLanding): the switch that draws it in place of the classic front, then each
 * part with the switch that shows it and its texts (LANDING); a list holds its photos with a caption each, in the chosen
 * order. A list never saved shows the photos delivered with the page, and the first «حفظ ونشر» of its tab stores the ones
 * she kept as photos of her own.
 */
class WebsiteContentPage extends Component
{
    use WithFormFeedback;
    use WithPhotos {
        WithPhotos::addPhoto as private queuePhoto;
        WithPhotos::removePhoto as private dropPhoto;
        WithPhotos::photoItem as private uploadedItem;
    }

    public const TABS = [
        'home' => 'الرئيسية', 'about' => 'من نحن', 'gallery' => 'المعرض',
        'landing' => 'صفحة الهبوط', 'story' => 'مشاهد الحكاية', 'ideas' => 'أفكار الديكور',
        'contact' => 'التواصل', 'seo' => 'محركات البحث',
    ];

    public const LIMITS = ['title' => 80, 'sub' => 200, 'cta' => 30, 'about' => 2000, 'link' => 300, 'seo_title' => 60, 'seo_desc' => 160];

    /** The tabs drawn as a list of photos, one row each: a caption, and in «المعرض» a category. */
    public const LISTS = ['gallery', ...WebsiteLanding::LISTS];

    /**
     * «صفحة الهبوط»: its parts as the cards of the tab, in the page's order. part: the switch that shows it (landing.show),
     * null for a part that is always drawn; fields: path => [label, most characters, rows of its box (0: one line), required];
     * hint: a line that says where the rest of the part comes from.
     */
    public const LANDING = [
        ['title' => 'الواجهة', 'part' => null, 'hint' => 'العنوان الرئيسي والعنوان الفرعي من تبويب «الرئيسية».', 'fields' => [
            'eyebrow' => ['السطر فوق العنوان', 80, 0, false],
            'film_caption' => ['السطر تحت الفيديو', 80, 0, false],
        ]],
        ['title' => 'مشاهد الحكاية', 'part' => 'story', 'hint' => 'الصور من تبويب «مشاهد الحكاية».', 'fields' => [
            'story.eyebrow' => ['السطر فوق العنوان', 60, 0, false],
            'story.heading' => ['العنوان', 120, 0, true],
            'story.text' => ['النص', 200, 2, false],
        ]],
        ['title' => 'خدماتنا', 'part' => 'services', 'hint' => 'البطاقة الفارغة لا تظهر.', 'fields' => [
            'services_heading' => ['العنوان', 60, 0, true],
            'tiles.0' => ['البطاقة الأولى', 30, 0, false],
            'tiles.1' => ['البطاقة الثانية', 30, 0, false],
            'tiles.2' => ['البطاقة الثالثة', 30, 0, false],
            'tiles.3' => ['البطاقة الرابعة', 30, 0, false],
        ]],
        ['title' => 'أفكار الديكور', 'part' => 'ideas', 'hint' => 'الصور من تبويب «أفكار الديكور».', 'fields' => [
            'ideas.heading' => ['العنوان', 60, 0, true],
            'ideas.lead' => ['النص تحت العنوان', 200, 2, false],
            'ideas.note' => ['ملاحظة صغيرة', 200, 2, false],
            'ideas.strip' => ['عنوان شريط الصور', 60, 0, false],
        ]],
        ['title' => 'استوديو الحناء', 'part' => 'studio', 'hint' => 'تظهر اللعبة داخل الصفحة نفسها، بعد إضافة ملف اللعبة.', 'fields' => [
            'studio.heading' => ['العنوان', 60, 0, true],
            'studio.text' => ['النص', 200, 2, false],
        ]],
        ['title' => 'الباقات', 'part' => 'packages', 'hint' => 'الباقات الظاهرة على الموقع من الكتالوج، بصورها وأسعارها ومحتواها.', 'fields' => [
            'packages.heading' => ['العنوان', 60, 0, true],
            'packages.lead' => ['النص تحت العنوان', 200, 2, false],
            'packages.note' => ['ملاحظة صغيرة', 200, 2, false],
        ]],
        ['title' => 'طلب الحجز', 'part' => 'booking', 'hint' => 'الطلب يُجهَّز رسالة واتساب للفرع المختار، ولا يُحفظ في النظام.', 'fields' => [
            'booking_heading' => ['العنوان', 60, 0, true],
        ]],
        ['title' => 'الفروع والتواصل', 'part' => null, 'hint' => 'الفروع من «الفروع»، والحسابات من تبويب «التواصل».', 'fields' => [
            'contact_heading' => ['العنوان', 60, 0, true],
        ]],
    ];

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
            $this->photos[$field] = $this->savedPhotos($field, $row);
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
            $out['items'] = WebsiteContent::gallery()->map(fn ($g) => $this->listItem($g))->all();
        }
        if (in_array($tab, WebsiteLanding::LISTS, true)) {   // one item per photo, in the photos' order: its caption
            $out = ['items' => WebsiteContent::items($tab)->map(fn (array $item) => $this->listItem($item))->all()];
        }

        return $out;
    }

    /** One row of a list of photos as the form holds it: the caption in both languages, and in «المعرض» the category. */
    private function listItem(array $item = []): array
    {
        $caption = ['cap' => ['ar' => $item['cap']['ar'] ?? '', 'en' => $item['cap']['en'] ?? '']];

        return $this->tab === 'gallery' ? ['cat' => $item['cat'] ?? 'other'] + $caption : $caption;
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
        if ($tab === 'landing') {   // the switches are on or off, whatever the browser sent
            foreach (['enabled', 'tones', 'film', ...array_map(fn (string $part) => 'show.'.$part, WebsiteLanding::PARTS)] as $switch) {
                data_set($form, $switch, (bool) data_get($form, $switch));
            }
        }

        return $form;
    }

    /** A photo added, deleted or moved since the tab was opened. */
    private function photosChanged(): bool
    {
        $field = $this->photoField();

        return $field !== null && ($this->photos[$field] ?? []) != $this->savedPhotos($field, WebsiteContent::row($this->tab));
    }

    /**
     * The photos of a field as they are saved, in the shape of $photos: its media rows; for a list of the landing front that
     * was never saved, the photos delivered with the page, each known by its «file».
     *
     * @return list<array{id: ?int, tmp: ?string, file?: string}>
     */
    private function savedPhotos(string $field, Row $row): array
    {
        if ($starter = WebsiteContent::starter($row)) {
            return array_map(fn (array $item) => ['id' => null, 'tmp' => null, 'file' => $item['file']], $starter);
        }

        return Media::of($row, $field)->pluck('id')->map(fn ($id) => ['id' => $id, 'tmp' => null])->all();
    }

    /* ---------- photos: hero, «من نحن», and the lists (gallery, «مشاهد الحكاية», «أفكار الديكور») ---------- */

    /** After each upload (E-010, E-011, E-012, E-013 as CMP-06); a photo of a list starts with no caption, in «المعرض» as «أخرى». */
    public function addPhoto(string $field, int $max = Photos::MAX_PER_FIELD): void
    {
        if ($field !== $this->photoField()) {
            $this->photoUpload = null;

            return;
        }
        $this->resetErrorBag($field);
        $this->queuePhoto($field, $this->photoLimit($field));
        if (in_array($this->tab, self::LISTS, true)) {
            while (count($this->form['items'] ?? []) < count($this->photos[$field] ?? [])) {
                $this->form['items'][] = $this->listItem();
            }
        }
    }

    /** «×» or a list's delete, after C-003 in the page. */
    public function removePhoto(string $field, int $index): void
    {
        if ($field !== $this->photoField() || ! isset($this->photos[$field][$index])) {
            return;
        }
        $this->dropPhoto($field, $index);
        if (in_array($this->tab, self::LISTS, true)) {
            $items = $this->form['items'] ?? [];
            array_splice($items, $index, 1);
            $this->form['items'] = $items;
        }
    }

    /** A list's new order after a drag: the old positions, top to bottom. */
    public function reorderList(array $order): void
    {
        $field = (string) $this->photoField();
        $n = count($this->photos[$field] ?? []);
        $order = array_map('intval', $order);
        $sorted = $order;
        sort($sorted);
        if (! in_array($this->tab, self::LISTS, true) || $sorted !== range(0, $n - 1) || $n === 0) {
            return;
        }
        $this->photos[$field] = array_map(fn ($i) => $this->photos[$field][$i], $order);
        $this->form['items'] = array_map(fn ($i) => $this->form['items'][$i] ?? $this->listItem(), $order);
    }

    /** The same, under the name «المعرض» had before the other lists came. */
    public function reorderGallery(array $order): void
    {
        $this->reorderList($order);
    }

    /** A photo delivered with the landing page shows from its own file; any other as CMP-06 draws it. */
    protected function photoItem(array $item, Collection $media): array
    {
        return isset($item['file'])
            ? ['url' => asset(WebsiteContent::STARTER.'/'.$item['file']), 'label' => strtoupper(pathinfo($item['file'], PATHINFO_EXTENSION))]
            : $this->uploadedItem($item, $media);
    }

    /**
     * The open list with the delivered photos she kept stored as photos of her own, each in its place («حفظ ونشر»).
     *
     * @return list<array{id: ?int, tmp: ?string}>
     */
    private function adopted(Row $row, string $field): array
    {
        $photos = array_values($this->photos[$field] ?? []);
        foreach ($photos as $sort => $photo) {
            if (isset($photo['file'])) {
                $file = basename($photo['file']);
                $media = Photos::store(new UploadedFile(public_path(WebsiteContent::STARTER.'/'.$file), $file, null, null, true), $row, $field, $sort, (int) auth()->id());
                $photos[$sort] = ['id' => $media->id, 'tmp' => null];
            }
        }

        return $photos;
    }

    /**
     * The size of each photo of the open list, saved or not yet: «معاينة الموقع» needs it as the saved page does.
     *
     * @return list<array{w: ?int, h: ?int}>
     */
    private function sizes(string $field): array
    {
        $photos = $this->photos[$field] ?? [];
        $media = Media::whereIn('id', array_filter(array_column($photos, 'id')))->get()->keyBy('id');

        return array_map(fn (array $photo) => WebsiteContent::size(match (true) {
            isset($photo['file']) => public_path(WebsiteContent::STARTER.'/'.$photo['file']),
            ! empty($photo['id']) => ($m = $media->get($photo['id'])) ? Storage::disk($m->disk())->path($m->path) : null,
            default => TemporaryUploadedFile::createFromLivewire($photo['tmp'])->getRealPath(),
        }), array_values($photos));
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
            if (in_array($this->tab, self::LISTS, true)) {
                $sizes = in_array($this->tab, WebsiteLanding::LISTS, true) ? $this->sizes($field) : [];
                $section['items'] = array_map(fn ($item, $url, $i) => ['url' => $url] + ($sizes[$i] ?? []) + $item, $section['items'] ?? [], $urls, array_keys($urls));
            } else {
                $section['photos'] = array_values(array_filter($urls));
            }
        }
        $sections = [$this->tab => $section];

        return route('set12preview', ['token' => WebsiteContent::storePreview($sections), 'page' => $this->previewPage()]);
    }

    /** The page the preview opens on; a tab of the landing front opens WEB-01, which then draws that front. */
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
                    Photos::sync($row, $field, $this->adopted($row, $field), $this->removedPhotos, (int) auth()->id());
                }
                if ($this->tab === 'gallery') {   // category and caption of each photo, in the new order
                    $items = array_values($form['items'] ?? []);
                    foreach (Media::of($row, 'gallery')->pluck('id') as $i => $id) {
                        $item = $this->listItem($items[$i] ?? []);
                        GalleryImage::query()->updateOrCreate(['media_id' => $id], [
                            'category' => $item['cat'], 'caption_ar' => $item['cap']['ar'], 'caption_en' => $item['cap']['en'], 'sort' => $i,
                        ]);
                    }
                    $form = [];
                }
                if (in_array($this->tab, WebsiteLanding::LISTS, true)) {   // caption and size of each photo, in the new order
                    $captions = array_values($form['items'] ?? []);
                    $form = ['items' => Media::of($row, $field)->get()->values()->map(fn (Media $m, int $i) => WebsiteContent::item(
                        WebsiteContent::size(Storage::disk($m->disk())->path($m->path)) + ($captions[$i] ?? [])
                    ))->all()];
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
            $this->photos[$field] = $this->savedPhotos($field, $saved);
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
                break;
            case 'landing':   // a text is required in Arabic only: the English one falls back to it (A-94)
                foreach (self::LANDING as $group) {
                    foreach ($group['fields'] as $path => [, $max, , $required]) {
                        $text("form.$path.ar", $max, $required);
                        $text("form.$path.en", $max);
                    }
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
        if (in_array($this->tab, self::LISTS, true)) {   // the caption of each photo of a list
            foreach (['ar', 'en'] as $lang) {
                $rules["form.items.*.cap.$lang"] = ['nullable', 'string', 'max:'.WebsiteContent::CAPTION_MAX];
                $messages["form.items.*.cap.$lang.max"] = msg('E-009', ['الحد' => WebsiteContent::CAPTION_MAX]);
            }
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
