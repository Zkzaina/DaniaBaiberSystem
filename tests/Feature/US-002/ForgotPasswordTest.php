<?php

/*
 * US-002 · AUTH-02 «نسيت كلمة المرور» then AUTH-03 on the server: N-31 by WhatsApp (fake), the same answer
 * for a registered and an unregistered number, 10-minute codes (E-957), 3 sends an hour (E-956),
 * 5 wrong tries (E-955), «إعادة الإرسال» after 60 s, and the forced new password.
 * AC-6 (temporary password) moved to US-004 and is tested there.
 */

use App\Enums\Role;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\NewPasswordPage;
use App\Messaging\Messenger;
use App\Models\AuditLog;
use App\Models\Message;
use App\Models\OtpCode;
use App\Models\User;
use App\Support\PasswordReset;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->whatsapp = FakeWhatsApp::install();
    $this->user = User::factory()->role(Role::EM)->create(['phone' => '962791234567', 'name' => 'سلمى']);
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function forgot(string $phone = '0791234567')
{
    return Livewire::test(ForgotPasswordPage::class)->set('phone', $phone)->call('sendCode');
}

/** «إعادة الإرسال» is enabled 60 s after the last send. */
function afterResendWait($page)
{
    test()->travel(61)->seconds();

    return $page->call('resend');
}

/* ---------- AC-1 ---------- */

it('US-002 AC-1 an active user gets N-31 and step 2 opens with S-951', function () use ($toast) {
    forgot()
        ->assertHasNoErrors()
        ->assertSet('step', 2)
        ->assertDispatched('dania-toast', $toast('S-951'))
        ->assertSee('أدخلي رمز التحقق')
        ->assertSee('079 123 4567');

    $code = $this->whatsapp->lastCode();
    expect($this->whatsapp->sent)->toHaveCount(1)
        ->and($this->whatsapp->sent[0]['phone'])->toBe('962791234567')
        ->and($this->whatsapp->sent[0]['text'])->toBe(Messenger::text('N-31', ['الرمز' => $code]))
        ->and($code)->toMatch('/^\d{6}$/');

    // the code is stored hashed only, and the message log masks it
    $otp = OtpCode::sole();
    expect($otp->code_hash)->not->toBe($code)->and(Hash::check($code, $otp->code_hash))->toBeTrue()
        ->and(Message::sole()->body)->toBe('رمز التحقق لنظام دانيا بيبرس: ••••••••. صالح 10 دقائق. لا تشاركه مع أحد.')
        ->and(AuditLog::where('action', 'otp_request')->where('entity_id', $this->user->id)->exists())->toBeTrue();
});

it('US-002 AC-1 an unregistered number gets the same screen and message, and nothing is sent', function () use ($toast) {
    $known = forgot('0791234567');
    $unknown = forgot('0799999999');

    $unknown->assertHasNoErrors()->assertSet('step', 2)->assertDispatched('dania-toast', $toast('S-951'))->assertSee('أدخلي رمز التحقق');
    $strip = fn (string $html) => preg_replace(['/wire:(id|snapshot|effects|key)="[^"]*"/', '/079 \d{3} \d{4}/'], '', $html);
    expect($strip($unknown->html()))->toBe($strip($known->html()))
        ->and($this->whatsapp->sent)->toHaveCount(1)
        ->and(OtpCode::count())->toBe(1);
});

it('US-002 AC-1 the N-31 text is the FSD text', function () {
    expect(trans('notifications.N-31', [], 'ar'))->toBe('رمز التحقق لنظام دانيا بيبرس: {الرمز}. صالح 10 دقائق. لا تشاركه مع أحد.')
        ->and(msg('S-951'))->toBe('إن كان الرقم مسجلاً، فسيصلك رمز التحقق على واتساب.');
});

/* ---------- AC-2 ---------- */

it('US-002 AC-2 a code requested 11 minutes earlier shows E-957 and the password is not changed', function () {
    $page = forgot();
    $code = $this->whatsapp->lastCode();

    $this->travel(11)->minutes();
    $page->set('code', $code)->call('verify')
        ->assertSet('formError', msg('E-957'))
        ->assertSee(msg('E-957'))
        ->assertNoRedirect();

    $this->assertGuest();
    expect(Hash::check(UserFactory::PASSWORD, $this->user->fresh()->password))->toBeTrue();
});

