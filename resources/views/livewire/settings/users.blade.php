{{-- SET-01 · المستخدمون and SET-02 · نموذج مستخدم (US-004), as in the prototype. --}}
@php
    use App\Livewire\Settings\UsersPage;
    use App\Support\AmmanTime;
    use App\Support\Phone;
    $list = $this->listView();
    $roleName = fn ($u) => UsersPage::ROLES[$u->role->value] ?? '';
@endphp
<div>
    <div class="ph">
        <h2>المستخدمون</h2>
        <div class="bar"><button type="button" class="btn" wire:click="openForm" data-new><x-icon name="plus" /> مستخدم</button></div>
    </div>

    <x-list :list="$list" placeholder="الاسم أو الرقم" empty-title="لا يوجد مستخدمون.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="phone" label="رقم الهاتف" />
                        <x-list.th :list="$list" key="role" label="الدور" />
                        <x-list.th :list="$list" key="branch" label="الفرع التعريفي" />
                        <x-list.th :list="$list" key="last_login_at" label="آخر دخول" sortable />
                        <x-list.th :list="$list" key="is_active" label="الحالة" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $u)
                        <tr data-row="{{ $u->id }}" wire:key="r{{ $u->id }}" @class(['clk', 'dim' => ! $u->is_active]) wire:click="openForm({{ $u->id }})">
                            <td>
                                <b>{{ $u->name }}</b>
                                @if ($u->must_change_password)
                                    <x-badge group="tag" status="mustchange" />
                                @endif
                            </td>
                            <td class="num" dir="ltr">{{ Phone::format($u->phone) }}</td>
                            <td>{{ $roleName($u) }}</td>
                            <td>{{ $u->branch?->name ?? '—' }}</td>
                            <td class="num">{{ $u->last_login_at ? AmmanTime::dateTime($u->last_login_at) : '—' }}</td>
                            <td><x-badge group="user" :status="$u->is_active ? 'active' : 'inactive'" /></td>
                            <td class="acts" x-on:click.stop>@include('livewire.settings.users-menu', ['u' => $u])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $u)
                <article @class(['card', 'bcard', 'clk', 'dim' => ! $u->is_active]) data-card="{{ $u->id }}" wire:key="c{{ $u->id }}" wire:click="openForm({{ $u->id }})">
                    <div class="row" style="padding-inline-end:40px"><b>{{ $u->name }}</b><span class="grow"></span>
                        <x-badge group="user" :status="$u->is_active ? 'active' : 'inactive'" /></div>
                    <div class="small">{{ $roleName($u) }} · {{ $u->branch?->name ?? '—' }} · <span class="num" dir="ltr">{{ Phone::format($u->phone) }}</span></div>
                    <div class="small muted">آخر دخول {{ $u->last_login_at ? AmmanTime::dateTime($u->last_login_at) : '—' }}</div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.settings.users-menu', ['u' => $u])</div>
                </article>
            @endforeach
        </div>
    </x-list>

    {{-- SET-02 · نموذج مستخدم --}}
    @if ($formOpen)
        <div class="ov sheet" data-user-form wire:key="user-form-{{ $editingId ?? 'new' }}"
             x-data="{
                leave() {
                    if (document.querySelector('.ov.cf')) return;
                    if (! Dania.isDirty()) return $wire.closeForm();
                    Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.closeForm(); } });
                },
             }"
             x-init="$nextTick(() => $el.querySelector('#name').focus())"
             x-on:keydown.escape.window="leave()" x-on:click.self="leave()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="user-form-title">
                <div class="mdl-h">
                    <h2 id="user-form-title">{{ $editingId ? 'تعديل المستخدم' : 'مستخدم جديد' }}</h2>
                    <button type="button" class="ib" aria-label="إغلاق" x-on:click="leave()"><x-icon name="close" /></button>
                </div>
                <form wire:submit="save" id="user-form" data-dirty-guard novalidate>
                    <div class="mdl-b">
                        <x-field name="name" label="الاسم" required>
                            <input id="name" class="in" wire:model="name" maxlength="100" autocomplete="off" aria-describedby="name-error">
                        </x-field>
                        <x-phone name="phone" label="رقم الهاتف" required wire:model="phone" autocomplete="off" />
                        <div class="hint phone-hint">اسم الدخول ورقم واتساب الإشعارات.</div>
                        <x-field name="role" label="الدور" required>
                            <select id="role" class="in" wire:model.live="role" aria-describedby="role-error">
                                @foreach (UsersPage::ROLES as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field name="branch_id" label="الفرع التعريفي" :required="$role !== 'admin'">
                            <select id="branch_id" class="in" wire:model="branch_id" aria-describedby="branch_id-error">
                                <option value="">—</option>
                                @foreach ($this->branches() as $id => $branch)
                                    <option value="{{ $id }}">{{ $branch }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        @if ($role === 'employee')
                            <x-amount name="salary" label="الراتب الأساسي" zero wire:model="salary" />
                        @endif
                        <label class="check"><input type="checkbox" id="is_active" role="switch" wire:model="is_active" @disabled($editingId)> نشط</label>
                    </div>
                    <div class="mdl-f">
                        <button type="submit" class="btn" data-save data-once>حفظ</button>
                        <button type="button" class="btn o" x-on:click="leave()" data-cancel>إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    {{-- SET-01 #5 · the «تعطيل» window (BR-005), as in the prototype --}}
    @if ($disablingId)
        @php($disabling = \App\Models\User::find($disablingId))
        <div class="ov" data-disable-window x-data x-on:keydown.escape.window="$wire.closeDisable()" x-on:click.self="$wire.closeDisable()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="disable-title">
                <div class="mdl-h">
                    <h2 id="disable-title">تعطيل الحساب</h2>
                    <button type="button" class="ib" aria-label="إغلاق" wire:click="closeDisable"><x-icon name="close" /></button>
                </div>
                <form wire:submit="disable" novalidate>
                    <div class="mdl-b">
                        <p>تعطيل {{ $disabling->name }}؟ لن يستطيع تسجيل الدخول.</p>
                        @if ($openCount)
                            <p class="dx-count"><b>لديها {{ $openCount }} حجوزات مفتوحة</b></p>
                            <x-field name="handTo" label="نقل المتابعة إلى" required>
                                <select id="handTo" class="in" wire:model="handTo" aria-describedby="handTo-error">
                                    <option value="">اختاري…</option>
                                    @foreach ($this->handOverUsers() as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        @endif
                        @if ($teamCount)
                            <div class="banner w" data-team-warning><x-icon name="alert" /><span>{{ msg('W-801', ['الاسم' => $disabling->name, 'العدد' => $teamCount]) }}</span></div>
                        @endif
                    </div>
                    <div class="mdl-f">
                        <button type="submit" class="btn d" data-save data-once>تعطيل ونقل المتابعة</button>
                        <button type="button" class="btn o" wire:click="closeDisable" data-cancel>تراجع</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    {{-- No WhatsApp message carried the temporary password (not connected, or N-30 switched off): it shows here once and the
         manager passes it on herself (Zeina, 31-12-2026). Only «تم» and «×» close it, never a tap beside it. --}}
    @if ($issued)
        <div class="ov" data-issued-window>
            {{-- «نسخ كلمة المرور» says «تم النسخ» only when it was really copied, as «نسخ الرابط» does on the website (dania-site.js) --}}
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="issued-title" x-data="{
                copied: false,
                async copy() {
                    const text = this.$refs.password.textContent.trim();
                    try {
                        await navigator.clipboard.writeText(text);
                    } catch {
                        // an older browser, a page not opened over https, or a browser that refuses
                        const field = Object.assign(document.createElement('textarea'), { value: text, readOnly: true });
                        field.style.cssText = 'position:fixed;top:0;opacity:0';
                        this.$el.append(field);
                        field.select();
                        const done = document.execCommand('copy');
                        field.remove();
                        if (! done) return;
                    }
                    this.copied = true;
                    setTimeout(() => { this.copied = false }, 2000);
                },
            }">
                <div class="mdl-h">
                    <h2 id="issued-title">بيانات الدخول</h2>
                    <button type="button" class="ib" aria-label="إغلاق" wire:click="closeIssued"><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    <div class="banner w"><x-icon name="alert" /><span>لم تُرسل رسالة واتساب إلى {{ $issued['name'] }}. بيانات الدخول أدناه تُسلَّم يدوياً.</span></div>
                    <dl class="kv" style="margin:12px 0">
                        <dt>رقم الهاتف</dt><dd class="num" dir="ltr">{{ $issued['phone'] }}</dd>
                        <dt>كلمة المرور المؤقتة</dt><dd class="num" dir="ltr"><b x-ref="password" data-issued-password>{{ $issued['password'] }}</b></dd>
                    </dl>
                    <p class="small muted">تظهر كلمة المرور هنا مرة واحدة فقط، وسيُطلب تغييرها عند أول دخول.</p>
                </div>
                <div class="mdl-f">
                    <button type="button" class="btn" wire:click="closeIssued" data-done>تم</button>
                    <button type="button" class="btn o" data-copy x-on:click="copy()" x-text="copied ? 'تم النسخ' : 'نسخ كلمة المرور'">نسخ كلمة المرور</button>
                </div>
            </div>
        </div>
    @endif</div>
