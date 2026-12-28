{{-- AUTH-04 · حسابي (US-003), as in the prototype: photo or first letter with the name, phone, role and branch
     to read only, the profile photo field, «إشعارات المتصفح», then «تغيير كلمة المرور», «تثبيت التطبيق على الهاتف»
     and «تسجيل الخروج من كل الأجهزة». --}}
@php($avatar = $user->avatarUrl())
<div x-data="daniaAccount(@js($pushKey), @js($pushOn))"
     x-on:dania-avatar.window="document.querySelectorAll('[data-av]').forEach(el => {
         el.innerHTML = '';
         if ($event.detail.url) { const i = document.createElement('img'); i.src = $event.detail.url; i.alt = ''; el.appendChild(i); }
         else { el.textContent = $event.detail.initial; }
     })">
    @assets
        <script src="{{ asset('js/dania-account.js') }}?v={{ filemtime(public_path('js/dania-account.js')) }}"></script>
    @endassets

    <div class="card acct">
        <div class="row acct-who">
            <div class="av acct-av" data-av>@if ($avatar)<img src="{{ $avatar }}" alt="">@else{{ $user->initial() }}@endif</div>
            <div class="grow">
                <h2 class="ruqaa">{{ $user->name }}</h2>
                <div class="muted small">تعديل هذه البيانات من «المستخدمون» لدى المديرة.</div>
            </div>
        </div>
        <div class="sep"></div>
        <dl class="kv" data-details>
            <dt>رقم الهاتف</dt><dd class="num" dir="ltr">{{ \App\Support\Phone::format($user->phone) }}</dd>
            <dt>الدور</dt><dd>{{ $user->role->label() }}</dd>
            <dt>الفرع التعريفي</dt><dd>{{ $user->branch?->name ?? '—' }}</dd>
        </dl>
        <div class="sep"></div>

        <x-photos field="avatar" label="الصورة الشخصية" :items="$this->photoItems('avatar')" :max="1" />

        <label class="check" wire:ignore><input type="checkbox" id="push" data-push x-bind:checked="on" x-bind:disabled="busy || ! canPush" x-on:change="toggle($event.target)"> إشعارات المتصفح</label>

        <div class="sep"></div>
        <div class="bar">
            <a href="{{ route('auth03change') }}" class="btn" data-change-password><x-icon name="lock" /> تغيير كلمة المرور</a>
            <button type="button" class="btn o" data-install x-show="! installed" x-on:click="install()"><x-icon name="dl" /> تثبيت التطبيق على الهاتف</button>
            <button type="button" class="btn g" data-sign-out-all
                    x-on:click="Dania.confirm({ code: 'C-950', title: 'تسجيل الخروج', danger: true, then: () => $wire.signOutEverywhere() })">
                <x-icon name="out" /> تسجيل الخروج من كل الأجهزة</button>
        </div>
    </div>

    {{-- the way to add it by hand, where the browser has no install window of its own (A-05) --}}
    <template x-if="guide">
        <div class="ov sheet" data-install-guide x-on:click.self="guide = false" x-on:keydown.escape.window="guide = false">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="inst-title">
                <div class="mdl-h">
                    <h2 id="inst-title">تثبيت التطبيق على الهاتف</h2>
                    <button type="button" class="ib" aria-label="إغلاق" x-on:click="guide = false"><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    <ol style="line-height:2.2;padding-inline-start:20px;margin:0">
                        <li>افتحي النظام من متصفح الهاتف (Safari على iPhone أو Chrome على Android).</li>
                        <li>اضغطي زر المشاركة أو القائمة ⋮.</li>
                        <li>اختاري «إضافة إلى الشاشة الرئيسية».</li>
                    </ol>
                </div>
                <div class="mdl-f"><button type="button" class="btn o" data-guide-done x-init="$el.focus()" x-on:click="guide = false">تم</button></div>
            </div>
        </div>
    </template>
</div>
