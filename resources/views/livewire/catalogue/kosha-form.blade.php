{{-- CAT-04 · نموذج كوشة وخياراتها (US-024), as the prototype's shared catalogue form. --}}
@php
    $kosha = $this->kosha();
    $branches = $this->branches();
@endphp
<div>
    @assets
        <script src="{{ asset('js/dania-sortable.js') }}?v={{ filemtime(public_path('js/dania-sortable.js')) }}"></script>
    @endassets

    <div class="ph">
        <h2>{{ $title }}</h2>
        @if ($kosha && ! $kosha->is_active)<span class="bd st-draft">معطّل</span>@endif
    </div>

    @if ($copyOf)
        <div class="banner info" role="status" data-copy-note><x-icon name="copy" /><span>نسخة غير محفوظة من «{{ $copyName }}»، والصور منسوخة.</span></div>
    @endif

    <form wire:submit="save" data-dirty-guard novalidate>
        <section class="card fsec">
            <h3>البيانات</h3>
            <div class="g2">
                <x-field name="name" label="الاسم بالعربية" required>
                    <input id="name" class="in" maxlength="100" wire:model="name" autocomplete="off">
                </x-field>
                <x-field name="name_en" label="الاسم بالإنجليزية" :required="$show_on_website">
                    <input id="name_en" class="in" maxlength="100" dir="ltr" wire:model="name_en" autocomplete="off">
                </x-field>
            </div>
            <div class="g2">
                <x-field name="description_ar" label="الوصف بالعربية">
                    <textarea id="description_ar" class="in" rows="3" maxlength="1000" wire:model="description_ar"></textarea>
                </x-field>
                <x-field name="description_en" label="الوصف بالإنجليزية">
                    <textarea id="description_en" class="in" rows="3" maxlength="1000" dir="ltr" wire:model="description_en"></textarea>
                </x-field>
            </div>
            <x-photos field="photos" label="الصور (حتى 10)" hint="الأولى هي المصغرة" :items="$this->photoItems('photos')" @class(['bad' => $errors->has('photos')]) />
        </section>

        <section class="card fsec">
            <h3>الموقع</h3>
            <x-field name="location_id" label="الموقع" required>
                <select id="location_id" class="in" wire:model="location_id">
                    @foreach ($this->locations() as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
            <p class="hint">الكوشة التي موقعها المستودع تظهر في مهام موظف المستودع.</p>
        </section>

        <section class="card fsec" data-groups-sec>
            <h3>مجموعات الخيارات</h3>
            <p class="hint" style="margin-top:0">يُختار خيار واحد من كل مجموعة عند إضافة الكوشة للحجز، بالترتيب الظاهر هنا.</p>
            @php $ordered = $this->orderedGroups(); @endphp
            <div data-groups x-data="daniaSortable(keys => $wire.reorderGroups(keys))">
                @forelse ($ordered as $gk => $g)
                    @php $gErr = $errors->first("groups.g$gk.values"); @endphp
                    <div @class(['ogrp', 'bad' => $gErr]) data-row="{{ $gk }}" data-group wire:key="g{{ $gk }}">
                        <div class="row" style="align-items:flex-end">
                            <button type="button" class="drag" data-handle title="اسحب لإعادة الترتيب" aria-label="ترتيب المجموعة" @disabled(count($ordered) < 2)>⋮⋮</button>
                            <x-field name="groups.g{{ $gk }}.name" label="اسم المجموعة" required class="grow" style="margin:0">
                                <input id="groups.g{{ $gk }}.name" class="in" maxlength="50" data-gname wire:model="groups.g{{ $gk }}.name" autocomplete="off">
                            </x-field>
                            <button type="button" class="ib" data-delg aria-label="حذف مجموعة {{ $g['name'] }}"
                                    x-on:click="Dania.confirm({ code: 'C-651', title: 'حذف مجموعة', danger: true, vars: { 'الاسم': $el.closest('[data-group]').querySelector('[data-gname]').value.trim() || 'بدون اسم' }, then: () => $wire.removeGroup({{ $gk }}) })"><x-icon name="trash" /></button>
                        </div>
                        <div class="ovals" x-data="daniaSortable(keys => $wire.reorderValues({{ $gk }}, keys))">
                            @foreach ($g['order'] as $n => $vk)
                                <div class="oval" data-row="{{ $vk }}" wire:key="v{{ $vk }}">
                                    <button type="button" class="drag" data-handle aria-label="ترتيب الخيار" @disabled(count($g['order']) < 2)>⋮⋮</button>
                                    <input class="in" maxlength="50" data-gvalue wire:model="groups.g{{ $gk }}.values.v{{ $vk }}" placeholder="خيار"
                                           aria-label="خيار {{ $n + 1 }} في {{ $g['name'] !== '' ? $g['name'] : 'المجموعة' }}" autocomplete="off">
                                    <button type="button" class="ib" data-delv aria-label="حذف الخيار" wire:click="removeValue({{ $gk }}, {{ $vk }})"><x-icon name="close" /></button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn sm g" data-addv wire:click="addValue({{ $gk }})">+ خيار</button>
                        <div class="ferr" id="groups.g{{ $gk }}.values-error" role="alert" data-gerr>{{ $gErr }}</div>
                    </div>
                @empty
                    <p class="muted small" data-no-groups>لا توجد مجموعات. الكوشة تُضاف للحجز دون خيارات.</p>
                @endforelse
            </div>
            <button type="button" class="btn sm o" data-addg wire:click="addGroup"><x-icon name="plus" /> مجموعة</button>
        </section>

        <section class="card fsec">
            <h3>الأسعار</h3>
            <div class="g2">
                @foreach ($branches as $b)
                    <x-amount name="prices.{{ $b->id }}" :label="'السعر في '.$b->name" required zero wire:model.live.blur="prices.{{ $b->id }}" />
                @endforeach
            </div>
        </section>

        <section class="card fsec">
            <h3>الموقع الإلكتروني</h3>
            <label class="check"><input type="checkbox" id="show_on_website" role="switch" wire:model.live="show_on_website"> يظهر على الموقع</label>
            @if ($show_on_website)
                <div class="f">
                    <div class="lbl req" id="price_display-label">طريقة عرض السعر</div>
                    <div class="segw" role="radiogroup" aria-labelledby="price_display-label">
                        @foreach (\App\Models\Kosha::PRICE_DISPLAYS as $value => $label)
                            <label><input type="radio" name="price_display" value="{{ $value }}" wire:model.live="price_display"> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                @if ($price_display !== 'hide')
                    <x-amount name="display_price" label="السعر المعروض" required zero wire:model.blur="display_price" />
                @endif
                <p class="hint">العنصر المعروض يحتاج اسماً بالإنجليزية وصورة واحدة على الأقل.</p>
            @endif
        </section>

        <section class="card fsec">
            <h3>الحالة</h3>
            <label class="check"><input type="checkbox" id="is_active" role="switch" wire:model="is_active"> نشط</label>
        </section>

        <div class="fbar">
            <span class="grow"></span>
            <div class="btns">
                <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
                <button type="button" class="btn o" data-cancel
                        x-on:click="const go = () => { Dania.markClean(); location.href = @js(route('cat03')); }; $el.closest('form').dataset.dirty ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go()">إلغاء</button>
                @if ($kosha)
                    <button type="button" class="btn o" data-del style="color:var(--err)"
                            x-on:click="$wire.canDelete().then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف', danger: true, vars: { 'الاسم': @js($kosha->name) }, then: () => { Dania.markClean(); return $wire.delete(); } }))">
                        <x-icon name="trash" /> حذف</button>
                @endif
            </div>
        </div>
    </form>
</div>
