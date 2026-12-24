{{-- SET-12 · محتوى الموقع (US-018), as in the prototype: «معاينة الموقع», the tabs, «عربي» / «English» inside the
     card (they only switch which fields show), and «حفظ ونشر» in the bar. A tab switch with unsaved changes asks C-001. --}}
@php
    use App\Livewire\Settings\WebsiteContentPage as Page;
    use App\Support\WebsiteDefaults;
    $L = Page::LIMITS;
@endphp
<div x-data="{ lang: 'ar' }">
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
                        <select class="in" style="max-width:300px" aria-label="اختيار عنصر" data-add-featured @disabled(count($featured) >= \App\Support\WebsiteContent::FEATURED_MAX)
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
