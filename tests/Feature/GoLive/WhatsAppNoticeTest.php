<?php

/*
 * Go-live without WhatsApp (Zeina, 31-12-2026): while no provider is connected the system only records each message and
 * still shows it «أُرسلت», so every inner screen says «واتساب غير مربوط» on top. The tests keep the line off (WHATSAPP_NOTICE
 * in phpunit.xml), as it would stand on every screen they open; each test here turns it on.
 */

use App\Enums\Role;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('go-live: every role reads «واتساب غير مربوط» on top of its screens while no provider is connected, and not once one is', function (Role $role) {
    config(['services.whatsapp.notice' => true]);
    $user = User::factory()->role($role)->create();
    $home = route($user->homeRoute());

    $this->actingAs($user)->get($home)->assertOk()
        ->assertSee('data-wa-bar', false)
        ->assertSee('واتساب غير مربوط: الرسائل لا تُرسل.');

    config(['services.whatsapp.driver' => 'meta']);
    $this->actingAs($user)->get($home)->assertOk()->assertDontSee('data-wa-bar', false);
})->with([Role::SA, Role::AD, Role::EM, Role::WH]);

it('go-live: the line can be switched off, and the tests run with it off', function () {
    $user = User::factory()->role(Role::AD)->create();

    expect(config('services.whatsapp.driver'))->toBe('log')->and(config('services.whatsapp.notice'))->toBeFalse();
    $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()->assertDontSee('data-wa-bar', false);
});

it('go-live: the line stands under «بيانات تجريبية» when both are true', function () {
    config(['services.whatsapp.notice' => true]);
    Booking::factory()->create(['is_demo' => true]);
    $user = User::factory()->role(Role::AD)->create();

    $html = $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()->getContent();

    expect(strpos($html, 'data-demo-bar'))->toBeLessThan(strpos($html, 'data-wa-bar'))
        ->and(strpos($html, 'data-wa-bar'))->toBeLessThan(strpos($html, '<header class="hdr"'));
});

it('go-live: the sign-in screen and the customers\' website carry no such line', function () {
    config(['services.whatsapp.notice' => true]);

    $this->get(route('login'))->assertOk()->assertDontSee('data-wa-bar', false);
    $this->get('/ar')->assertOk()->assertDontSee('data-wa-bar', false)->assertDontSee('واتساب غير مربوط');
});
