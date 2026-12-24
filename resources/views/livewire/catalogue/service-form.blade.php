{{-- CAT-02 · نموذج خدمة (US-023), as the prototype's shared catalogue form. --}}
@php
    $service = $this->service();
    $branches = $this->branches();
@endphp
<div>
    <div class="ph">
        <h2>{{ $title }}</h2>
        @if ($service && ! $service->is_active)<span class="bd st-draft">معطّل</span>@endif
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
                        @foreach (\App\Models\Service::PRICE_DISPLAYS as $value => $label)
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
                        x-on:click="const go = () => { Dania.markClean(); location.href = @js(route('cat01')); }; $el.closest('form').dataset.dirty ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go()">إلغاء</button>
                @if ($service)
                    <button type="button" class="btn o" data-del style="color:var(--err)"
                            x-on:click="$wire.canDelete().then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف', danger: true, vars: { 'الاسم': @js($service->name) }, then: () => { Dania.markClean(); return $wire.delete(); } }))">
                        <x-icon name="trash" /> حذف</button>
                @endif
            </div>
        </div>
    </form>
</div>
