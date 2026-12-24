@php use App\Enums\CustomerSource; @endphp
{{-- CUS-02 · نموذج عميل (US-019), as the prototype's sheet. Short mode (from CMP-10): name and phone only. --}}
<div data-customer-form>
    @if ($open)
        <div class="ov sheet" wire:key="cus02-{{ $customerId ?? 'new' }}"
             x-data="{
                waTouched: {{ $customerId && $whatsapp !== $phone ? 'true' : 'false' }},
                leave() {
                    if (document.querySelector('.ov.cf')) return;
                    if (! Dania.isDirty()) return $wire.closeForm();
                    Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.closeForm(); } });
                },
                openFile(url) {
                    const go = () => { Dania.markClean(); location.href = url; };
                    if (! Dania.isDirty()) return go();
                    Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go });
                },
                follow(value) {
                    if (this.waTouched || ! this.$refs.wa) return;
                    this.$refs.wa.value = value;
                    this.$refs.wa.dispatchEvent(new Event('input', { bubbles: true }));
                },
             }"
             x-init="$nextTick(() => $el.querySelector('#name').focus())"
             x-on:keydown.escape.window="leave()" x-on:click.self="leave()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="customer-form-title">
                <div class="mdl-h">
                    <h2 id="customer-form-title">{{ $customerId ? 'تعديل العميل' : 'عميل جديد' }}</h2>
                    <button type="button" class="ib" aria-label="إغلاق" x-on:click="leave()"><x-icon name="close" /></button>
                </div>
                <form wire:submit="save" id="customer-form" data-dirty-guard wire:ignore.self novalidate>{{-- ignore.self: a redraw after «checkPhone» keeps the C-001 mark --}}
                    <div class="mdl-b">
                        <x-field name="name" label="الاسم">
                            <input id="name" class="in" wire:model="name" maxlength="100" autocomplete="off" aria-describedby="name-error">
                        </x-field>
                        <x-phone name="phone" label="رقم الهاتف" wire:model="phone" wire:blur="checkPhone" autocomplete="off"
                                 x-on:input="follow($event.target.value)" />
                        @if ($duplicateId && ! $short)
                            <button type="button" class="btn sm g dup-open" data-open-file
                                    data-url="{{ route('cus03', $duplicateId) }}" x-on:click="openFile($el.dataset.url)">فتح ملفه</button>
                        @endif

                        @unless ($short)
                            <x-phone name="whatsapp" label="رقم واتساب" wire:model="whatsapp" autocomplete="off"
                                     x-ref="wa" x-on:input="if ($event.isTrusted) waTouched = true" />
                            <div class="hint phone-hint">نفس رقم الهاتف حتى تعدّليه. الرسائل تُرسل إليه.</div>
                            <x-field name="area" label="المنطقة">
                                <input id="area" class="in" wire:model="area" maxlength="100" list="customer-areas" autocomplete="off" aria-describedby="area-error">
                                <datalist id="customer-areas">
                                    @foreach ($this->areas() as $a)
                                        <option value="{{ $a }}">
                                    @endforeach
                                </datalist>
                            </x-field>
                            <x-field name="source" label="مصدر العميل">
                                <select id="source" class="in" wire:model="source" aria-describedby="source-error">
                                    <option value="">—</option>
                                    @foreach (CustomerSource::options() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                            <x-field name="notes" label="ملاحظات">
                                <textarea id="notes" class="in" wire:model="notes" maxlength="1000" rows="3" aria-describedby="notes-error"></textarea>
                            </x-field>
                        @endunless
                        <p class="hint">الاسم أو رقم الهاتف على الأقل.</p>
                    </div>
                    <div class="mdl-f">
                        <button type="submit" class="btn" data-save data-once>حفظ</button>
                        <button type="button" class="btn o" x-on:click="leave()" data-cancel>إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
