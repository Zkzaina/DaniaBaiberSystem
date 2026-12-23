{{-- AUTH-03, as in the prototype: the brand panel and the form, with the strength meter.
     «first» (US-004): forced after a temporary password; it cannot be skipped, only «تسجيل الخروج».
     «change» (US-003): opened from AUTH-04; asks for the current password and has «إلغاء» back to AUTH-04. --}}
@php($change = $mode === \App\Livewire\Auth\NewPasswordPage::CHANGE)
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
            <h2>{{ $title }}</h2>
            {{-- the prototype's lead: a greeting after a temporary password; the rule after AUTH-02 (US-002) and from AUTH-04 (US-003) --}}
            @if ($change || $reset)
                <p class="muted small auth-lead">8 خانات على الأقل وفيها حرف ورقم.</p>
            @else
                <p class="muted small auth-lead">أهلاً {{ auth()->user()->name }}، اختاري كلمة مرور خاصة بك قبل المتابعة.</p>
            @endif

            <form wire:submit="save" novalidate
                  x-data="{
                      show0: false, show1: false, show2: false, offline: ! navigator.onLine,
                      get score() {
                          const s = $wire.password || '';
                          return (s.length >= 8) + (/[a-zA-Z\u0600-\u06FF]/.test(s) && /\d/.test(s)) + (s.length >= 12) + (/[^a-zA-Z0-9\u0600-\u06FF]/.test(s));
                      },
                  }"
                  x-on:online.window="offline = false" x-on:offline.window="offline = true">
                @if ($change)
                    <x-field name="current_password" label="كلمة المرور الحالية" required>
                        <div class="pw">
                            <input id="current_password" class="in" wire:model="current_password" autocomplete="current-password" dir="ltr"
                                   x-bind:type="show0 ? 'text' : 'password'" type="password" aria-describedby="current_password-error">
                            <button type="button" class="ib" aria-label="إظهار كلمة المرور" x-bind:aria-pressed="show0" x-on:click="show0 = ! show0">
                                <x-icon name="eye" x-show="! show0" />
                                <x-icon name="eyeoff" x-show="show0" x-cloak />
                            </button>
                        </div>
                    </x-field>
                @endif

                <x-field name="password" label="كلمة المرور الجديدة" required>
                    <div class="pw">
                        <input id="password" class="in" wire:model="password" autocomplete="new-password" dir="ltr"
                               x-bind:type="show1 ? 'text' : 'password'" type="password" aria-describedby="password-error pw-strength">
                        <button type="button" class="ib" aria-label="إظهار كلمة المرور" x-bind:aria-pressed="show1" x-on:click="show1 = ! show1">
                            <x-icon name="eye" x-show="! show1" />
                            <x-icon name="eyeoff" x-show="show1" x-cloak />
                        </button>
                    </div>
                </x-field>
                <div class="meter" aria-hidden="true"><i x-bind:style="`width:${score * 25}%;background:${['#d0313b','#d0313b','#c98a1b','#2f6b2f','#2f6b2f'][score]}`"></i></div>
                <div class="hint pw-str" id="pw-strength" x-text="'قوة كلمة المرور: ' + ['ضعيفة','ضعيفة','متوسطة','جيدة','قوية'][score]">قوة كلمة المرور</div>

                <x-field name="password_confirmation" label="تأكيد كلمة المرور" required>
                    <div class="pw">
                        <input id="password_confirmation" class="in" wire:model="password_confirmation" autocomplete="new-password" dir="ltr"
                               x-bind:type="show2 ? 'text' : 'password'" type="password" aria-describedby="password_confirmation-error">
                        <button type="button" class="ib" aria-label="إظهار كلمة المرور" x-bind:aria-pressed="show2" x-on:click="show2 = ! show2">
                            <x-icon name="eye" x-show="! show2" />
                            <x-icon name="eyeoff" x-show="show2" x-cloak />
                        </button>
                    </div>
                </x-field>

                <button type="submit" class="btn auth-go" data-save wire:loading.class="is-busy" wire:target="save"
                        x-bind:disabled="offline || ! ($wire.password && $wire.password_confirmation{{ $change ? ' && $wire.current_password' : '' }})">حفظ كلمة المرور</button>
            </form>

            @if ($change)
                <a href="{{ route('auth04') }}" class="btn o auth-out" data-cancel>إلغاء</a>
            @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn g auth-out" data-logout>تسجيل الخروج</button>
                </form>
            @endif
        </div>
    </section>
</div>
