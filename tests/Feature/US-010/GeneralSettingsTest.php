<?php

/*
 * US-010 · SET-07 الإعدادات العامة: fields 1 to 9, C-806, the audit lines, and SA/AD only.
 * Review changes: AC-1 tests Settings::valueAt() (the booking-level commission check moves to US-081);
 * AC-4 tests that 07:30 is saved and validated (sending N-13 at 07:30 moves to US-061-a);
 * AC-5 tests both ends of the range: 1 and 168 save, 0 and 169 show E-008.
 */

use App\Enums\Role;
use App\Livewire\Settings\GeneralSettingsPage;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\Setting;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Navigation;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    Settings::forget();
    $this->manager = User::factory()->role(Role::AD)->create();
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function generalPage(?User $as = null)
{
    Settings::forget();

    return Livewire::actingAs($as ?? test()->manager)->test(GeneralSettingsPage::class);
}

test('US-010 AC-1 a commission change applies from the moment it is saved; earlier moments keep 2%', function () use ($toast) {
    $this->travelTo(now()->setDate(2026, 12, 20)->setTime(10, 0));
    $before = now()->toImmutable();
    $this->travel(1)->hours();

    generalPage()->set('commission_rate', '3')->call('save')
        ->assertDispatched('ask-rates')->assertNotDispatched('dania-toast');
    expect(Settings::int('commission_rate'))->toBe(200);   // nothing saved before «حفظ» in C-806

    generalPage()->set('commission_rate', '3')->call('save', true)->assertDispatched('dania-toast', $toast('S-001'));
    Settings::forget();

    expect(Settings::int('commission_rate'))->toBe(300)
        ->and(Settings::valueAt('commission_rate', $before))->toBe('200')
        ->and(Settings::valueAt('commission_rate', now()->addDay()))->toBe('300');
});

test('US-010 AC-2 a commission of 101 shows E-018 and nothing is saved', function () {
    foreach (['101', '100.01', '2.555', '-1', 'abc'] as $bad) {
        generalPage()->set('commission_rate', $bad)->call('save', true)->assertHasErrors(['commission_rate'])
            ->assertSee(msg('E-018'));
    }
    generalPage()->set('henna_rate', '101')->call('save', true)->assertHasErrors(['henna_rate']);

    expect(Setting::where('key', 'commission_rate')->exists())->toBeFalse()
        ->and(Setting::where('key', 'henna_rate')->exists())->toBeFalse();

    generalPage()->set('commission_rate', '2.75')->call('save', true)->assertHasNoErrors();
    expect(Settings::int('commission_rate'))->toBe(275);
});

test('US-010 AC-3 a henna threshold of 0 shows E-003 and nothing is saved', function () {
    generalPage()->set('henna_threshold', '0')->call('save', true)->assertHasErrors(['henna_threshold'])->assertSee(msg('E-003'));
    expect(Setting::where('key', 'henna_threshold')->exists())->toBeFalse();

    generalPage()->set('henna_threshold', '35.250')->call('save', true)->assertHasNoErrors();
    expect(Settings::int('henna_threshold'))->toBe(35250);
});

test('US-010 AC-4 the morning summary time 07:30 is saved; a wrong time shows E-006', function () {
    generalPage()->set('morning_summary_time', '7:30 ص')->call('save')->assertHasNoErrors();
    expect(Settings::get('morning_summary_time'))->toBe('07:30');

    generalPage()->assertSet('morning_summary_time', AmmanTime::time('07:30'))
        ->set('event_reminder_time', '25:99')->call('save')->assertHasErrors(['event_reminder_time'])->assertSee(msg('E-006'));
    expect(Settings::get('event_reminder_time'))->toBe('08:00');
});

test('US-010 AC-5 the alert window takes 1 to 168 hours; 0 and 169 show E-008', function () {
    foreach (['0', '169', '2.5', 'x'] as $bad) {
        generalPage()->set('alert_hours', $bad)->call('save')->assertHasErrors(['alert_hours'])->assertSee(msg('E-008'));
    }
    expect(Setting::where('key', 'alert_hours')->exists())->toBeFalse();

    foreach (['1', '168'] as $good) {
        generalPage()->set('alert_hours', $good)->call('save')->assertHasNoErrors();
        expect(Settings::get('alert_hours'))->toBe($good);
    }
});

test('US-010 AC-6 each changed commission or henna value writes its own audit line with old and new value', function () {
    generalPage()->set('commission_rate', '3')->set('henna_threshold', '40')->set('henna_rate', '25')->call('save', true);

    $lines = AuditLog::where('entity_type', Setting::class)->get();
    $rows = $lines->map(fn ($l) => $l->changes[0])->keyBy('field');

    expect($lines)->toHaveCount(3)
        ->and($lines->pluck('user_id')->unique()->all())->toBe([$this->manager->id])
        ->and($rows['نسبة عمولة المناسبات'])->toMatchArray(['from' => '2%', 'to' => '3%'])
        ->and($rows['حد نسبة الحنة اليومي'])->toMatchArray(['from' => money(31000), 'to' => money(40000)])
        ->and($rows['نسبة الحنة'])->toMatchArray(['from' => '30%', 'to' => '25%']);
});

