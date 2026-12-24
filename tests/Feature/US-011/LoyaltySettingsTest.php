<?php

/*
 * US-011 · SET-07 «نقاط الولاء» (fields 10 to 12), with the save, C-806 and audit of US-010.
 * Review changes: AC-4 (earning) moves to US-083 and AC-5 (paying with points) to US-084; here they test that the
 * values are saved and read by one helper (Settings::valueAt), with the moment they take effect.
 * The amount is kept in fils (10 د.أ = 10000).
 */

use App\Enums\Role;
use App\Livewire\Settings\GeneralSettingsPage;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    Settings::forget();
    $this->manager = User::factory()->role(Role::AD)->create();
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function pointsPage(?User $as = null)
{
    Settings::forget();

    return Livewire::actingAs($as ?? test()->manager)->test(GeneralSettingsPage::class);
}

test('US-011 AC-1 on first open the loyalty fields show 10, 10 and 10', function () {
    pointsPage()
        ->assertSee('نقاط الولاء')->assertSee('مبلغ نقطة الولاء (نقطة لكل)')
        ->assertSee('أقل استبدال بالنقاط')->assertSee('عدد النقاط مقابل الدينار')
        ->assertSet('points_earn_amount', '10')   // CMP-07 shows «10.000 د.أ» under it in the browser
        ->assertSet('points_min_redeem', '10')
        ->assertSet('points_per_jod', '10');

    expect(Settings::int('points_earn_amount'))->toBe(10000)
        ->and(Settings::int('points_min_redeem'))->toBe(10)
        ->and(Settings::int('points_per_jod'))->toBe(10);
});

test('US-011 AC-2 an amount of 0 shows E-003 under the field and nothing is saved', function () {
    foreach (['0', '0.000', '10.0001', 'abc'] as $bad) {
        pointsPage()->set('points_earn_amount', $bad)->call('save', true)
            ->assertHasErrors(['points_earn_amount'])->assertSee(msg('E-003'));
    }
    expect(Setting::where('key', 'points_earn_amount')->exists())->toBeFalse();
});

test('US-011 AC-3 a minimum or points per dinar of 0 shows E-008 under the field and nothing is saved', function () {
    foreach (['points_min_redeem', 'points_per_jod'] as $field) {
        foreach (['0', '1.5', '-3', 'x'] as $bad) {
            pointsPage()->set($field, $bad)->call('save', true)->assertHasErrors([$field])->assertSee(msg('E-008'));
        }
        expect(Setting::where('key', $field)->exists())->toBeFalse();
    }
});

test('US-011 AC-4 the amount changed from 10 to 20 is saved after C-806 and read for moments after the change only', function () use ($toast) {
    $this->travelTo(now()->setDate(2026, 12, 20)->setTime(10, 0));
    $before = now()->toImmutable();
    $this->travel(1)->hours();

    pointsPage()->set('points_earn_amount', '20')->call('save')
        ->assertDispatched('ask-rates')->assertNotDispatched('dania-toast');
    expect(Setting::where('key', 'points_earn_amount')->exists())->toBeFalse();   // C-806 not answered yet

    pointsPage()->set('points_earn_amount', '20')->call('save', true)->assertDispatched('dania-toast', $toast('S-001'));
    Settings::forget();

    expect(Settings::int('points_earn_amount'))->toBe(20000)
        ->and(Settings::valueAt('points_earn_amount', $before))->toBe('10000')
        ->and(Settings::valueAt('points_earn_amount', now()->addMinute()))->toBe('20000');
});

test('US-011 AC-5 points per dinar changed from 10 to 20 is saved after C-806 and read for moments after the change only', function () {
    $before = now()->subMinute()->toImmutable();

    pointsPage()->set('points_per_jod', '20')->call('save')->assertDispatched('ask-rates');
    pointsPage()->set('points_per_jod', '20')->set('points_min_redeem', '15')->call('save', true)->assertHasNoErrors();
    Settings::forget();

    expect(Settings::int('points_per_jod'))->toBe(20)
        ->and(Settings::int('points_min_redeem'))->toBe(15)
        ->and(Settings::valueAt('points_per_jod', $before))->toBe('10')
        ->and(Settings::valueAt('points_per_jod', now()->addMinute()))->toBe('20');
});

test('US-011 AC-6 each changed loyalty setting writes an audit line with old and new value, user and time', function () {
    $this->travelTo(now()->setTime(9, 15));
    pointsPage()->set('points_earn_amount', '12.5')->set('points_min_redeem', '20')->set('points_per_jod', '25')->call('save', true);

    $lines = AuditLog::where('entity_type', Setting::class)->get();
    $rows = $lines->map(fn ($l) => $l->changes[0])->keyBy('field');

    expect($lines)->toHaveCount(3)
        ->and($lines->pluck('user_id')->unique()->all())->toBe([$this->manager->id])
        ->and($lines->every(fn ($l) => $l->created_at->equalTo(now())))->toBeTrue()
        ->and($rows['مبلغ نقطة الولاء'])->toMatchArray(['from' => money(10000), 'to' => money(12500)])
        ->and($rows['أقل استبدال بالنقاط'])->toMatchArray(['from' => '10 نقطة', 'to' => '20 نقطة'])
        ->and($rows['عدد النقاط مقابل الدينار'])->toMatchArray(['from' => '10 نقطة', 'to' => '25 نقطة']);
});

test('US-011 the loyalty fields are required (E-001), and the buttons follow their changes', function () {
    pointsPage()->set('points_earn_amount', '')->set('points_min_redeem', '')->set('points_per_jod', '')->call('save', true)
        ->assertHasErrors(['points_earn_amount', 'points_min_redeem', 'points_per_jod'])->assertSee(msg('E-001'));

    $page = pointsPage()->set('points_per_jod', '12');
    expect($page->instance()->dirty())->toBeTrue();
    $page->call('cancel')->assertSet('points_per_jod', '10');
    expect($page->instance()->dirty())->toBeFalse();
});
