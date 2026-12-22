<?php

/*
 * US-004 in a browser: SET-01 and SET-02 on a 360 px phone, C-001 on «إلغاء», C-801 on
 * «إعادة إرسال بيانات الدخول», and AUTH-03 after signing in with a temporary password.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->whatsapp = FakeWhatsApp::install();
});

it('US-004 AC-1 on a 360 px phone the manager adds a staff member: S-801 and the new card', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create(['name' => 'دانيا', 'branch_id' => $this->souq->id]));

    $page = visit('/settings/users')->resize(360, 740);

    $page->assertSee('المستخدمون')
        ->click('[data-new]')
        ->assertSee('مستخدم جديد')
        ->type('#name', 'رنا الخطيب')
        ->type('#phone', '0791112233')
        ->click('[data-user-form] [data-save]')
        ->assertSee(msg('S-801'))
        ->assertMissing('[data-user-form]')
        ->assertSeeIn('.only-mob', 'رنا الخطيب')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();

    expect(User::where('phone', '962791112233')->value('must_change_password'))->toBeTrue()
        ->and($this->whatsapp->sent)->toHaveCount(1);
});

it('US-004 SET-02 «إلغاء» with changes asks C-001; without changes it just closes', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]));

    $page = visit('/settings/users')->resize(1280, 800);

    $page->click('[data-new]')->click('[data-cancel]')->assertMissing('[data-user-form]');

    $page->click('[data-new]')
        ->type('#name', 'سارة')
        ->click('[data-cancel]')
        ->assertSee(msg('C-001'))
        ->click('متابعة التعديل')
        ->assertValue('#name', 'سارة')
        ->click('[data-cancel]')
        ->click('الخروج دون حفظ')
        ->assertMissing('[data-user-form]');

    expect(User::where('name', 'سارة')->exists())->toBeFalse();
});

it('US-004 SET-01 «⋮» then «إعادة إرسال بيانات الدخول» asks C-801 with the name, then S-802', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]));
    $u = User::factory()->role(Role::EM)->create(['name' => 'هبة العمري', 'branch_id' => $this->souq->id]);

    $page = visit('/settings/users')->resize(1280, 800);

    $page->click("tr [data-kebab=\"{$u->id}\"]")
        ->click("tr[data-row=\"{$u->id}\"] [data-resend]")
        ->assertSee(msg('C-801', ['الاسم' => 'هبة العمري']))
        ->click('إرسال')
        ->assertSee(msg('S-802'))
        ->assertMissing('[data-user-form]');

    expect($u->fresh()->must_change_password)->toBeTrue();
});

it('US-004 AUTH-03 after signing in with a temporary password: a new password first, then the home page', function () {
    User::factory()->role(Role::EM)->create(['phone' => '962791234567', 'must_change_password' => true, 'name' => 'سلمى', 'branch_id' => $this->souq->id]);

    $page = visit('/login')->resize(360, 740);
    $page->fill('#phone', '0791234567')->fill('#password', UserFactory::PASSWORD)->click('[data-save]')
        ->assertPathIs('/password/new')
        ->assertSee('أهلاً سلمى، اختاري كلمة مرور خاصة بك قبل المتابعة.')
        ->assertScript("document.querySelector('[data-save]').disabled", true);

    // it cannot be skipped
    $page->navigate('/customers')->assertPathIs('/password/new');

    $page->type('#password', 'abcdefgh')->type('#password_confirmation', 'abcdefgh')
        ->assertSee('قوة كلمة المرور: ضعيفة')
        ->click('[data-save]')
        ->assertSee(msg('E-953'));

    $page->clear('#password')->type('#password', 'Salma2027')->clear('#password_confirmation')->type('#password_confirmation', 'Salma2027')
        ->assertSee('قوة كلمة المرور: متوسطة') // 8+ with a letter and a digit; 12+ or a symbol scores higher
        ->click('[data-save]')
        ->assertPathIs('/today')
        ->assertSee(msg('S-952'))
        ->assertNoJavaScriptErrors();
});

it('US-004 AC-6 a staff member opening the users page by its address is refused', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]));

    visit('/settings/users')->assertSee(msg('E-903'))->assertDontSee('مستخدم جديد');
});
