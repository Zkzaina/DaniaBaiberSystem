{{-- AUTH-02 · نسيت كلمة المرور (US-002), as in the prototype: the brand panel and a form in two steps. --}}
<div class="auth">
    <section class="auth-art">
        <div>
            <img src="{{ asset('img/logo.jpg') }}" alt="شعار دانيا بيبرس" width="96" height="96">
            <h1>دانيا بيبرس</h1>
            <p>تنظيم مناسباتك بلمسة تراثية أنيقة</p>
        </div>
    </section>

    <section class="auth-form">
        <div class="auth-box" x-data="{ offline: ! navigator.onLine }"
             x-on:online.window="offline = false" x-on:offline.window="offline = true">
            @if ($step === 1)
                <h2>نسيت كلمة المرور</h2>
                <p class="muted small auth-lead">أدخلي رقم هاتفك وسنرسل رمز تحقق على واتساب.</p>

                {{-- the number typed on AUTH-01 is passed in this tab's storage, never in the address --}}
                <form wire:submit="sendCode" novalidate data-step="1"
                      x-init="const p = sessionStorage.getItem('dania.forgotPhone'); if (p && ! $wire.phone) $wire.phone = p; sessionStorage.removeItem('dania.forgotPhone')">
                    <div class="form-err" role="alert" @if (! $formError) hidden @endif>{{ $formError }}</div>

                    <x-phone name="phone" label="رقم الهاتف" required wire:model="phone" autocomplete="username" />

                    <button type="submit" class="btn auth-go" data-save wire:loading.class="is-busy" wire:target="sendCode"
                            x-bind:disabled="offline || ! $wire.phone.trim()">إرسال الرمز</button>
                </form>
            @else
                <h2>أدخلي رمز التحقق</h2>
                <p class="muted small auth-lead">أرسلنا رمزاً من 6 أرقام على واتساب إلى <span class="num" dir="ltr">{{ \App\Support\Phone::format($sentTo) }}</span>.</p>

                <form wire:submit="verify" novalidate data-step="2">
                    <div class="form-err" role="alert" @if (! $formError) hidden @endif>{{ $formError }}</div>

                    <x-field name="code" label="رمز التحقق" required>
                        <input id="code" class="in otp num" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" dir="ltr"
                               aria-describedby="code-error" x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 6); $wire.code = $el.value">
                    </x-field>

                    <button type="submit" class="btn auth-go" data-save wire:loading.class="is-busy" wire:target="verify"
                            x-bind:disabled="offline || $wire.code.length !== 6">تحقق</button>

                    <p class="small muted otp-help">لم يصلك الرمز؟ تواصل مع المديرة لإعادة إرسال بيانات الدخول.</p>

                    {{-- «إعادة الإرسال» with its countdown, enabled 60 s after the last send --}}
                    <button type="button" class="btn o auth-go" data-resend wire:key="resend-{{ $sentAt }}" wire:click="resend"
                            x-data="{ left: {{ $this->resendIn() }} }"
                            x-init="const t = setInterval(() => { left = Math.max(0, left - 1); if (! left) clearInterval(t) }, 1000)"
                            x-bind:disabled="offline || left > 0"
                            x-text="left > 0 ? 'إعادة الإرسال (' + left + ')' : 'إعادة الإرسال'">إعادة الإرسال</button>
                </form>
            @endif

            <p class="auth-back"><a href="{{ route('login') }}" class="small" data-back-login>رجوع لتسجيل الدخول</a></p>
        </div>
    </section>
</div>