it('US-002 AC-2 the code still works at 9 minutes', function () {
    $page = forgot();
    $this->travel(9)->minutes();

    $page->set('code', $this->whatsapp->lastCode())->call('verify')->assertRedirect(route('auth03'));
    $this->assertAuthenticatedAs($this->user);
});

/* ---------- AC-3 ---------- */

it('US-002 AC-3 a fourth send in the same hour shows E-956 and sends nothing', function () {
    $page = forgot();
    afterResendWait($page);
    afterResendWait($page)->assertSet('formError', null);
    expect($this->whatsapp->sent)->toHaveCount(3);

    afterResendWait($page)->assertSet('formError', msg('E-956'))->assertSee(msg('E-956'));
    expect($this->whatsapp->sent)->toHaveCount(3);

    // from step 1 as well, and only for this number
    forgot()->assertSet('step', 1)->assertSee(msg('E-956'));
    User::factory()->create(['phone' => '962797777777']);
    forgot('0797777777')->assertSet('step', 2);

    // an hour later it is allowed again
    $this->travel(61)->minutes();
    forgot()->assertSet('step', 2);
    expect($this->whatsapp->sent)->toHaveCount(5);
});

it('US-002 AC-3 an unregistered number is limited the same way', function () {
    foreach (range(1, 3) as $i) {
        forgot('0799999999')->assertSet('step', 2);
    }
    forgot('0799999999')->assertSet('step', 1)->assertSee(msg('E-956'));
});

it('US-002 AC-3 «إعادة الإرسال» waits 60 seconds and cancels the old code', function () use ($toast) {
    $page = forgot();
    $old = $this->whatsapp->lastCode();

    $this->travel(30)->seconds();
    $page->call('resend');
    expect($this->whatsapp->sent)->toHaveCount(1); // too early: nothing happens
    expect($page->html())->toContain('إعادة الإرسال');

    $this->travel(31)->seconds();
    $page->call('resend')->assertDispatched('dania-toast', $toast('S-951'));
    $new = $this->whatsapp->lastCode();
    expect($this->whatsapp->sent)->toHaveCount(2)->and(OtpCode::sole()->sent_count)->toBe(2);

    if ($old !== $new) {
        $page->set('code', $old)->call('verify')->assertSet('formError', msg('E-955'));
    }
    $page->set('code', $new)->call('verify')->assertRedirect(route('auth03'));
});

/* ---------- AC-4 ---------- */

it('US-002 AC-4 a deactivated account gets no N-31, and the screen does not say so', function () use ($toast) {
    $this->user->update(['is_active' => false]);

    forgot()->assertSet('step', 2)->assertDispatched('dania-toast', $toast('S-951'));
    expect($this->whatsapp->sent)->toBe([])->and(OtpCode::count())->toBe(0);
});

it('US-002 AC-4 a code sent before the account was deactivated no longer works', function () {
    $page = forgot();
    $this->user->update(['is_active' => false]);

    $page->set('code', $this->whatsapp->lastCode())->call('verify')->assertSet('formError', msg('E-955'));
    $this->assertGuest();
});

/* ---------- AC-5 ---------- */

it('US-002 AC-5 a valid code opens AUTH-03, where «abcdefgh» shows E-953 and the page stays', function () {
    forgot()->set('code', $this->whatsapp->lastCode())->call('verify')->assertRedirect(route('auth03'));
    $this->assertAuthenticatedAs($this->user);

    Livewire::test(NewPasswordPage::class)
        ->assertSee('8 خانات على الأقل وفيها حرف ورقم.')
        ->set('password', 'abcdefgh')->set('password_confirmation', 'abcdefgh')->call('save')
        ->assertHasErrors(['password'])->assertSee(msg('E-953'))->assertNoRedirect();

    // AUTH-03 cannot be skipped
    $this->get('/today')->assertRedirect(route('auth03'));
    $this->get('/password/new')->assertOk();
    expect(Hash::check(UserFactory::PASSWORD, $this->user->fresh()->password))->toBeTrue();
});

