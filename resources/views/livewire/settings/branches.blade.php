{{-- SET-03 · الفروع (US-008), as in the prototype: a card per branch, «+ فرع», and the branch window. --}}
@php use App\Support\Phone; @endphp
<div>
    <div class="ph">
        <h2>الفروع</h2>
        <div class="bar"><button type="button" class="btn" wire:click="openForm" data-new><x-icon name="plus" /> فرع</button></div>
    </div>

    <div class="wgrid">
        @foreach ($branches as $b)
            <button type="button" @class(['wcard', 'off' => ! $b->is_active]) data-branch="{{ $b->id }}" wire:key="b{{ $b->id }}" wire:click="openForm({{ $b->id }})" style="align-items:flex-start">
                <span class="grow">
                    <b style="font-size:16px">{{ $b->name }}</b> <span class="small muted" dir="ltr">{{ $b->name_en }}</span><br>
                    <span class="small">{{ $b->address_ar ?: '—' }}</span><br>
                    <span class="small num" dir="ltr">{{ Phone::format($b->phone ?: $b->whatsapp) }}</span>
                    <span class="small muted">· واتساب</span> <span class="small num" dir="ltr">{{ Phone::format($b->whatsapp) }}</span><br>
                    <span class="small muted">{{ $b->hours_ar }}</span>
                </span>
                <span class="col">
                    <x-badge group="user" :status="$b->is_active ? 'active' : 'inactive'" />
                    @if ($b->is_active)
                        @if ($closedToday->contains($b->id))<span class="bd st-ok" data-box="closed">صندوق اليوم مسكّر</span>@else<span class="bd st-pending" data-box="open">صندوق اليوم مفتوح</span>@endif
                    @endif
                    <span class="small muted">الترتيب {{ $b->sort }}</span>
                </span>
            </button>
        @endforeach
    </div>
    <p class="hint" style="margin-top:10px">لكل فرع صندوقه وأسعاره المستقلة.</p>

    {{-- the branch window --}}
    @if ($formOpen)
        <div class="ov sheet" data-branch-form wire:key="branch-form-{{ $editingId ?? 'new' }}"
             x-data="{
                leave() {
                    if (document.querySelector('.ov.cf')) return;
                    if (! Dania.isDirty()) return $wire.closeForm();
                    Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.closeForm(); } });
                },
                {{-- BR-172 and AC-4: on a new branch the WhatsApp number follows the phone until it is edited --}}
                waEdited: @js((bool) $editingId),
                followPhone(e) {
                    if (this.waEdited) return;
                    const wa = this.$root.querySelector('#whatsapp');
                    wa.value = e.target.value;
                    wa.dispatchEvent(new Event('input', { bubbles: true }));
                },
             }"
             x-init="$nextTick(() => $el.querySelector('#name').focus())"
             x-on:keydown.escape.window="leave()" x-on:click.self="leave()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="branch-form-title">
                <div class="mdl-h">
                    <h2 id="branch-form-title">{{ $editingId ? 'تعديل الفرع' : 'فرع جديد' }}</h2>
                    <button type="button" class="ib" aria-label="إغلاق" x-on:click="leave()"><x-icon name="close" /></button>
                </div>
                <form wire:submit="save" id="branch-form" data-dirty-guard novalidate>
                    <div class="mdl-b">
                        <div class="g2">
                            <x-field name="name" label="الاسم بالعربية" required>
                                <input id="name" class="in" wire:model="name" maxlength="60" autocomplete="off" aria-describedby="name-error">
                            </x-field>
                            <x-field name="name_en" label="الاسم بالإنجليزية" required>
                                <input id="name_en" class="in" wire:model="name_en" maxlength="60" dir="ltr" autocomplete="off" aria-describedby="name_en-error">
                            </x-field>
                            <x-field name="address_ar" label="العنوان بالعربية" required>
                                <input id="address_ar" class="in" wire:model="address_ar" maxlength="200" autocomplete="off" aria-describedby="address_ar-error">
                            </x-field>
                            <x-field name="address_en" label="العنوان بالإنجليزية">
                                <input id="address_en" class="in" wire:model="address_en" maxlength="200" dir="ltr" autocomplete="off" aria-describedby="address_en-error">
                            </x-field>
                            <x-phone name="phone" label="رقم الهاتف" required wire:model="phone" autocomplete="off" x-on:input="followPhone($event)" />
                            <x-phone name="whatsapp" label="رقم واتساب الفرع" required wire:model="whatsapp" autocomplete="off" x-on:input="if ($event.isTrusted) waEdited = true" />
                            <x-field name="map_url" label="رابط الخريطة">
                                <input id="map_url" class="in" wire:model="map_url" maxlength="500" dir="ltr" inputmode="url" placeholder="https://" autocomplete="off" aria-describedby="map_url-error">
                            </x-field>
                            <x-field name="sort" label="الترتيب" required>
                                <input id="sort" class="in num" wire:model="sort" inputmode="numeric" dir="ltr" style="text-align:left" autocomplete="off" aria-describedby="sort-error">
                            </x-field>
                            <x-field name="hours_ar" label="ساعات العمل بالعربية">
                                <input id="hours_ar" class="in" wire:model="hours_ar" maxlength="100" autocomplete="off" aria-describedby="hours_ar-error">
                            </x-field>
                            <x-field name="hours_en" label="ساعات العمل بالإنجليزية">
                                <input id="hours_en" class="in" wire:model="hours_en" maxlength="100" dir="ltr" autocomplete="off" aria-describedby="hours_en-error">
                            </x-field>
                        </div>
                        <div @class(['f', 'bad' => $errors->has('is_active')])>
                            <label class="check"><input type="checkbox" id="is_active" role="switch" wire:model="is_active" aria-describedby="is_active-error"> نشط</label>
                            <div class="ferr" id="is_active-error" role="alert">{{ $errors->first('is_active') }}</div>
                        </div>
                    </div>
                    <div class="mdl-f">
                        <button type="submit" class="btn" data-save>حفظ</button>
                        <button type="button" class="btn o" x-on:click="leave()" data-cancel>إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
