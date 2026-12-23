<?php

/*
 * US-003 in a browser on a 360 px phone: «حسابي» from the avatar menu, «تغيير كلمة المرور» with «إلغاء»
 * and a real change, and «تسجيل الخروج من كل الأجهزة» with C-950.
 * The photo upload is tested on the server (tests/Feature/US-003): the Pest browser server does not accept
 * file uploads yet (see tests/Browser/EN-01/PhotosTest.php). AC-4 and AC-5 are manual QA.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->user = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'phone' => '962791234567', 'branch_id' => $this->souq->id]);
});

it('US-003 AUTH-04 opens from the avatar menu and fits a 360 px phone', function () {
    $this->actingAs($this->user);

    $page = visit('/today')->resize(360, 740);

    $page->click('[data-avatar]')
        ->click('[data-avatar-menu] a[href$="/account"]')
        ->assertPathIs('/account')
        ->assertSee('سارة')
        ->assertSeeIn('[data-details]', '079 123 4567')
        ->assertSeeIn('[data-details]', 'الموظفة')
        ->assertSeeIn('[data-details]', 'فرع السوق')
        ->assertSee('الصورة الشخصية')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});

it('US-003 AC-1 «تغيير كلمة المرور» opens AUTH-03; «إلغاء» goes back; a weak password shows E-953; a good one is saved', function () {
    $this->actingAs($this->user);

    $page = visit('/account')->resize(360, 740);

    $page->click('[data-change-password]')
        ->assertPathIs('/account/password')
        ->assertSee('كلمة المرور الحالية')
        ->click('[data-cancel]')
        ->assertPathIs('/account');

    $page->click('[data-change-password]')
        ->assertScript("document.querySelector('[data-save]').disabled", true)
        ->type('#current_password', UserFactory::PASSWORD)
        ->type('#password', 'abcdefgh')->type('#password_confirmation', 'abcdefgh')
        ->click('[data-save]')
        ->assertSee(msg('E-953'));

    $page->clear('#password')->type('#password', 'Salma2027')
        ->clear('#password_confirmation')->type('#password_confirmation', 'Salma2027')
        ->click('[data-save]')
        ->assertPathIs('/today')
        ->assertSee(msg('S-952'))
        ->assertNoJavaScriptErrors();

    expect(Hash::check('Salma2027', $this->user->fresh()->password))->toBeTrue();
});

it('US-003 AC-2 «تسجيل الخروج من كل الأجهزة» asks C-950; «تراجع» stays, «خروج من الكل» opens AUTH-01', function () {
    $this->actingAs($this->user);

    $page = visit('/account')->resize(360, 740);

    $page->click('[data-sign-out-all]')
        ->assertSee(msg('C-950'))
        ->click('تراجع')
        ->assertPathIs('/account');

    $page->click('[data-sign-out-all]')
        ->click('خروج من الكل')
        ->assertPathIs('/login')
        ->assertDontSee(msg('E-902')) // the user's own choice on this device
        ->assertNoJavaScriptErrors();

    $page->navigate('/account')->assertPathIs('/login');
});
