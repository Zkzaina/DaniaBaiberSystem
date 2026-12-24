{{-- SUP-02 · نموذج مورد (US-031), as the prototype's sheet. Short mode (from BKG-08 and SUP-05): name and phone only. --}}
<div data-supplier-form>
    @if ($open)
        <div class="ov sheet" wire:key="sup02-{{ $supplierId ?? 'new' }}-{{ $short ? 's' : 'f' }}"
             x-data="{
                waTouched: {{ $supplierId && $whatsapp !== $phone ? 'true' : 'false' }},
                hasPhone: {{ trim($phone) !== '' ? 'true' : 'false' }},
                leave() {
                    if (document.querySelector('.ov.cf')) return;
                    if (! Dania.isDirty()) return $wire.closeForm();
                    Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.closeForm(); } });
                },
                typed(value) {
                    this.hasPhone = value.trim() !== '';
                    if (this.waTouched || ! this.$refs.wa) return;
                    this.$refs.wa.value = value;
                    this.$refs.wa.dispatchEvent(new Event('input', { bubbles: true }));
                },
             }"
             x-init="$nextTick(() => $el.querySelector('#name').focus())"
             x-on:keydown.escape.window="leave()" x-on:click.self="leave()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="supplier-form-title">
                <div class="mdl-h">
                    <h2 id="supplier-form-title">{{ $supplierId ? 'تعديل المورد' : 'مورد جديد' }}</h2>
                    <button type="button" class="ib" aria-label="إغلاق" x-on:click="leave()"><x-icon name="close" /></button>
                </div>
                <form wire:submit="save" id="supplier-form" data-dirty-guard wire:ignore.self novalidate>
                    <div class="mdl-b">
                        <x-field name="name" label="الاسم" required>
                            <input id="name" class="in" wire:model="name" maxlength="100" autocomplete="off" aria-describedby="name-error">
                        </x-field>
                        @unless ($short)
                            <x-field name="supplies" label="ما يورّده">
                                <input id="supplies" class="in" wire:model="supplies" maxlength="100" placeholder="مثل: إضاءة، كراسٍ" autocomplete="off" aria-describedby="supplies-error">
                            </x-field>
                        @endunless
                        <x-phone name="phone" label="رقم الهاتف" wire:model="phone" autocomplete="off" x-on:input="typed($event.target.value)" />
                        <div class="hint cpick-warn" data-w601{{ trim($phone) !== '' ? ' hidden' : '' }} x-bind:hidden="hasPhone"><x-icon name="alert" /> {{ msg('W-601') }}</div>
                        @unless ($short)
                            <x-phone name="whatsapp" label="رقم واتساب" wire:model="whatsapp" autocomplete="off"
                                     x-ref="wa" x-on:input="if ($event.isTrusted) waTouched = true" />
                            <div class="hint phone-hint">افتراضياً نفس رقم الهاتف.</div>
                            <x-field name="notes" label="ملاحظات">
                                <textarea id="notes" class="in" wire:model="notes" maxlength="1000" rows="3" aria-describedby="notes-error"></textarea>
                            </x-field>
                            <label class="check"><input type="checkbox" id="is_active" role="switch" wire:model="isActive"> نشط</label>
                        @endunless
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
