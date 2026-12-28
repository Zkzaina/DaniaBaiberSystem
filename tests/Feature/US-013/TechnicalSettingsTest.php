<?php

/*
 * US-013 · SET-11 الإعدادات التقنية: WhatsApp provider and credentials, «اختبار الاتصال», backups, the error log,
 * SA only. Review changes: the log/fake WhatsApp drivers stand for the provider (AC-1); N-32 is an in-app notice (AC-4);
 * AC-2 tests both ends (7 and 365 save, 6 and 366 do not); AC-6 uses an atomic cache lock.
 * AC-1's template refresh: SET-05 and its templates come with US-012, which listens to WhatsAppConnected.
 */

use App\Enums\Role;
use App\Events\WhatsAppConnected;
use App\Jobs\RunBackup;
use App\Livewire\Settings\TechnicalSettingsPage;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\SystemErrorLog;
use App\Models\TechnicalSetting;
use App\Models\User;
use App\Support\Backups\BackupRunner;
use App\Support\Navigation;
use App\Support\Settings;
use App\Support\SystemErrors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\FakeDatabaseDump;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('backups');
    Settings::forget();
    $this->wa = FakeWhatsApp::install();
    $this->dump = FakeDatabaseDump::install();
    $this->sa = User::factory()->role(Role::SA)->create();
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

function techPage(string $tab = 'whatsapp', ?User $as = null)
{
    Settings::forget();

    return Livewire::actingAs($as ?? test()->sa)->withQueryParams(['tab' => $tab])->test(TechnicalSettingsPage::class);
}

/** The WhatsApp tab filled and saved (C-809 answered). */
function saveProvider(string $provider = 'broker')
{
    return techPage()->set('wa_provider', $provider)->set('wa_account_id', 'acct-123')
        ->set('wa_api_key', 'sk-very-secret-key')->set('wa_phone_number_id', '123456789012345')->set('wa_sender', '0791234567')->call('saveWhatsApp', true);
}

test('US-013 AC-1 after a provider change and valid credentials, «اختبار الاتصال» shows S-809 and refreshes the templates', function () use ($toast) {
    Event::fake([WhatsAppConnected::class]);
    $this->wa->statuses = ['N-08' => 'approved'];

    techPage()->assertSeeHtml('data-test disabled');   // nothing saved yet

    techPage()->set('wa_provider', 'broker')->set('wa_account_id', 'acct-123')->set('wa_api_key', 'sk-very-secret-key')->set('wa_phone_number_id', '123456789012345')
        ->set('wa_sender', '0791234567')->call('saveWhatsApp')->assertDispatched('ask-provider');
    expect(Settings::get('wa_provider'))->toBeNull();   // C-809 not answered yet

    saveProvider()->assertDispatched('dania-toast', $toast('S-001'));
    Settings::forget();
    expect(Settings::get('wa_provider'))->toBe('broker')->and(Settings::whatsappReady())->toBeFalse();

    techPage()->assertSee('الإرسال موقوف حتى ينجح اختبار الاتصال.')->assertDontSeeHtml('data-test disabled')
        ->call('testConnection')->assertDispatched('dania-toast', $toast('S-809'))
        ->assertDontSee('الإرسال موقوف حتى ينجح اختبار الاتصال.');

    Settings::forget();
    expect(Settings::whatsappReady())->toBeTrue()
        ->and($this->wa->tests[0])->toMatchArray(['provider' => 'broker', 'accountId' => 'acct-123', 'apiKey' => 'sk-very-secret-key', 'phoneNumberId' => '123456789012345', 'sender' => '962791234567']);
    Event::assertDispatched(WhatsAppConnected::class, fn ($e) => $e->statuses === ['N-08' => 'approved']);
});

test('US-013 AC-1 a failed connection test shows E-814 with the reason and sending stays stopped', function () use ($toast) {
    saveProvider();
    $this->wa->failWith = 'المفتاح غير صالح';

    techPage()->call('testConnection')->assertDispatched('dania-toast', $toast('E-814', ['السبب' => 'المفتاح غير صالح']));
    Settings::forget();
    expect(Settings::whatsappReady())->toBeFalse()->and(Settings::get('wa_halted'))->toBe('1');
});

test('US-013 AC-2 retention 6 or 366 shows E-008; 7 and 365 save; a wrong time shows E-006', function () use ($toast) {
    foreach (['6', '366', '0', '30.5', 'x'] as $bad) {
        techPage('backup')->set('backup_retention', $bad)->call('saveBackup')
            ->assertHasErrors(['backup_retention'])->assertSee(msg('E-008'));
    }
    expect(Setting::where('key', 'backup_retention')->exists())->toBeFalse();

    foreach (['7', '365'] as $good) {
        techPage('backup')->set('backup_retention', $good)->call('saveBackup')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-001'));
        expect(Settings::get('backup_retention'))->toBe($good);
    }

    techPage('backup')->set('backup_time', '27:00')->call('saveBackup')->assertHasErrors(['backup_time'])->assertSee(msg('E-006'));
    techPage('backup')->set('backup_time', '2:30 ص')->call('saveBackup')->assertHasNoErrors();
    expect(Settings::get('backup_time'))->toBe('02:30');
});

