{{-- AUTH-01 · تسجيل الدخول (US-001), as in the prototype: the brand panel and the form.
     «تذكرني» is ticked by default on a phone (narrower than 1024 px) and unticked on a computer.
     The last number is kept on this device only when «تذكرني» was ticked (saved after sign-in, see the layout). --}}
<div class="auth">
    <section class="auth-art">
        <div>
            <img src="{{ asset('img/logo.jpg') }}" alt="شعار دانيا بيبرس" width="96" height="96">
            <h1>دانيا بيبرس</h1>
            <p>تنظيم مناسباتك بلمسة تراثية أنيقة</p>
        </div>
    </section>

    <section class="auth-form">
        <div class="auth-box">
            <h2>تسجيل الدخول</h2>
            <p class="muted small auth-lead">أدخلي رقم هاتفك وكلمة المرور.</p>

            <form wire:submit="login" novalidate
                  x-data="{ show: false, offline: ! navigator.onLine }"
                  x-init="
                      const last = localStorage.getItem('dania.lastPhone');
                      if (last && ! $wire.phone) $wire.phone = last;
                      $wire.remember = window.matchMedia('(max-width:1023px)').matches;
                  "
                  x-on:online.window="offline = false" x-on:offline.window="offline = true">
                <div class="form-err" role="alert" @if (! $formError) hidden @endif>{{ $formError }}</div>

                <x-phone name="phone" label="رقم الهاتف" required wire:model="phone" autocomplete="username" />

                <x-field name="password" label="كلمة المرور" required>
                    <div class="pw">
                        <input id="password" class="in" wire:model="password" autocomplete="current-password" dir="ltr"
                               x-bind:type="show ? 'text' : 'password'" type="password" aria-describedby="password-error">
                        <button type="button" class="ib" aria-label="إظهار كلمة المرور" x-bind:aria-pressed="show"
                                x-on:click="show = ! show">
                            <x-icon name="eye" x-show="! show" />
                            <x-icon name="eyeoff" x-show="show" x-cloak />
                        </button>
                    </div>
                </x-field>

                <a href="{{ route('auth02') }}" class="small forgot" x-on:click="sessionStorage.setItem('dania.forgotPhone', $wire.phone)">نسيت كلمة المرور؟</a>

                <label class="check"><input type="checkbox" id="remember" wire:model="remember"> تذكرني على هذا الجهاز</label>

                <button type="submit" class="btn auth-go" data-save wire:loading.class="is-busy" wire:target="login"
                        x-bind:disabled="offline || ! ($wire.phone.trim() && $wire.password)">دخول</button>
            </form>
        </div>
    </section>
</div>
