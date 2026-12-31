<?php

/*
 * US-001 · Sign in with phone number and password (AUTH-01, FSD §7.1).
 * The screen in a real browser (remember-me default, last number, offline, show password) is in
 * tests/Browser/US-001/SignInTest.php.
 */

use App\Enums\Role;
use App\Livewire\Auth\SignInPage;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
use App\Support\SignIn;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** The phone as the user types it: 0791234567 for 962791234567. */
function typed(User $u): string
{
    return '0'.substr($u->phone, 3);
}

function signIn(string $phone, string $password, bool $remember = false)
{
    return Livewire::test(SignInPage::class)
        ->set('phone', $phone)
        ->set('password', $password)
        ->set('remember', $remember)
        ->call('login');
}

/* ---------- AC-1 ---------- */

dataset('homes', [
    'manager (AD) → DSH-01' => [Role::AD, '/dashboard', 'لوحة التحكم'],
    'staff (EM) → DSH-02' => [Role::EM, '/today', 'يومي'],
    'warehouse (WH) → WH-01' => [Role::WH, '/warehouse', 'مهامي'],
    'system admin (SA) → DSH-01' => [Role::SA, '/dashboard', 'لوحة التحكم'],
]);

it('US-001 AC-1 each role signs in and lands on its home page', function (Role $role, string $home, string $title) {
    $user = User::factory()->role($role)->create();

    signIn(typed($user), UserFactory::PASSWORD)->assertHasNoErrors()->assertRedirect($home);

    $this->assertAuthenticatedAs($user);
    $page = $this->get($home)->assertOk()->assertSee($title);
    if (! in_array($home, ['/today', '/dashboard', '/warehouse'], true)) { // built screens: DSH-02 (US-063), DSH-01 (US-062), WH-01 (US-055)
        $page->assertSee('قيد البناء');
    }
    expect($user->fresh()->last_login_at)->not->toBeNull();
})->with('homes');

it('US-001 AC-1 each home page refuses the other roles', function (Role $role, string $home) {
    foreach (Role::cases() as $other) {
        // US-088 menus: AD and SA also open «الملخص اليومي» (DSH-02); SA also opens «مهامي» (WH-01).
        $allowed = $other === $role
            || ($home === '/dashboard' && in_array($other, [Role::AD, Role::SA], true))
            || ($home === '/today' && in_array($other, [Role::AD, Role::SA], true))
            || ($home === '/warehouse' && $other === Role::SA);
        $this->actingAs(User::factory()->role($other)->create())
            ->get($home)
            ->assertStatus($allowed ? 200 : 403);
    }
})->with('homes');

it('US-001 AC-1 the phone number is accepted in any CMP-08 form', function (string $form) {
    $user = User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    signIn($form, UserFactory::PASSWORD)->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
})->with(['0791234567', '791234567', '+962791234567', '00962791234567', '079 123 4567']);

it('US-001 AC-1 a user with a temporary password goes to AUTH-03 first', function () {
    User::factory()->role(Role::EM)->create(['phone' => '962791234567', 'must_change_password' => true]);

    signIn('0791234567', UserFactory::PASSWORD)->assertRedirect(route('auth03'));
});