test('US-013 AC-3 saved credentials come back empty, are encrypted, and an empty field keeps them', function () {
    saveProvider();

    $page = techPage()->assertSet('wa_account_id', '')->assertSet('wa_api_key', '')->assertSet('wa_phone_number_id', '')
        ->assertSee('محفوظ — اكتبي لاستبداله')->assertDontSee('sk-very-secret-key')->assertDontSee('acct-123');
    expect(json_encode($page->instance()->all()))->not->toContain('sk-very-secret-key');

    $stored = Setting::where('key', 'wa_api_key')->value('value');
    expect($stored)->not->toContain('sk-very-secret-key')->and(Crypt::decryptString($stored))->toBe('sk-very-secret-key');

    $storedPhoneId = Setting::where('key', 'wa_phone_number_id')->value('value');
    expect($storedPhoneId)->not->toContain('123456789012345')->and(Crypt::decryptString($storedPhoneId))->toBe('123456789012345');

    // same provider, fields left empty: saved credentials stay; a new sender is saved
    techPage()->set('wa_sender', '0781111111')->call('saveWhatsApp')->assertHasNoErrors()->assertNotDispatched('ask-provider');
    Settings::forget();
    expect(Settings::secret('wa_api_key'))->toBe('sk-very-secret-key')->and(Settings::get('wa_sender'))->toBe('962781111111');

    // a provider change needs the credentials again (E-001)
    techPage()->set('wa_provider', 'meta')->call('saveWhatsApp', true)->assertHasErrors(['wa_account_id', 'wa_api_key']);

    // the audit says the credentials changed, never their values
    $lines = AuditLog::where('entity_type', TechnicalSetting::class)->get();
    expect($lines->pluck('changes')->flatten(1)->pluck('field')->all())->toContain('بيانات الربط', 'مزوّد واتساب', 'رقم الإرسال')
        ->and(json_encode($lines->pluck('changes'), JSON_UNESCAPED_UNICODE))->not->toContain('sk-very-secret-key')->not->toContain('acct-123');
});

test('US-013 AC-4 a failed backup sends N-32 to every active SA and logs the error with technical details', function () {
    $other = User::factory()->role(Role::SA)->create();
    $inactive = User::factory()->role(Role::SA)->create(['is_active' => false]);
    $ad = User::factory()->role(Role::AD)->create();
    $this->dump->failWith = 'mysqldump: Got error 2002 password=hunter22';

    [$backup, $owner] = BackupRunner::start($this->sa);
    BackupRunner::run($backup, $owner);

    $notices = Notification::where('code', 'N-32')->get();
    expect($notices->pluck('user_id')->sort()->values()->all())->toBe(collect([$this->sa->id, $other->id])->sort()->values()->all())
        ->and($notices->first()->text)->toStartWith('فشل النسخ الاحتياطي اليومي: mysqldump: Got error 2002')
        ->and($notices->first()->text)->not->toContain('hunter22')
        ->and($notices->first()->link)->toBe('/settings/technical?tab=backup');

    $log = SystemErrorLog::sole();
    expect($log->source)->toBe('النسخ الاحتياطي')
        ->and($log->details)->toContain('RuntimeException')->toContain('FakeDatabaseDump')
        ->and($log->message.$log->details)->not->toContain('hunter22');

    expect(Backup::count())->toBe(0)->and(BackupRunner::running())->toBeFalse();

    techPage('errors')->assertSee('mysqldump: Got error 2002')->call('showError', $log->id)
        ->assertSeeHtml('data-error-details')->assertSee('FakeDatabaseDump');
});

test('US-013 AC-5 SET-11 is for SA only: not in the AD menu, and refused to AD, EM and WH on the server', function () {
    $ids = fn (Role $r) => collect(Navigation::menu($r))->flatMap(fn ($g) => array_column($g[1], 0))->all();
    expect($ids(Role::SA))->toContain('SET-11')->and($ids(Role::AD))->not->toContain('SET-11');

    $this->actingAs($this->sa)->get(url(Navigation::SCREENS['SET-11'][1]))->assertOk()->assertSee('مزوّد واتساب');
    foreach ([Role::AD, Role::EM, Role::WH] as $role) {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get(url(Navigation::SCREENS['SET-11'][1]))->assertForbidden();
        Livewire::actingAs($user)->test(TechnicalSettingsPage::class)->assertForbidden();
    }
});

