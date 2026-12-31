<?php

/*
 * US-003 · «إشعارات المتصفح» on the server (AUTH-04 #3, A-97): a device is registered only after the browser allowed it,
 * for each browser on its own, and stops with a sign-out, the end of the sessions, or another user on the same browser.
 * The switch, E-960 and the install window in a browser: tests/Browser/US-003. Manual QA: the browser's own permission
 * and install windows (review change).
 */

use App\Contracts\WebPush;
use App\Enums\Role;
use App\Livewire\Account\AccountPage;
use App\Models\Notification;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\Accounts;
use App\Support\Notices;
use App\Support\PushDevices;
use App\Support\SignIn;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const PUSH_PHONE = '11111111-1111-4111-8111-111111111111';
const PUSH_LAPTOP = '22222222-2222-4222-8222-222222222222';
const PUSH_SUB = ['endpoint' => 'https://push.example.test/send/abc', 'keys' => ['p256dh' => 'BKey_-1', 'auth' => 'auth_-1']];

beforeEach(function () {
    $this->user = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'phone' => '962791234567']);
    $this->other = User::factory()->role(Role::EM)->create(['name' => 'هبة']);
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

/** The browser in use from here on, by its cookie. */
function pushBrowser(string $device): void
{
    request()->cookies->set(PushDevices::COOKIE, $device);
}

function pushRegister(User $user, string $device): PushSubscription
{
    pushBrowser($device);
    expect(PushDevices::register($user, PUSH_SUB))->toBeTrue();

    return PushSubscription::where('device', $device)->sole();
}

it('US-003 AC-4 the switch registers this device with S-001 and gives the browser its own cookie; off removes it', function () use ($toast) {
    $lw = Livewire::actingAs($this->user)->test(AccountPage::class)->assertSee('إشعارات المتصفح');
    expect(PushSubscription::count())->toBe(0);

    $lw->call('pushOn', PUSH_SUB)->assertReturned(true)->assertDispatched('dania-toast', $toast('S-001'));
    $row = PushSubscription::sole();
    expect($row->user_id)->toBe($this->user->id)->and($row->endpoint)->toBe(PUSH_SUB['endpoint'])
        ->and(Cookie::queued(PushDevices::COOKIE)->getValue())->toBe($row->device);

    Livewire::withCookie(PushDevices::COOKIE, $row->device)->actingAs($this->user)->test(AccountPage::class)
        ->assertViewHas('pushOn', true)
        ->call('pushOff')->assertDispatched('dania-toast', $toast('S-001'));
    expect(PushSubscription::count())->toBe(0);
});

it('US-003 something that is not a subscription registers nothing: E-900', function (array $bad) use ($toast) {
    Livewire::actingAs($this->user)->test(AccountPage::class)->call('pushOn', $bad)
        ->assertReturned(false)->assertDispatched('dania-toast', $toast('E-900'));
    expect(PushSubscription::count())->toBe(0);
})->with([
    'empty' => [[]],
    'not https' => [['endpoint' => 'http://push.example.test/a'] + PUSH_SUB],
    'no keys' => [['endpoint' => PUSH_SUB['endpoint']]],
]);

it('US-003 A-97 each browser on its own: registering twice keeps one row, and switching one off keeps the other', function () {
    pushRegister($this->user, PUSH_PHONE);
    pushRegister($this->user, PUSH_PHONE);
    pushRegister($this->user, PUSH_LAPTOP);
    expect(PushSubscription::count())->toBe(2);

    PushDevices::forgetThis();   // on the laptop
    expect(PushSubscription::pluck('device')->all())->toBe([PUSH_PHONE]);
});

it('US-003 a shared phone: another user signing in, or a sign-out, ends the notices of the one before', function () {
    pushRegister($this->other, PUSH_PHONE);
    expect(SignIn::attempt('962791234567', UserFactory::PASSWORD, false)[0])->toBeNull()
        ->and(PushSubscription::count())->toBe(0);

    pushRegister($this->user, PUSH_PHONE);
    $this->actingAs($this->user)->withCookie(PushDevices::COOKIE, PUSH_PHONE)->post('/logout')->assertRedirect(route('login'));
    expect(PushSubscription::count())->toBe(0);
});