test('US-010 defaults on first open, with the delivered logo', function () {
    generalPage()
        ->assertSet('business_name', 'دانيا بيبرس')->assertSet('commission_rate', '2')
        ->assertSet('henna_rate', '30')->assertSet('alert_hours', '48')->assertSet('auto_review_link', true)
        ->assertSet('morning_summary_time', AmmanTime::time('08:00'))
        ->assertSee('الإعدادات العامة')->assertSee('العمولات ونسبة الحنة')->assertSee('الأوقات والتنبيهات')
        ->assertDontSee('نقاط الولاء');   // US-011

    expect(Media::of(Settings::row(Setting::LOGO), Setting::LOGO)->count())->toBe(1);
    generalPage();   // opening again does not add a second logo
    expect(Media::count())->toBe(1);
});

test('US-010 «حفظ» and «إلغاء» are enabled only after a change; «إلغاء» restores the saved values', function () {
    $page = generalPage();
    expect($page->instance()->dirty())->toBeFalse();
    $page->assertSeeHtml('data-save disabled')->assertSeeHtml('data-cancel disabled');

    $page->set('business_name', 'دانيا');
    expect($page->instance()->dirty())->toBeTrue();
    $page->assertDontSeeHtml('data-save disabled');

    $page->call('cancel')->assertSet('business_name', 'دانيا بيبرس');
    expect($page->instance()->dirty())->toBeFalse()
        ->and(Setting::where('key', 'business_name')->exists())->toBeFalse();
});

test('US-010 a change without rates saves without C-806, and only changed fields are audited', function () use ($toast) {
    generalPage()->set('business_name', 'دانيا بيبرس للمناسبات')->set('auto_review_link', false)->call('save')
        ->assertNotDispatched('ask-rates')->assertDispatched('dania-toast', $toast('S-001'));

    expect(Settings::get('business_name'))->toBe('دانيا بيبرس للمناسبات')
        ->and(Settings::bool('auto_review_link'))->toBeFalse()
        ->and(AuditLog::where('entity_type', Setting::class)->count())->toBe(2)
        ->and(DB::table('setting_history')->count())->toBe(0);   // not a rate
});

test('US-010 required fields show E-001 and a long name shows E-009', function () {
    generalPage()->set('business_name', '')->set('commission_rate', '')->set('alert_hours', '')->call('save')
        ->assertHasErrors(['business_name', 'commission_rate', 'alert_hours'])->assertSee(msg('E-001'));

    generalPage()->set('business_name', str_repeat('د', 101))->call('save')
        ->assertHasErrors(['business_name'])->assertSee(msg('E-009', ['الحد' => 100]));
});

test('US-010 the logo: a new one replaces the old on save; a wrong file shows E-010 and the old stays; none shows E-001', function () use ($toast) {
    $page = generalPage();
    $old = Media::first();

    $page->set('photoUpload', UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'))->call('addPhoto', 'logo')
        ->assertDispatched('dania-toast', $toast('E-010'));
    expect($page->get('photos')['logo'])->toHaveCount(1)->and($page->get('photos')['logo'][0]['id'])->toBe($old->id);

    $page->set('photoUpload', UploadedFile::fake()->image('new.png'))->call('addPhoto', 'logo');
    expect($page->instance()->dirty())->toBeTrue();
    $page->call('save')->assertDispatched('dania-toast', $toast('S-001'));

    expect(Media::count())->toBe(1)->and(Media::first()->id)->not->toBe($old->id)
        ->and(AuditLog::where('entity_type', Setting::class)->latest('id')->first()->changes[0]['field'])->toBe('شعار النشاط');

    generalPage()->call('removePhoto', 'logo', 0)->call('save')->assertHasErrors(['logo']);
    expect(Media::count())->toBe(1);
});

test('US-010 E-905 when another manager saved the same field after the page opened', function () use ($toast) {
    $page = generalPage()->set('commission_rate', '4');
    generalPage(User::factory()->role(Role::SA)->create())->set('commission_rate', '5')->call('save', true);

    $page->call('save', true)->assertDispatched('dania-toast', $toast('E-905'));
    Settings::forget();
    expect(Settings::int('commission_rate'))->toBe(500);
});

test('US-010 SA and AD open SET-07; EM and WH are refused, on the page and on Livewire requests', function () {
    foreach ([Role::SA, Role::AD] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(url(Navigation::SCREENS['SET-07'][1]))
            ->assertOk()->assertSee('اسم النشاط في المستندات');
    }
    foreach ([Role::EM, Role::WH] as $role) {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get(url(Navigation::SCREENS['SET-07'][1]))->assertForbidden();
        Livewire::actingAs($user)->test(GeneralSettingsPage::class)->assertForbidden();
    }
});

test('US-010 percentages are kept without floats', function () {
    expect(Settings::parsePercent('2'))->toBe(200)
        ->and(Settings::parsePercent('٢٫٥'))->toBe(250)
        ->and(Settings::parsePercent('0'))->toBe(0)
        ->and(Settings::parsePercent('100'))->toBe(10000)
        ->and(Settings::parsePercent('100.5'))->toBeNull()
        ->and(Settings::formatPercent(205))->toBe('2.05')
        ->and(Settings::formatPercent(250))->toBe('2.5');
});
