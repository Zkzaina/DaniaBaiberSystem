<?php

/*
 * US-002 in a browser on a 360 px phone: «نسيت كلمة المرور؟» from AUTH-01 with the number carried over,
 * «إرسال الرمز», the code step with the «إعادة الإرسال» countdown, «تحقق», then AUTH-03 and the home page.
 */

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    $this->whatsapp = FakeWhatsApp::install();
});

it('US-002 AC-1 and AC-5 on a phone: send the code, verify it, then choose a new password', function () {
    User::factory()->role(Role::EM)->create(['phone' => '962791234567', 'name' => 'سلمى']);

    $page = visit('/login')->resize(360, 740);

    $page->type('#phone', '0791234567')
        ->click('نسيت كلمة المرور؟')
        ->assertPathIs('/password/forgot')
        ->assertSee('أدخلي رقم هاتفك وسنرسل رمز تحقق على واتساب.')
        ->assertValue('#phone', '079 123 4567') // carried over, shown as CMP-08
        ->click('[data-save]')
        ->assertSee(msg('S-951'))
        ->assertSee('أدخلي رمز التحقق')
        ->assertSee('لم يصلك الرمز؟ تواصل مع المديرة لإعادة إرسال بيانات الدخول.')
        ->assertSeeIn('[data-resend]', 'إعادة الإرسال (')
        ->assertScript("document.querySelector('[data-resend]').disabled", true)
        ->assertScript("document.querySelector('[data-save]').disabled", true)
        ->assertScript('document.documentElement.scrollWidth <= 360', true);

    $page->type('#code', '12a')
        ->assertValue('#code', '12')
        ->clear('#code')
        ->type('#code', $this->whatsapp->lastCode())
        ->click('[data-save]')
        ->assertPathIs('/password/new')
        ->assertSee('8 خانات على الأقل وفيها حرف ورقم.')
        ->type('#password', 'abcdefgh')->type('#password_confirmation', 'abcdefgh')
        ->click('[data-save]')
        ->assertSee(msg('E-953'))
        ->assertPathIs('/password/new');

    $page->clear('#password')->type('#password', 'Salma2027')->clear('#password_confirmation')->type('#password_confirmation', 'Salma2027')
        ->click('[data-save]')
        ->assertPathIs('/today')
        ->assertSee(msg('S-952'))
        ->assertNoJavaScriptErrors();
});

it('US-002 AC-2 a wrong code shows E-955 above the field and the user stays on the code step', function () {
    User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    $page = visit('/password/forgot')->resize(360, 740);
    $page->type('#phone', '0791234567')->click('[data-save]')->assertSee('أدخلي رمز التحقق');

    $wrong = $this->whatsapp->lastCode() === '000000' ? '111111' : '000000';
    $page->type('#code', $wrong)->click('[data-save]')
        ->assertSeeIn('.form-err', msg('E-955'))
        ->assertPathIs('/password/forgot')
        ->click('رجوع لتسجيل الدخول')
        ->assertPathIs('/login');
});

it('US-002 AC-1 an unregistered number shows the same code step', function () {
    visit('/password/forgot')->resize(360, 740)
        ->type('#phone', '0799999999')->click('[data-save]')
        ->assertSee(msg('S-951'))
        ->assertSee('أدخلي رمز التحقق');

    expect($this->whatsapp->sent)->toBe([]);
});
