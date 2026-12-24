{{-- CAT-06 · نموذج باقة (US-025), as the prototype's shared catalogue form. --}}
@php
    $package = $this->package();
    $branches = $this->branches();
    $sums = $this->contentSums();
@endphp
<div>
    @assets
        <script src="{{ asset('js/dania-sortable.js') }}?v={{ filemtime(public_path('js/dania-sortable.js')) }}"></script>
    @endassets

    <div class="ph">
        <h2>{{ $title }}</h2>
        @if ($package && ! $package->is_active)<span class="bd st-draft">معطّل</span>@endif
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

        <section class="card fsec" data-content-sec>
            <h3>محتوى الباقة</h3>
            <p class="hint" style="margin-top:0">تُضاف للحجز تحت سطر الباقة بوسم «ضمن الباقة» دون سعر، بالترتيب الظاهر هنا.</p>
            @php
                $ordered = $this->orderedLines();
                $types = $this->types();
                $warning = $this->inactiveWarning();
            @endphp
            <div @class(['f', 'bad' => $errors->has('lines')]) data-linesf style="margin:0">
                @if ($warning)
                    <div class="banner w" role="status" data-w651><x-icon name="alert" /><span>{{ $warning }}</span></div>
                @endif
                <div data-lines x-data="daniaSortable(keys => $wire.reorderLines(keys))">
                    @foreach ($ordered as $lk => $l)
                        @php
                            $opts = $this->options($l['type']);
                            $off = $l['id'] !== '' && str_ends_with($opts[(int) $l['id']] ?? '', ' (معطّل)');
                            $err = $errors->first("lines.l$lk");
                        @endphp
                        <div @class(['pline', 'off' => $off, 'bad' => $err]) data-row="{{ $lk }}" data-line wire:key="l{{ $lk }}">
                            <button type="button" class="drag" data-handle aria-label="ترتيب السطر" @disabled(count($ordered) < 2)>⋮⋮</button>
                            <select class="in" data-type wire:model.live="lines.l{{ $lk }}.type" aria-label="نوع العنصر">
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <select class="in grow" data-item wire:model.live="lines.l{{ $lk }}.id" aria-label="العنصر">
                                <option value="">اختاري العنصر…</option>
                                @foreach ($opts as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <input class="in num" data-qty wire:model.live.blur="lines.l{{ $lk }}.qty" inputmode="numeric" dir="ltr" aria-label="الكمية" style="width:72px;text-align:left" autocomplete="off">
                            <button type="button" class="ib" data-del-line aria-label="حذف السطر" wire:click="removeLine({{ $lk }})"><x-icon name="close" /></button>
                            <div class="ferr" role="alert">{{ $err }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="ferr" id="lines-error" role="alert">{{ $errors->first('lines') }}</div>
            </div>
            <button type="button" class="btn sm o" data-add-line wire:click="addLine"><x-icon name="plus" /> عنصر</button>
            <x-field name="booking_note" label="ملاحظة تُنسخ للحجز">
                <textarea id="booking_note" class="in" rows="3" maxlength="500" wire:model="booking_note"></textarea>
            </x-field>
        </section>

        <section class="card fsec">
            <h3>سعر الباقة</h3>
            <div class="g2">
                @foreach ($branches as $b)
                    <div>
                        <x-amount name="prices.{{ $b->id }}" :label="'سعر الباقة في '.$b->name" required zero wire:model.live.blur="prices.{{ $b->id }}" />
                        <div class="small muted" data-sum="{{ $b->id }}" style="margin:-6px 0 10px">مجموع أسعار المحتوى: {{ money($sums[$b->id] ?? 0) }}</div>
                    </div>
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
                        @foreach (\App\Models\Package::PRICE_DISPLAYS as $value => $label)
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
                        x-on:click="const go = () => { Dania.markClean(); location.href = @js(route('cat05')); }; $el.closest('form').dataset.dirty ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go()">إلغاء</button>
                @if ($package)
                    <button type="button" class="btn o" data-del style="color:var(--err)"
                            x-on:click="$wire.canDelete().then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف', danger: true, vars: { 'الاسم': @js($package->name) }, then: () => { Dania.markClean(); return $wire.delete(); } }))">
                        <x-icon name="trash" /> حذف</button>
                @endif
            </div>
        </div>
    </form>
</div>