it('US-001 AC-1 without a session every screen opens AUTH-01, and a signed-in user skips AUTH-01', function () {
    foreach (['/dashboard', '/today', '/warehouse'] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
    // the address by itself is the customers' website for a visitor (Zeina, 31-12-2026; tests/Feature/GoLive/FrontDoorTest.php)
    $this->get('/')->assertRedirect('/ar');

    $this->get('/login')->assertOk()->assertSee('تسجيل الدخول')->assertSee('تذكرني على هذا الجهاز');

    $this->actingAs(User::factory()->role(Role::WH)->create())->get('/login')->assertRedirect('/warehouse');
    $this->get('/')->assertRedirect('/warehouse');
});

/* ---------- AC-2 ---------- */

it('US-001 AC-2 after 5 wrong passwords even the right one is refused with E-952 for 15 minutes', function () {
    $user = User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    for ($i = 1; $i <= 5; $i++) {
        signIn('0791234567', 'wrong-'.$i)->assertSet('formError', msg('E-951'));
    }

    signIn('0791234567', UserFactory::PASSWORD)
        ->assertSet('formError', 'تم إيقاف الدخول مؤقتاً بعد محاولات خاطئة. حاول بعد 15 دقيقة.')
        ->assertNoRedirect();
    $this->assertGuest();
    expect($user->fresh()->locked_until)->not->toBeNull();

    $this->travel(10)->minutes();
    signIn('0791234567', UserFactory::PASSWORD)->assertSet('formError', msg('E-952', ['الدقائق' => 5]));

    $this->travel(5)->minutes();
    signIn('0791234567', UserFactory::PASSWORD)->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});

it('US-001 AC-2 a right password in between starts the count again', function () {
    User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    foreach (range(1, 4) as $i) {
        signIn('0791234567', 'wrong');
    }
    signIn('0791234567', UserFactory::PASSWORD)->assertRedirect('/dashboard');
    Auth::logout();

    foreach (range(1, 4) as $i) {
        signIn('0791234567', 'wrong')->assertSet('formError', msg('E-951'));
    }
    signIn('0791234567', UserFactory::PASSWORD)->assertRedirect('/dashboard');
});

it('US-001 AC-2 an unregistered number is locked the same way, so E-952 reveals nothing', function () {
    foreach (range(1, 5) as $i) {
        signIn('0790000099', 'wrong')->assertSet('formError', msg('E-951'));
    }

    signIn('0790000099', 'wrong')->assertSet('formError', msg('E-952', ['الدقائق' => 15]));
});

it('US-001 AC-2 failed attempts and the lock-out are written to the audit log', function () {
    $user = User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    foreach (range(1, 5) as $i) {
        signIn('0791234567', 'wrong');
    }

    expect(AuditLog::where('action', Audit::LOGIN_FAILED)->count())->toBe(5)
        ->and(AuditLog::where('action', Audit::LOCKED_OUT)->sole())
        ->actor_type->toBe('guest')
        ->entity_id->toBe($user->id);
});

/* ---------- AC-3 ---------- */

it('US-001 AC-3 a deactivated account with the right password gets E-954 and no session', function () {
    User::factory()->role(Role::EM)->inactive()->create(['phone' => '962791234567']);

    signIn('0791234567', UserFactory::PASSWORD)
        ->assertSet('formError', 'هذا الحساب معطّل. تواصل مع المديرة.')
        ->assertNoRedirect();

    $this->assertGuest();
    expect(DB::table('sessions')->whereNotNull('user_id')->count())->toBe(0);
});

it('US-001 AC-3 a deactivated account with a wrong password gets E-951 like anyone else', function () {
    User::factory()->role(Role::EM)->inactive()->create(['phone' => '962791234567']);

    signIn('0791234567', 'wrong')->assertSet('formError', msg('E-951'));
});

/* ---------- AC-4 ---------- */

it('US-001 AC-4 an unregistered number gets exactly the wrong-password message E-951', function () {
    User::factory()->create(['phone' => '962791234567']);

    $wrongPassword = signIn('0791234567', 'wrong')->get('formError');
    $unknownNumber = signIn('0781112222', UserFactory::PASSWORD)->get('formError');

    expect($unknownNumber)->toBe($wrongPassword)->toBe('رقم الهاتف أو كلمة المرور غير صحيحة.');
    $this->assertGuest();
});

/* ---------- AC-5 ---------- */

it('US-001 AC-5 the session ends after 12 hours without activity', function () {
    expect(config('session.lifetime'))->toBe(720)
        ->and(config('session.expire_on_close'))->toBeFalse();

    // the database driver used on the server ends a session idle for longer than the lifetime
    $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 720, app());
    $handler->write('s1', 'data');

    $this->travel(11)->hours();
    expect($handler->read('s1'))->toBe('data');

    $handler->write('s1', 'data'); // activity
    $this->travel(12 * 60 + 1)->minutes();
    expect($handler->read('s1'))->toBe('');
});

it('US-001 AC-5 an ended session opens AUTH-01 with E-902 and remembers the screen', function () {
    // a first visit (never signed in on this device) has no E-902
    $this->get('/today')->assertRedirect(route('login'))->assertSessionMissing('toast');
    $this->flushSession();

    $this->withCookie(SignIn::WAS_SIGNED_IN_COOKIE, '1')
        ->get('/today')
        ->assertRedirect(route('login'))
        ->assertSessionHas('toast', ['text' => 'انتهت الجلسة. سجّل الدخول مرة أخرى.', 'kind' => 'e'])
        ->assertSessionHas('url.intended', url('/today'));
});