test('US-013 AC-6 while a backup runs the button is disabled and a second backup cannot start', function () use ($toast) {
    Cache::setDefaultDriver('array');
    Bus::fake([RunBackup::class]);

    techPage('backup')->call('backupNow')->assertDispatched('dania-toast', $toast('S-810'));
    Bus::assertDispatchedAfterResponse(RunBackup::class);
    expect(Backup::sole()->status)->toBe(Backup::RUNNING)->and(BackupRunner::running())->toBeTrue();

    techPage('backup')->assertSeeHtml('data-now disabled')->assertSee('جارية')
        ->call('backupNow')->assertNotDispatched('dania-toast');
    expect(Backup::count())->toBe(1)->and(BackupRunner::start($this->sa))->toBeNull();

    // the first one ends: the lock is released and a new backup may start
    $job = Bus::dispatchedAfterResponse(RunBackup::class)->first();
    $job->handle();
    expect(Backup::sole()->status)->toBe(Backup::DONE)->and(BackupRunner::running())->toBeFalse();
    techPage('backup')->assertDontSeeHtml('data-now disabled')->assertSee('مكتملة')->assertSee('تنزيل');
});

test('US-013 a finished backup is encrypted on the private disk, and «تنزيل» writes an audit line', function () {
    [$backup, $owner] = BackupRunner::start($this->sa);
    BackupRunner::run($backup, $owner);
    $backup->refresh();

    $raw = Storage::disk('backups')->get($backup->path);
    expect($raw)->not->toContain('CREATE TABLE')->and(Crypt::decryptString($raw))->toBe(FakeDatabaseDump::CONTENT)
        ->and($backup->size_bytes)->toBeGreaterThan(0)
        ->and(AuditLog::where('entity_type', Backup::class)->where('action', 'backup')->exists())->toBeTrue();

    $this->actingAs($this->sa)->get(route('set11download', $backup))->assertOk()->assertDownload($backup->path);
    expect(AuditLog::where('entity_type', Backup::class)->where('action', 'download')->exists())->toBeTrue();

    $this->actingAs(User::factory()->role(Role::AD)->create())->get(route('set11download', $backup))->assertForbidden();
});

test('US-013 the daily backup runs once a day at the saved time, then deletes backups older than the retention', function () {
    Settings::put('backup_time', '03:00');
    Settings::put('backup_retention', '7');
    $old = Backup::create(['status' => Backup::DONE, 'path' => 'old.sql.enc', 'size_bytes' => 5, 'started_at' => now()->subDays(10)]);
    Storage::disk('backups')->put('old.sql.enc', 'x');

    $this->travelTo(now()->setTime(2, 59));
    expect(BackupRunner::daily())->toBeNull()->and($this->dump->runs)->toBe(0);

    $this->travelTo(now()->setTime(3, 0));
    expect(BackupRunner::daily()?->status)->toBe(Backup::DONE)->and($this->dump->runs)->toBe(1);

    $this->travelTo(now()->setTime(3, 1));
    expect(BackupRunner::daily())->toBeNull()->and($this->dump->runs)->toBe(1);   // once a day

    expect(Backup::find($old->id))->toBeNull()->and(Storage::disk('backups')->exists('old.sql.enc'))->toBeFalse();

    $this->artisan('backups:daily')->assertSuccessful();
});

test('US-013 every reported server error is kept with its source and details, secrets removed', function () {
    config(['database.connections.mysql.password' => 'db-pass-9876']);
    report(new RuntimeException('Connection failed for db-pass-9876 with token=abc123xyz'));

    $log = SystemErrorLog::sole();
    expect($log->message)->toContain('Connection failed')->not->toContain('db-pass-9876')->not->toContain('abc123xyz')
        ->and($log->details)->toContain('RuntimeException')->not->toContain('db-pass-9876')
        ->and(SystemErrors::clean('password=xyz'))->toBe('password='.SystemErrors::MASK);
});

test('US-013 the WhatsApp tab shows E-001 and E-002 for missing values and a wrong sender number', function () {
    techPage()->call('saveWhatsApp', true)->assertHasErrors(['wa_provider', 'wa_account_id', 'wa_api_key', 'wa_phone_number_id', 'wa_sender'])->assertSee(msg('E-001'));
    techPage()->set('wa_provider', 'meta')->set('wa_account_id', 'a')->set('wa_api_key', 'b')->set('wa_phone_number_id', '123456789012345')->set('wa_sender', '12')
        ->call('saveWhatsApp', true)->assertHasErrors(['wa_sender'])->assertSee(msg('E-002'));
});