it('US-002 AUTH-03 after a code: E-959, the old password refused (E-953), then S-952 and home, other sessions ended', function () {
    DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time()]);
    forgot()->set('code', $this->whatsapp->lastCode())->call('verify');

    $page = fn () => Livewire::test(NewPasswordPage::class);
    $page()->set('password', 'Salma2027')->set('password_confirmation', 'Salma2028')->call('save')
        ->assertHasErrors(['password_confirmation'])->assertSee(msg('E-959'));
    $page()->set('password', UserFactory::PASSWORD)->set('password_confirmation', UserFactory::PASSWORD)->call('save')
        ->assertHasErrors(['password'])->assertSee(msg('E-953'));
    $page()->set('password', 'Salma2027')->set('password_confirmation', 'Salma2027')->call('save')
        ->assertHasNoErrors()->assertRedirect(route('dsh02'));

    expect(Hash::check('Salma2027', $this->user->fresh()->password))->toBeTrue()
        ->and(session(PasswordReset::SESSION_KEY))->toBeNull()
        ->and(session('toast'))->toBe(['text' => msg('S-952'), 'kind' => 's'])
        ->and(DB::table('sessions')->where('id', 'other-device')->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'otp_ok')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'password')->where('entity_id', $this->user->id)->exists())->toBeTrue();

    $this->get('/today')->assertOk();
});

/* ---------- E-955 and field rules ---------- */

it('US-002 a wrong code shows E-955; the fifth wrong try cancels the code', function () {
    $page = forgot();
    $code = $this->whatsapp->lastCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $i) {
        $page->set('code', $wrong)->call('verify')->assertSet('formError', msg('E-955'))->assertSet('code', '');
    }
    expect(OtpCode::count())->toBe(0)
        ->and(AuditLog::where('action', 'otp_failed')->count())->toBe(5);

    $page->set('code', $code)->call('verify')->assertSet('formError', msg('E-955'));
    $this->assertGuest();
});

it('US-002 field rules: E-001 and E-002 for the number, E-001 and E-955 for the code', function () {
    Livewire::test(ForgotPasswordPage::class)->call('sendCode')->assertHasErrors(['phone'])->assertSee(msg('E-001'));
    Livewire::test(ForgotPasswordPage::class)->set('phone', '12345')->call('sendCode')->assertHasErrors(['phone'])->assertSee(msg('E-002'));

    $page = forgot();
    $page->set('code', '')->call('verify')->assertHasErrors(['code'])->assertSee(msg('E-001'));
    $page->set('code', '12ab')->call('verify')->assertHasErrors(['code'])->assertSee(msg('E-955'));
    expect($this->whatsapp->sent)->toHaveCount(1);
});

it('US-002 messages are the FSD texts', function () {
    expect(msg('E-955'))->toBe('رمز التحقق غير صحيح.')
        ->and(msg('E-956'))->toBe('طلبت الرمز مرات كثيرة. حاول بعد ساعة.')
        ->and(msg('E-957'))->toBe('انتهت صلاحية الرمز. اطلب رمزاً جديداً.');
});

it('US-002 every role can reset its password', function (Role $role) {
    $u = User::factory()->role($role)->create(['phone' => '962790001111']);

    forgot('0790001111')->set('code', $this->whatsapp->lastCode())->call('verify')->assertRedirect(route('auth03'));
    $this->assertAuthenticatedAs($u);
})->with([Role::SA, Role::AD, Role::EM, Role::WH]);

it('US-002 AUTH-02 is for signed-out users; «نسيت كلمة المرور؟» on AUTH-01 opens it', function () {
    $this->get('/login')->assertSee('href="'.route('auth02').'"', false);
    $this->get('/password/forgot')->assertOk()->assertSee('نسيت كلمة المرور')->assertSee('رجوع لتسجيل الدخول');

    $this->actingAs($this->user)->get('/password/forgot')->assertRedirect();
});
