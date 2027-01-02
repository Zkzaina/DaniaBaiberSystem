{{-- SET-12 · محتوى الموقع (US-018), as in the prototype: «معاينة الموقع», the tabs, «عربي» / «English» inside the
     card (they only switch which fields show), and «حفظ ونشر» in the bar. A tab switch with unsaved changes asks C-001.
     «صفحة الهبوط», «مشاهد الحكاية» and «أفكار الديكور» (30-12-2026) are the landing front of WEB-01: the first holds its
     switch, and each part with its own switch and texts; the two others are lists of photos, drawn as «المعرض» is. --}}
@php
    use App\Livewire\Settings\WebsiteContentPage as Page;
    use App\Support\WebsiteContent;
    use App\Support\WebsiteDefaults;
    $L = Page::LIMITS;
@endphp
<div x-data="{ lang: 'ar' }">
    @assets
        <script src="{{ asset('js/dania-sortable.js') }}?v={{ filemtime(public_path('js/dania-sortable.js')) }}"></script>
    @endassets
    <div class="ph">
        <h2>محتوى الموقع</h2>
        <div class="bar">
            <button type="button" class="btn o" data-preview
                    x-on:click="const w = window.open('', '_blank'); $wire.preview().then(url => { if (w) w.location = url; else window.open(url, '_blank'); })">
                <x-icon name="eye" /> معاينة الموقع
            </button>
        </div>
    </div>

    <div class="tabs" role="tablist">
        @foreach (Page::TABS as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" data-tab="{{ $key }}"
                    x-on:click="if (@js($tab === $key)) return;
                        if (! Dania.isDirty()) return $wire.show(@js($key));
                        Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.show(@js($key)); } });">{{ $label }}</button>
        @endforeach
    </div>

    {{-- data-dirty follows the server too: a live update re-renders the form and would otherwise drop the mark --}}
    <form wire:submit="save" id="website-form" data-dirty-guard @if ($isDirty) data-dirty="1" @endif novalidate wire:key="tab-{{ $tab }}">
        <section class="card fsec" role="tabpanel" data-pane="{{ $tab }}">
            @if ($tab !== 'contact')
                <div class="segw" role="radiogroup" aria-label="اللغة" style="margin-bottom:10px">
                    @foreach (['ar' => 'عربي', 'en' => 'English'] as $code => $name)
                        <label><input type="radio" name="site-lang" value="{{ $code }}" x-model="lang" data-lang="{{ $code }}"><span>{{ $name }}</span></label>
                    @endforeach
                </div>
            @endif


            @if ($tab === 'home')
                <x-photos field="hero" label="صور الواجهة" hint="حتى 5" :items="$this->photoItems('hero')" :max="WebsiteContent::PHOTOS['home'][1]" required />
                @include('livewire.settings.website-field', ['path' => 'title', 'label' => 'العنوان الرئيسي', 'max' => $L['title'], 'rows' => 0, 'required' => true])
                @include('livewire.settings.website-field', ['path' => 'sub', 'label' => 'العنوان الفرعي', 'max' => $L['sub'], 'rows' => 2, 'required' => false])
                @include('livewire.settings.website-field', ['path' => 'cta', 'label' => 'نص زر الدعوة', 'max' => $L['cta'], 'rows' => 0, 'required' => false])
                <div @class(['f', 'bad' => $errors->has('form.featured')]) data-featured>
                    <div class="lbl">عناصر مميزة <span class="small muted">حتى 8 من عناصر الكتالوج الظاهرة على الموقع</span></div>
                    <div class="chips">
                        @foreach ($featured as $key => $item)
                            <span class="chip" data-feat="{{ $key }}">{{ $item['name'] }}<button type="button" class="x" aria-label="إزالة {{ $item['name'] }}" wire:click="removeFeatured({{ array_search($key, $form['featured'], true) }})">×</button></span>
                        @endforeach
                    </div>
                    <div class="row" style="margin-top:6px;gap:6px">
                        <select class="in" style="max-width:300px" aria-label="اختيار عنصر" data-add-featured @disabled(count($featured) >= WebsiteContent::FEATURED_MAX)
                                x-on:change="if ($event.target.value) { $wire.addFeatured($event.target.value); $event.target.value = ''; }">
                            <option value="">+ عنصر مميز…</option>
                            @foreach ($choices as $key => $item)
                                <option value="{{ $key }}">{{ $item['name'] }} · {{ $item['kind'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ferr" id="form.featured-error" role="alert">{{ $errors->first('form.featured') }}</div>
                </div>
            @elseif ($tab === 'about')
                @include('livewire.settings.website-field', ['path' => 'text', 'label' => 'النص', 'max' => $L['about'], 'rows' => 8, 'required' => false])
                <x-photos field="photo" label="صورة (اختيارية)" :items="$this->photoItems('photo')" :max="1" />
            @elseif (in_array($tab, Page::LISTS, true))
                {{-- a list of photos, one row each: «المعرض» (with a category), «مشاهد الحكاية» and «أفكار الديكور» --}}
                @php
                    $field = $this->photoField();
                    $listItems = $this->photoItems($field);
                    $limit = WebsiteContent::PHOTOS[$tab][1];
                    $listLabel = ['gallery' => 'صور المعرض', 'story' => 'صور مشاهد الحكاية', 'ideas' => 'صور أفكار الديكور'][$tab];
                @endphp
                @if ($tab !== 'gallery')
                    <p class="small muted" style="margin-bottom:10px">عناوين هذا القسم وإظهاره في تبويب «صفحة الهبوط».@if ($tab === 'ideas') أول صورتين تظهران كبيرتين، والباقي في شريط.@endif</p>
                @endif
                <x-photos :field="$field" :label="$listLabel" hint="حتى {{ $limit }}، اسحبي للترتيب" :items="[]" :max="$limit" :taken="count($listItems)" />
                <div class="glist" x-data="daniaSortable(ids => $wire.reorderList(ids))">
                    @foreach ($listItems as $i => $p)
                        {{-- a photo delivered with the landing page has neither an id nor an upload yet: its file names it --}}
                        <div class="grow-row" data-row="{{ $i }}" data-list-row @if ($tab === 'gallery') data-gallery-row @endif wire:key="g-{{ $photos[$field][$i]['id'] ?? $photos[$field][$i]['tmp'] ?? $photos[$field][$i]['file'] }}">
                            <button type="button" class="drag" data-handle title="اسحب لإعادة الترتيب" aria-label="ترتيب الصورة {{ $i + 1 }}">⋮⋮</button>
                            @if ($p['url'])
                                <img src="{{ $p['url'] }}" alt="صورة {{ $i + 1 }}" class="gthumb" loading="lazy">
                            @else
                                <div class="gthumb">{{ $p['label'] }}</div>
                            @endif
                            @if ($tab === 'gallery')
                                <select class="in" aria-label="التصنيف" wire:model.live="form.items.{{ $i }}.cat">
                                    @foreach (WebsiteContent::GALLERY_CATEGORIES as $cat => [$catName])
                                        <option value="{{ $cat }}">{{ $catName }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @foreach (['ar' => 'عربي', 'en' => 'English'] as $code => $name)
                                <input id="form.items.{{ $i }}.cap.{{ $code }}" class="in grow" maxlength="{{ WebsiteContent::CAPTION_MAX }}" placeholder="وصف قصير ({{ $name }})" aria-label="وصف قصير ({{ $name }})"
                                       wire:model.live.debounce.400ms="form.items.{{ $i }}.cap.{{ $code }}" x-show="lang === '{{ $code }}'" @if ($code === 'en') dir="ltr" x-cloak @endif>
                            @endforeach
                            <button type="button" class="ib" data-list-del aria-label="حذف الصورة {{ $i + 1 }}"
                                    x-on:click="Dania.confirm({ code: 'C-003', title: 'حذف صورة', danger: true, then: () => $wire.removePhoto(@js($field), {{ $i }}) })"><x-icon name="trash" /></button>
                            <div class="ferr" role="alert">{{ $errors->first("form.items.$i.cap.ar") ?: $errors->first("form.items.$i.cap.en") }}</div>
                        </div>
                    @endforeach
                </div>
            @elseif ($tab === 'landing')
                {{-- off: the website keeps its classic front. Each part has a card: its switch, its texts, and where the rest of it comes from --}}
                <label class="check"><input type="checkbox" id="form.enabled" role="switch" wire:model.live="form.enabled" data-landing-switch> عرض صفحة الهبوط واجهةً للموقع</label>
                <p class="small muted" style="margin-bottom:10px">عند إيقافها يبقى الموقع بواجهته المعتادة. «معاينة الموقع» من هذا التبويب تعرض صفحة الهبوط قبل تفعيلها.</p>
                @foreach (Page::LANDING as $group)
                    <section class="card fsec" style="background:#fffdf8" data-landing-part="{{ $group['part'] ?? 'always' }}">
                        <h3>{{ $group['title'] }}</h3>
                        <p class="small muted">{{ $group['hint'] }}</p>
                        @if ($group['part'])
                            <label class="check"><input type="checkbox" role="switch" wire:model.live="form.show.{{ $group['part'] }}" data-show="{{ $group['part'] }}"> إظهار هذا القسم</label>
                        @endif
                        @foreach ($group['fields'] as $path => [$label, $max, $rows, $required])
                            @include('livewire.settings.website-field', ['path' => $path, 'label' => $label, 'max' => $max, 'rows' => $rows, 'required' => $required])
                        @endforeach
                        @if ($loop->first)
                            {{-- the film belongs to the front, which is always drawn: it has a switch of its own (asked by Zeina on 02-01-2027) --}}
                            <label class="check"><input type="checkbox" role="switch" wire:model.live="form.film" data-film> إظهار الفيديو</label>
                            <p class="small muted">عند إيقافه يختفي الفيديو والسطر تحته من الواجهة، ويبقى العنوان وحده.</p>
                        @endif
                        @if ($group['part'] === 'packages')
                            <label class="check"><input type="checkbox" role="switch" wire:model.live="form.tones" data-tones> تجربة «لون الديكور» على صور الباقات</label>
                            <p class="small muted">تغيّر لون الديكور العنابي في الصور إلى اللون الذي تختاره الزائرة، والألوان تقريبية.</p>
                        @endif
                    </section>
                @endforeach
            @elseif ($tab === 'contact')
                <div class="g2">
                    @foreach (['instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'tiktok' => 'تيك توك'] as $k => $label)
                        <x-field name="form.{{ $k }}" :label="$label">
                            <input id="form.{{ $k }}" class="in" dir="ltr" maxlength="{{ $L['link'] }}" placeholder="https://" wire:model.live.debounce.400ms="form.{{ $k }}" aria-describedby="form.{{ $k }}-error">
                        </x-field>
                    @endforeach
                    <x-field name="form.wa_branch_id" label="الفرع الافتراضي لزر واتساب العام" required>
                        <select id="form.wa_branch_id" class="in" wire:model.live="form.wa_branch_id" aria-describedby="form.wa_branch_id-error">
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>
            @elseif ($tab === 'seo')
                @foreach (WebsiteDefaults::SEO_PAGES as $page => [$pageName])
                    <section class="card fsec" style="background:#fffdf8" data-seo="{{ $page }}">
                        <h3>{{ $pageName }}</h3>
                        @include('livewire.settings.website-field', ['path' => $page.'.title', 'label' => 'عنوان الصفحة', 'max' => $L['seo_title'], 'rows' => 0, 'required' => false])
                        @include('livewire.settings.website-field', ['path' => $page.'.desc', 'label' => 'وصف الصفحة', 'max' => $L['seo_desc'], 'rows' => 2, 'required' => false])
                    </section>
                @endforeach
            @endif
        </section>

        <div class="fbar">
            <span class="grow small muted">الحفظ ينشر فوراً. الحقل الإنجليزي الفارغ يظهر بنصه العربي.</span>
            <div class="btns"><button type="submit" class="btn" data-save @disabled(! $isDirty) wire:loading.attr="disabled">حفظ ونشر</button></div>
        </div>
    </form>
</div>
