<?php

/*
 * US-005 in a browser on a 360 px phone: «⋮» then «تعطيل», the hand-over window, E-805, then S-803.
 */

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => registerDemoPages());

it('US-005 AC-1 to AC-3 on a phone: the window, E-805 when empty, then S-803 and the account disabled', function () {
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $manager = User::factory()->role(Role::AD)->create(['name' => 'دانيا', 'branch_id' => $branch->id]);
    $hiba = User::factory()->role(Role::EM)->create(['name' => 'هبة العمري', 'branch_id' => $branch->id]);
    $reem = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $branch->id]);
    Booking::factory()->count(3)->create(['responsible_user_id' => $hiba->id, 'created_by' => $hiba->id]);
    $this->actingAs($manager);

    $page = visit('/settings/users')->resize(360, 740);

    $page->click("[data-card=\"{$hiba->id}\"] [data-kebab]")
        ->click("[data-card=\"{$hiba->id}\"] [data-disable]")
        ->assertVisible('[data-disable-window]')
        ->assertSee('تعطيل هبة العمري؟ لن يستطيع تسجيل الدخول.')
        ->assertSee('لديها 3 حجوزات مفتوحة')
        ->click('[data-disable-window] [data-save]')
        ->assertSee(msg('E-805'))
        ->select('#handTo', (string) $reem->id)
        ->click('[data-disable-window] [data-save]')
        ->assertSee(msg('S-803', ['العدد' => 3]))
        ->assertMissing('[data-disable-window]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();

    expect($hiba->fresh()->is_active)->toBeFalse()
        ->and(Booking::where('responsible_user_id', $reem->id)->count())->toBe(3);
});

it('US-005 «تراجع» closes the window and changes nothing', function () {
    $manager = User::factory()->role(Role::AD)->create();
    $hiba = User::factory()->role(Role::EM)->create(['name' => 'هبة العمري']);
    $this->actingAs($manager);

    visit('/settings/users')->resize(1280, 800)
        ->click("tr [data-kebab=\"{$hiba->id}\"]")
        ->click("tr[data-row=\"{$hiba->id}\"] [data-disable]")
        ->assertVisible('[data-disable-window]')
        ->click('[data-disable-window] [data-cancel]')
        ->assertMissing('[data-disable-window]');

    expect($hiba->fresh()->is_active)->toBeTrue();
});
