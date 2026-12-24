{{-- FRL-02 · نموذج فري لانسر (US-021), as the prototype's sheet. Short mode (from BKG-09): name, number and one role. --}}
<div data-freelancer-form>
    @if ($open)
        @php($offer = $this->newRoleOffer())
        <div class="ov sheet" wire:key="frl02-{{ $freelancerId ?? 'new' }}"
             x-data="{
                leave() {
                    if (document.querySelector('.ov.cf')) return;
                    if (! Dania.isDirty()) return $wire.closeForm();
                    Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.closeForm(); } });
                },
                touched() { const f = document.getElementById('freelancer-form'); if (f) f.dataset.dirty = '1'; },
             }"
             x-init="$nextTick(() => $el.querySelector('#name').focus())"
             x-on:keydown.escape.window="leave()" x-on:click.self="leave()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="freelancer-form-title">
                <div class="mdl-h">
                    <h2 id="freelancer-form-title">{{ $freelancerId ? 'تعديل فري لانسر' : 'فري لانسر جديد' }}</h2>
                    <button type="button" class="ib" aria-label="إغلاق" x-on:click="leave()"><x-icon name="close" /></button>
                </div>
                <form wire:submit="save" id="freelancer-form" data-dirty-guard wire:ignore.self novalidate>
                    <div class="mdl-b">
                        <x-field name="name" label="الاسم" required>
                            <input id="name" class="in" wire:model="name" maxlength="100" autocomplete="off" aria-describedby="name-error">
                        </x-field>
                        <x-phone name="whatsapp" label="رقم واتساب" required wire:model="whatsapp" autocomplete="off" />

                        @php($roleError = $errors->first('picked') ?: $errors->first('newRole'))
                        <div @class(['f', 'bad' => $roleError]) data-rolesf>
                            <div class="lbl req" id="roles-label">الأدوار</div>
                            <div class="chips" role="group" aria-labelledby="roles-label">
                                @foreach ($this->roleChips() as $key => $role)
                                    <button type="button" class="chip" data-role="{{ $key }}" aria-pressed="{{ in_array((string) $key, $picked, true) ? 'true' : 'false' }}"
                                            wire:click="toggleRole('{{ $key }}')" x-on:click="touched()">{{ $role }}</button>
                                @endforeach
                            </div>
                            @if ($this->canAddRole())
                                <div class="row" style="margin-top:6px;flex-wrap:wrap">
                                    <input class="in" style="flex:1 1 180px" data-newrole wire:model.live.debounce.300ms="newRole" placeholder="دور غير موجود؟ اكتبيه هنا" aria-label="دور جديد"
                                           x-on:keydown.enter.prevent="$wire.addNewRole()">
                                    @if ($offer)
                                        <button type="button" class="btn sm o" data-addrole wire:click="addNewRole" x-on:click="touched()">{{ $offer }}</button>
                                    @endif
                                </div>
                            @endif
                            <div class="ferr" role="alert">{{ $roleError }}</div>
                        </div>

                        @unless ($short)
                            @if ($picked)
                                <div class="lbl" style="margin-bottom:4px">الأجر المعتاد لكل دور</div>
                                <div class="g2">
                                    @foreach ($picked as $key)
                                        <div data-feerole="{{ $key }}" wire:key="fee-{{ $key }}">
                                            <x-amount name="fees.{{ $key }}" :label="$this->roleChips()[$key] ?? ''" zero wire:model="fees.{{ $key }}" />
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <x-field name="notes" label="ملاحظات">
                                <textarea id="notes" class="in" wire:model="notes" maxlength="1000" rows="3" aria-describedby="notes-error"></textarea>
                            </x-field>
                            <label class="check"><input type="checkbox" id="is_active" wire:model="is_active"> نشط</label>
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