it('US-001 AC-5 E-902 shows on AUTH-01', function () {
    $this->withSession(['toast' => ['text' => msg('E-902'), 'kind' => 'e']])
        ->get('/login')
        ->assertSee(trim(json_encode(msg('E-902'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), '"'), false);
});

it('US-001 AC-5 after signing in the user returns to the same screen', function () {
    $user = User::factory()->role(Role::EM)->create(['phone' => '962791234567']);
    session()->put('url.intended', url('/today'));

    signIn('0791234567', UserFactory::PASSWORD)->assertRedirect('/today');
    $this->assertAuthenticatedAs($user);
});

/* ---------- AC-6 ---------- */

it('US-001 AC-6 with «تذكرني» the device stays signed in for 30 days without the password', function () {
    $user = User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    signIn('0791234567', UserFactory::PASSWORD, remember: true)->assertRedirect('/dashboard');

    $recaller = Auth::guard()->getRecallerName();
    $cookie = collect(Cookie::getQueuedCookies())->first(fn ($c) => $c->getName() === $recaller);
    expect($cookie)->not->toBeNull()
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(30)->subMinute()->getTimestamp())
        ->and($cookie->getExpiresTime())->toBeLessThanOrEqual(now()->addDays(30)->addMinute()->getTimestamp());

    // weeks later: the 12-hour session is long gone, only the remember cookie is left
    $value = $user->id.'|'.$user->fresh()->remember_token.'|'.$user->fresh()->getAuthPassword();
    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->travel(29)->days();

    $this->withCookie($recaller, $value)->get('/dashboard')->assertOk()->assertSee('لوحة التحكم');
    $this->assertAuthenticatedAs($user);
});

it('US-001 AC-6 without «تذكرني» no remember cookie is given', function () {
    User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    signIn('0791234567', UserFactory::PASSWORD, remember: false)->assertRedirect('/dashboard');

    $recaller = Auth::guard()->getRecallerName();
    expect(collect(Cookie::getQueuedCookies())->contains(fn ($c) => $c->getName() === $recaller))->toBeFalse();
});

/* ---------- field rules, audit and storage ---------- */

it('US-001 empty fields show E-001 and a wrong phone format shows E-002', function () {
    signIn('', '')->assertHasErrors(['phone' => 'required', 'password' => 'required'])
        ->assertSee('هذا الحقل مطلوب.');

    signIn('12345', 'x')->assertHasErrors(['phone'])->assertSee(msg('E-002'));
    expect(AuditLog::count())->toBe(0); // a badly typed number is not an attempt
});

it('US-001 a sign-in is written to the audit log', function () {
    $user = User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    signIn('0791234567', UserFactory::PASSWORD, remember: true);

    expect(AuditLog::where('action', Audit::LOGIN)->sole())
        ->actor_type->toBe('user')
        ->user_id->toBe($user->id)
        ->changes->toBe(['remember' => true]);
});

it('US-001 the last number is kept on the device only with «تذكرني»', function () {
    User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    signIn('0791234567', UserFactory::PASSWORD, remember: true);
    expect(session('last_phone'))->toBe('079 123 4567');

    Auth::logout();
    signIn('0791234567', UserFactory::PASSWORD, remember: false);
    expect(session('last_phone'))->toBe('');
});

it('US-001 passwords are stored hashed and the phone in the international form', function () {
    $user = User::factory()->create(['phone' => '962791234567']);

    expect($user->getAttributes()['password'])->not->toBe(UserFactory::PASSWORD)->toStartWith('$2y$')
        ->and(DB::table('users')->value('phone'))->toBe('962791234567');
});

it('US-001 the seeder creates the two branches, one SA and one AD, with no password in the code', function () {
    putenv('SEED_PASSWORD=Seed1234x');
    try {
        $this->seed();
    } finally {
        putenv('SEED_PASSWORD');
    }

    expect(DB::table('branches')->orderBy('sort')->pluck('name')->all())->toBe(['فرع السوق', 'فرع المول'])
        ->and(User::where('role', 'sa')->count())->toBe(1)
        ->and(User::where('role', 'admin')->count())->toBe(1);
});