it('US-003 «تسجيل الخروج من كل الأجهزة» ends them on every device; a new password keeps only the device in use', function () {
    pushRegister($this->other, '33333333-3333-4333-8333-333333333333');
    pushRegister($this->user, PUSH_PHONE);
    pushRegister($this->user, PUSH_LAPTOP);

    Accounts::endSessions($this->user, except: 'this-session');
    expect($this->user->is(PushSubscription::where('user_id', $this->user->id)->sole()->user))->toBeTrue()
        ->and(PushSubscription::where('user_id', $this->user->id)->value('device'))->toBe(PUSH_LAPTOP);

    Accounts::endSessions($this->user);
    expect(PushSubscription::pluck('user_id')->all())->toBe([$this->other->id]);
});

it('US-003 a notice goes to the registered browsers of its user only, through the WebPush driver', function () {
    $sent = new class implements WebPush
    {
        public array $seen = [];

        public function send(PushSubscription $device, Notification $notice): void
        {
            $this->seen[] = [$device->device, $notice->code];
        }
    };
    $this->app->instance(WebPush::class, $sent);
    pushRegister($this->user, PUSH_PHONE);
    pushRegister($this->other, PUSH_LAPTOP);

    Notices::send($this->user, 'N-14', ['رقم_الحجز' => 'DB-2026-0001', 'التاريخ' => '26/12/2026', 'العدد' => 3], '/bookings/1');
    expect($sent->seen)->toBe([[PUSH_PHONE, 'N-14']]);
});

it('US-003 without the server keys the switch gets none, so the browser cannot register', function () {
    config(['services.push.public_key' => null]);
    Livewire::actingAs($this->user)->test(AccountPage::class)->assertViewHas('pushKey', null);
});

it('US-003 «push:keys» writes a pair once and never replaces it', function () {
    $dir = storage_path('framework/testing/push-'.uniqid());
    mkdir($dir, 0777, true);
    file_put_contents($dir.'/.env', "APP_NAME=x\nVAPID_PUBLIC_KEY=\nVAPID_PRIVATE_KEY=\n");
    $before = app()->environmentPath();
    app()->useEnvironmentPath($dir);

    try {
        $this->artisan('push:keys')->assertSuccessful();
        $first = file_get_contents($dir.'/.env');
        $this->artisan('push:keys')->assertSuccessful();
        $second = file_get_contents($dir.'/.env');
    } finally {
        app()->useEnvironmentPath($before);
        unlink($dir.'/.env');
        rmdir($dir);
    }

    // a P-256 point is 65 bytes and its secret 32
    expect(preg_match('/^VAPID_PUBLIC_KEY=[\w-]{87}\R/m', $first))->toBe(1)
        ->and(preg_match('/^VAPID_PRIVATE_KEY=[\w-]{43}\R/m', $first))->toBe(1)
        ->and(substr_count($first, 'VAPID_'))->toBe(2)
        ->and($first)->toContain('APP_NAME=x')
        ->and($second)->toBe($first);
});

it('US-003 AC-5 the pages name the app and its icons, and the files are there', function () {
    $this->actingAs($this->user)->get('/account')->assertOk()
        ->assertSee('تثبيت التطبيق على الهاتف')->assertSee('manifest.webmanifest');

    $app = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    // the staff's app starts at AUTH-01, which passes a signed-in user on to the home page; the address by itself opens the website
    expect($app['display'])->toBe('standalone')->and($app['start_url'])->toBe('/login')->and($app['id'])->toBe('/');
    foreach ($app['icons'] as $icon) {
        [$w, $h] = getimagesize(public_path($icon['src']));
        expect("{$w}x{$h}")->toBe($icon['sizes']);
    }
});
