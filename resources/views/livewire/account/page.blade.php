{{-- AUTH-04 · حسابي (US-003), as in the prototype: photo or first letter with the name, phone, role and branch
     to read only, the profile photo field, then «تغيير كلمة المرور» and «تسجيل الخروج من كل الأجهزة». --}}
@php($avatar = $user->avatarUrl())
<div x-data
     x-on:dania-avatar.window="document.querySelectorAll('[data-av]').forEach(el => {
         el.innerHTML = '';
         if ($event.detail.url) { const i = document.createElement('img'); i.src = $event.detail.url; i.alt = ''; el.appendChild(i); }
         else { el.textContent = $event.detail.initial; }
     })">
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

        <div class="sep"></div>
        <div class="bar">
            <a href="{{ route('auth03change') }}" class="btn" data-change-password><x-icon name="lock" /> تغيير كلمة المرور</a>
            <button type="button" class="btn g" data-sign-out-all
                    x-on:click="Dania.confirm({ code: 'C-950', title: 'تسجيل الخروج', danger: true, then: () => $wire.signOutEverywhere() })">
                <x-icon name="out" /> تسجيل الخروج من كل الأجهزة</button>
        </div>
    </div>
</div>
