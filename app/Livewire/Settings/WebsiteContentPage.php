<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Branch;
use App\Support\Audit;
use App\Support\AuditHistory;
use App\Support\WebsiteCatalogue;
use App\Support\WebsiteContent;
use App\Support\WebsiteDefaults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * SET-12 · محتوى الموقع (US-018, first PR: texts, featured items, contact, search engines; the photos and the «المعرض» tab come with the second PR), for SA and AD only,
 * also on Livewire's own requests. One tab is edited at a time; switching with unsaved changes asks C-001 in the
 * page. «عربي» / «English» only switch which language's fields show. «حفظ ونشر» saves the tab and publishes at once
 * (S-811), with E-905 when someone saved the tab after it was opened. «معاينة الموقع» keeps the unsaved tab under a
 * short token and opens the preview in a new tab (manual QA).
 */
class WebsiteContentPage extends Component
{
    use WithFormFeedback;

    public const TABS = ['home' => 'الرئيسية', 'about' => 'من نحن', 'contact' => 'التواصل', 'seo' => 'محركات البحث'];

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

        return $out;
    }

    public function dirty(): bool
    {
        return $this->clean($this->tab, $this->form) != $this->clean($this->tab, $this->normalise($this->tab, WebsiteContent::row($this->tab)->content));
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
        $sections = [$this->tab => $this->clean($this->tab, $this->form)];

        return route('set12preview', ['token' => WebsiteContent::storePreview($sections), 'page' => $this->previewPage()]);
    }

    public function previewPage(): string
    {
        return $this->tab === 'contact' ? 'WEB-08' : 'WEB-01';
    }

    /* ---------- #6 «حفظ ونشر» ---------- */

    public function save(): void
    {
        if (! $this->dirty()) {
            return;
        }

        $this->validateForm(...$this->rules());
        $form = $this->clean($this->tab, $this->form);
        if ($this->tab === 'home') {
            if (count($form['featured']) > WebsiteContent::FEATURED_MAX) {
                $this->dispatch('dania-invalid');

                throw ValidationException::withMessages(['form.featured' => msg('E-815')]);
            }
            $form['featured'] = WebsiteCatalogue::only($form['featured'])->keys()->all();
        }

        try {
            $saved = DB::transaction(function () use ($form) {
                $row = WebsiteContent::row($this->tab);
                $row = $row->newQuery()->lockForUpdate()->find($row->id);
                if ($row->version !== $this->version) {
                    return false;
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
