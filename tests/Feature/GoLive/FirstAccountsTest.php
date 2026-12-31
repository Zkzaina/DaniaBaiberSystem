<?php

/*
 * Go-live (Zeina, 31-12-2026): the first accounts of the real server. The number is the sign-in name, the system manager's
 * cannot be changed inside the system, and the made-up numbers of a development machine are in a public repository. So the
 * real server makes each account with its holder's own number from .env, and each chooses a password at the first sign-in.
 * And a way back in for the system manager while WhatsApp is not connected: «php artisan account:password».
 */

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Message;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

/** Runs $do with these lines in the environment, as if .env held them, and takes them out again. */
function withEnv(array $lines, Closure $do): mixed
{
    $lines += ['SEED_PASSWORD' => 'Seed1234x'];
    foreach ($lines as $key => $value) {
        putenv("{$key}={$value}");
    }
    try {
        return $do();
    } finally {
        foreach (array_keys($lines) as $key) {
            putenv($key);
        }
    }
}

function realServer(): void
{
    app()->detectEnvironment(fn () => 'production');
}

/* ---------- the seeder ---------- */

it('go-live: a development machine keeps its three made-up accounts, with no new password asked', function () {
    withEnv([], fn () => $this->seed());

    expect(User::orderBy('id')->pluck('phone')->all())->toBe(array_values(DatabaseSeeder::PHONES))
        ->and(User::where('must_change_password', true)->count())->toBe(0);
});

it('go-live: the real server makes each account with its holder\'s own number, and each chooses a password at the first sign-in', function () {
    realServer();

    // run() here: a command left pending would only run after the lines are taken out of the environment again
    withEnv(['SEED_PHONE_SA' => '079 123 4501', 'SEED_PHONE_AD' => '+962791234502', 'SEED_PHONE_WH' => '0791234503'],
        fn () => $this->artisan('db:seed', ['--force' => true])->assertSuccessful()->run());

    expect(User::orderBy('id')->get()->map(fn (User $u) => [$u->role, $u->phone, $u->must_change_password])->all())->toBe([
        [Role::SA, '962791234501', true],
        [Role::AD, '962791234502', true],
        [Role::WH, '962791234503', true],
    ])->and(User::whereIn('phone', DatabaseSeeder::PHONES)->count())->toBe(0)
        ->and(User::where('is_demo', true)->count())->toBe(0);

    // the first sign-in goes to «كلمة مرور جديدة» (AUTH-03), from any address
    $this->actingAs(User::where('role', 'sa')->sole())->get('/')->assertRedirect(route('auth03'));
});

it('go-live: the real server makes nothing without the system manager\'s number', function () {
    realServer();

    expect(fn () => withEnv(['SEED_PHONE_AD' => '0791234502'], fn () => (new DatabaseSeeder)->run()))
        ->toThrow(RuntimeException::class, 'SEED_PHONE_SA');

    expect(User::count())->toBe(0)->and(Branch::count())->toBe(0);
});

it('go-live: on the real server an account whose number is left empty is not made', function () {
    realServer();

    withEnv(['SEED_PHONE_SA' => '0791234501'], fn () => (new DatabaseSeeder)->run());

    expect(User::pluck('phone')->all())->toBe(['962791234501'])
        ->and(Branch::orderBy('sort')->pluck('name')->all())->toBe(['فرع السوق', 'فرع المول']);
});

it('go-live: a number that is not a mobile number stops the seeder before it makes anything', function (string $key) {
    realServer();

    expect(fn () => withEnv(['SEED_PHONE_SA' => '0791234501', $key => '12345'], fn () => (new DatabaseSeeder)->run()))
        ->toThrow(RuntimeException::class, $key);

    expect(User::count())->toBe(0)->and(Branch::count())->toBe(0);
})->with(['SEED_PHONE_SA', 'SEED_PHONE_AD', 'SEED_PHONE_WH']);

it('go-live: running the seeder again adds nothing and changes no account', function () {
    realServer();
    $env = ['SEED_PHONE_SA' => '0791234501', 'SEED_PHONE_AD' => '0791234502'];
    withEnv($env, fn () => (new DatabaseSeeder)->run());

    $sa = User::where('role', 'sa')->sole();
    $sa->forceFill(['password' => 'Chosen1234', 'must_change_password' => false])->save();

    withEnv($env, fn () => (new DatabaseSeeder)->run());

    expect(User::count())->toBe(2)->and(Branch::count())->toBe(2)
        ->and($sa->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check('Chosen1234', $sa->fresh()->password))->toBeTrue();
});

/* ---------- «php artisan account:password» ---------- */

it('go-live: account:password gives the system manager a temporary password on the server\'s screen, once', function () {
    $whatsapp = FakeWhatsApp::install();
    $sa = User::factory()->role(Role::SA)->create(['phone' => '962791234501', 'password' => 'Forgot1234']);
    DB::table('sessions')->insert(['id' => 'old', 'user_id' => $sa->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);

    expect(Artisan::call('account:password', ['phone' => '079 123 4501']))->toBe(0);
    $output = Artisan::output();
    $password = $whatsapp->lastPassword();

    $sa->refresh();
    expect($password)->toMatch('/^[A-Za-z0-9]{8}$/')
        ->and($output)->toContain($password)->toContain('079 123 4501')
        ->and(Hash::check($password, $sa->password))->toBeTrue()
        ->and(Hash::check('Forgot1234', $sa->password))->toBeFalse()
        ->and($sa->must_change_password)->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $sa->id)->count())->toBe(0);

    // kept nowhere: the message log masks it, the audit log names the step only, and it is the system that did it
    $log = AuditLog::where('action', 'resend_login')->sole();
    expect(Message::sole()->body)->not->toContain($password)
        ->and($log->actor_type)->toBe('system')
        ->and(json_encode($log->toArray(), JSON_UNESCAPED_UNICODE))->not->toContain($password);
});

it('go-live: with WhatsApp connected account:password sends N-30 and shows no password', function () {
    config(['services.whatsapp.driver' => 'meta', 'queue.default' => 'database']);
    $user = User::factory()->role(Role::AD)->create(['phone' => '962791234502']);
    $before = $user->password;

    expect(Artisan::call('account:password', ['phone' => '0791234502']))->toBe(0);

    expect(Artisan::output())->toContain('WhatsApp')->not->toMatch('/^[A-Za-z0-9]{8}$/m')
        ->and($user->fresh()->password)->not->toBe($before)
        ->and(Message::where('template_code', 'N-30')->sole()->status)->toBe(Message::QUEUED);
});

it('go-live: account:password changes nothing for a number no account has, or an account that is switched off', function () {
    $off = User::factory()->role(Role::EM)->create(['phone' => '962791234504', 'is_active' => false]);
    $before = $off->password;

    expect(Artisan::call('account:password', ['phone' => '0791234599']))->toBe(1)
        ->and(Artisan::call('account:password', ['phone' => 'not a number']))->toBe(1)
        ->and(Artisan::call('account:password', ['phone' => '0791234504']))->toBe(1)
        ->and($off->fresh()->password)->toBe($before)
        ->and(Message::count())->toBe(0)
        ->and(AuditLog::where('action', 'resend_login')->count())->toBe(0);
});
