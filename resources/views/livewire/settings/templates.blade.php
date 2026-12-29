{{-- SET-05 · قوالب الرسائل (US-012), as the prototype: the list (table on a computer, cards on a phone) and the template window.
     ask-template-text: the server asks C-804 when the text changed; «حفظ وإرسال للاعتماد» saves. --}}
@php($list = $this->listView())
<div x-on:ask-template-text.window="Dania.confirm({ code: 'C-804', title: 'حفظ القالب', then: () => $wire.save(true) })">
    <div class="ph"><h2>قوالب الرسائل</h2></div>

    <x-list :list="$list" placeholder="اسم القالب" empty-title="لا توجد قوالب.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="name" label="اسم القالب" />
                        <x-list.th :list="$list" key="code" label="رمز الإشعار" sortable />
                        <x-list.th :list="$list" key="recipient" label="المستلم" />
                        <x-list.th :list="$list" key="sent_when" label="متى يُرسل" />
                        <x-list.th :list="$list" key="approval_status" label="حالة الاعتماد" />
                        <x-list.th :list="$list" key="is_active" label="مفعّل" />
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $t)
                        <tr class="clk" data-row="{{ $t->code }}" wire:key="r{{ $t->id }}" wire:click="openTemplate({{ $t->id }})">
                            <td><b>{{ $t->name }}</b></td>
                            <td><span class="num" dir="ltr">{{ $t->code }}</span></td>
                            <td>{{ $t->recipient }}</td>
                            <td><span class="small">{{ $t->sent_when }}</span></td>
                            <td><span class="bd {{ $t->statusClass() }}">{{ $t->statusLabel() }}</span></td>
                            <td x-on:click.stop>@include('livewire.settings.templates-switch', ['t' => $t])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $t)
                <article class="card bcard clk" data-card="{{ $t->code }}" wire:key="c{{ $t->id }}" wire:click="openTemplate({{ $t->id }})">
                    <div class="row"><b>{{ $t->name }}</b><span class="grow"></span><span class="bd {{ $t->statusClass() }}">{{ $t->statusLabel() }}</span></div>
                    <div class="small"><span class="num" dir="ltr">{{ $t->code }}</span> · {{ $t->recipient }}</div>
                    <div class="small muted">{{ $t->canSwitchOff() ? ($t->is_active ? 'مفعّل' : 'موقوف') : 'دائماً' }}</div>
                </article>
            @endforeach
        </div>
    </x-list>

    {{-- the template window --}}
    @if ($open)
        <div class="ov sheet" data-template-form wire:key="tpl-{{ $open->id }}"
             x-data="{
                leave() {
                    if (document.querySelector('.ov.cf')) return;
                    if (! Dania.isDirty()) return $wire.closeTemplate();
                    Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.closeTemplate(); } });
                },
                {{-- a variable goes in where the cursor is --}}
                insert(v) {
                    const ta = this.$root.querySelector('#body');
                    const a = ta.selectionStart ?? ta.value.length, b = ta.selectionEnd ?? ta.value.length;
                    ta.value = ta.value.slice(0, a) + v + ta.value.slice(b);
                    ta.focus(); ta.selectionStart = ta.selectionEnd = a + v.length;
                    ta.dispatchEvent(new Event('input', { bubbles: true }));
                },
             }"
             x-on:keydown.escape.window="leave()" x-on:click.self="leave()">
            <div class="mdl wide" role="dialog" aria-modal="true" aria-labelledby="tpl-title">
                <div class="mdl-h">
                    <h2 id="tpl-title"><span dir="ltr">{{ $open->code }}</span> · {{ $open->name }}</h2>
                    <button type="button" class="ib" aria-label="إغلاق" x-on:click="leave()"><x-icon name="close" /></button>
                </div>
                <form wire:submit="save" id="template-form" data-dirty-guard novalidate>
                    <div class="mdl-b">
                        <p class="small muted">{{ $open->recipient }} · {{ $open->sent_when }}</p>
                        <div class="row" style="gap:6px;margin:8px 0">
                            <span class="bd {{ $open->statusClass() }}">{{ $open->statusLabel() }}</span>
                            @if ($open->approval_status === \App\Models\MessageTemplate::PENDING && $open->approved_body !== '' && $open->approved_body !== $open->body)
                                <span class="small muted">يُستخدم النص المعتمد السابق حتى يُعتمد الجديد.</span>
                            @endif
                        </div>
                        <x-field name="body" label="نص الرسالة" required>
                            <textarea id="body" class="in" rows="7" maxlength="{{ \App\Models\MessageTemplate::BODY_MAX }}" wire:model.live.debounce.300ms="body" aria-describedby="body-error"></textarea>
                            <div class="chips" style="margin-top:6px" data-vars>
                                @foreach ((array) $open->variables as $v)
                                    <button type="button" class="chip" data-var="{{ $v }}" x-on:click="insert(@js($v))">{{ $v }}</button>
                                @endforeach
                            </div>
                            <div class="hint">انقري متغيراً لإدراجه في مكان المؤشر.</div>
                        </x-field>
                        @if ($open->canSwitchOff())
                            <label class="check"><input type="checkbox" id="is_active" role="switch" wire:model="isActive"> مفعّل</label>
                        @endif
                        <div class="f"><div class="lbl">حالة الاعتماد</div><div>{{ $open->statusLabel() }}</div></div>
                        @if ($preview !== null)
                            <div class="f" data-preview><div class="lbl">معاينة ببيانات مثال</div><div class="wa-bubble" dir="rtl">{!! nl2br(e($preview)) !!}</div></div>
                        @endif
                    </div>
                    <div class="mdl-f">
                        <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
                        <button type="button" class="btn o" data-pv wire:click="showPreview">معاينة</button>
                        <button type="button" class="btn o" data-test @disabled($open->approval_status !== \App\Models\MessageTemplate::APPROVED) wire:click="sendTest" wire:loading.attr="disabled">إرسال تجربة لرقمي</button>
                        <button type="button" class="btn g" data-orig @disabled(trim($body) === $open->default_body) wire:click="restoreOriginal">استعادة النص الأصلي</button>
                        <button type="button" class="btn o" data-cancel x-on:click="leave()">إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
