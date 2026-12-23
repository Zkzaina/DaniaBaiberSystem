<?php

/*
 * US-001 browser tests: AUTH-01 as the user sees it (FSD AUTH-01 fields, buttons and states).
 */

use App\Enums\Role;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    User::factory()->role(Role::AD)->create(['phone' => '962791234567']);
});

it('US-001 AC-1 a manager signs in on a phone and lands on DSH-01', function () {
    $page = visit('/login');

    $page->resize(360, 740)
        ->assertSee('تسجيل الدخول')
        ->assertVisible('.auth-art img')
        ->assertDisabled('[data-save]')
        ->fill('#phone', '0791234567')
        ->fill('#password', UserFactory::PASSWORD)
        ->assertEnabled('[data-save]')
        ->click('[data-save]')
        ->assertPathIs('/dashboard')
        ->assertSee('لوحة التحكم')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});

it('US-001 a wrong password shows E-951 above the fields', function () {
    $page = visit('/login');

    $page->fill('#phone', '0791234567')
        ->fill('#password', 'wrong-password')
        ->click('[data-save]')
        ->assertSee('رقم الهاتف أو كلمة المرور غير صحيحة.')
        ->assertPathIs('/login');
});

it('US-001 «تذكرني» is ticked on a phone and unticked on a computer', function () {
    $page = visit('/login');

    $page->resize(1280, 800)->refresh()->assertNotChecked('#remember');
    $page->resize(360, 740)->refresh()->assertChecked('#remember');
});

it('US-001 the last number comes back on this device only when «تذكرني» was ticked', function () {
    $page = visit('/login');

    $page->resize(360, 740)->refresh()
        ->fill('#phone', '0791234567')
        ->fill('#password', UserFactory::PASSWORD)
        ->click('[data-save]')
        ->assertPathIs('/dashboard')
        ->assertScript("localStorage.getItem('dania.lastPhone')", '079 123 4567');
});

it('US-001 the eye button shows and hides the password', function () {
    $page = visit('/login');

    $page->fill('#password', 'secret12')
        ->assertAttribute('#password', 'type', 'password')
        ->click('.pw .ib')
        ->assertAttribute('#password', 'type', 'text')
        ->click('.pw .ib')
        ->assertAttribute('#password', 'type', 'password');
});

it('US-001 without internet W-901 shows and «دخول» is disabled', function () {
    $page = visit('/login');

    $page->fill('#phone', '0791234567')
        ->fill('#password', UserFactory::PASSWORD)
        ->assertEnabled('[data-save]')
        ->script("window.dispatchEvent(new Event('offline'))");

    $page->assertSee('لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.')
        ->assertDisabled('[data-save]');

    $page->script("window.dispatchEvent(new Event('online'))");
    $page->assertEnabled('[data-save]');
});

it('US-001 «نسيت كلمة المرور؟» opens AUTH-02', function () {
    $page = visit('/login');

    $page->click('نسيت كلمة المرور؟')
        ->assertPathIs('/password/forgot')
        ->assertSee('نسيت كلمة المرور'); // built by US-002
});
