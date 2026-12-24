{{-- INV-02 · نموذج غرض (US-026), as the prototype's shared catalogue form. --}}
@php
    $item = $this->item();
    $branches = $this->branches();
@endphp
<div>
    <div class="ph">
        <h2>{{ $title }}</h2>
        @if ($item && ! $item->is_active)<span class="bd st-draft">معطّل</span>@endif
    </div>

    <form wire:submit="save" data-dirty-guard novalidate>
        <section class="card fsec">
            <h3>البيانات</h3>
            <div class="g2">
                <x-field name="name" label="الاسم بالعربية" required>
                    <input id="name" class="in" maxlength="100" wire:model="name" autocomplete="off">
                </x-field>
                <x-field name="name_en" label="الاسم بالإنجليزية">
                    <input id="name_en" class="in" maxlength="100" dir="ltr" wire:model="name_en" autocomplete="off">
                </x-field>
            </div>
            <x-photos field="photos" label="الصور (حتى 10)" hint="الأولى هي المصغرة" :items="$this->photoItems('photos')" />
        </section>

        <section class="card fsec">
            <h3>الموقع والكمية</h3>
            <div class="g2">
                <x-field name="location_id" label="الموقع" required>
                    <select id="location_id" class="in" wire:model="location_id">
                        @foreach ($this->locations() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field name="quantity" label="الكمية الكلية" required>
                    <input id="quantity" class="in num" inputmode="numeric" dir="ltr" style="text-align:left" wire:model="quantity" autocomplete="off">
                </x-field>
            </div>
            <label class="check"><input type="checkbox" id="is_rentable" role="switch" wire:model="is_rentable"> يُؤجَّر</label>
            <p class="hint">غير المؤجَّر يُستخدم في المناسبات فقط ولا يظهر في نموذج التأجير.</p>
        </section>

        <section class="card fsec">
            <h3>الأسعار</h3>
            <div class="g2">
                @foreach ($branches as $b)
                    <x-amount name="prices.{{ $b->id }}" :label="'السعر في '.$b->name" required zero wire:model="prices.{{ $b->id }}" />
                @endforeach
            </div>
        </section>

        <section class="card fsec">
            <h3>الحالة</h3>
            <x-field name="notes" label="ملاحظات">
                <textarea id="notes" class="in" rows="2" maxlength="500" wire:model="notes"></textarea>
            </x-field>
            <label class="check"><input type="checkbox" id="is_active" role="switch" wire:model="is_active"> نشط</label>
        </section>

        <div class="fbar">
            <span class="grow"></span>
            <div class="btns">
                <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
                <button type="button" class="btn o" data-cancel
                        x-on:click="const go = () => { Dania.markClean(); location.href = @js(route('inv01')); }; $el.closest('form').dataset.dirty ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go()">إلغاء</button>
                @if ($item)
                    <button type="button" class="btn o" data-del style="color:var(--err)"
                            x-on:click="$wire.canDelete().then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف', danger: true, vars: { 'الاسم': @js($item->name) }, then: () => { Dania.markClean(); return $wire.delete(); } }))">
                        <x-icon name="trash" /> حذف</button>
                @endif
            </div>
        </div>
    </form>
</div>
