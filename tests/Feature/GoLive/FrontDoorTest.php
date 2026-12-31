<?php

/*
 * Go-live (Zeina, 31-12-2026): the address by itself opens the customers' website for a visitor. The staff keep their way
 * in: a session goes to the role's home page, a device whose session ended goes to AUTH-01 with E-902, the installed app
 * starts at AUTH-01, and the link in N-30 is AUTH-01 too.
 */

use App\Enums\Role;
use App\Models\User;
use App\Support\SignIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('go-live: the address by itself takes a visitor to the customers\' website, which opens', function () {
    $this->get('/')->assertRedirect('/ar')->assertSessionMissing('toast');

    $this->get('/ar')->assertOk();
});

it('go-live: that visit starts no session: no cookie, and nothing written to the database', function () {
    config(['session.driver' => 'database']);

    $response = $this->get('/')->assertRedirect('/ar');

    expect($response->headers->getCookies())->toBe([])
        ->and(DB::table('sessions')->count())->toBe(0);

    // a browser that has met the system goes on to the route, which starts the session it needs to know who is there
    $known = $this->withCookie(config('session.cookie'), 'a-session-that-ended')->get('/')->assertRedirect('/ar');

    expect(array_map(fn ($cookie) => $cookie->getName(), $known->headers->getCookies()))->toContain(config('session.cookie'))
        ->and(DB::table('sessions')->count())->toBe(1);
});

it('go-live: only the address by itself is answered before the session, and only when it is read', function () {
    config(['session.driver' => 'database']);

    $this->get('/login')->assertOk();
    $this->post('/')->assertStatus(405);

    expect(DB::table('sessions')->count())->toBe(1);   // AUTH-01's own
});

it('go-live: a browser that carries «تذكرني» is not taken for a visitor', function () {
    $user = User::factory()->role(Role::AD)->create();
    $user->forceFill(['remember_token' => 'remember-token-of-this-device'])->save();

    $this->withCookie(Auth::guard('web')->getRecallerName(), $user->id.'|remember-token-of-this-device|'.$user->password)
        ->get('/')->assertRedirect(route($user->homeRoute()));
});

it('go-live: with a session the address by itself is still the role\'s home page', function (Role $role) {
    $user = User::factory()->role($role)->create();

    $this->actingAs($user)->get('/')->assertRedirect(route($user->homeRoute()));
})->with([Role::SA, Role::AD, Role::EM, Role::WH]);

it('go-live: on a device whose session ended the address by itself opens AUTH-01 with E-902, once', function () {
    $this->withCookie(SignIn::WAS_SIGNED_IN_COOKIE, '1')->get('/')
        ->assertRedirect(route('login'))
        ->assertSessionHas('toast', ['text' => msg('E-902'), 'kind' => 'e'])
        ->assertCookieExpired(SignIn::WAS_SIGNED_IN_COOKIE);
});

it('go-live: a user with a temporary password is sent to choose a new one first, from the address by itself too', function () {
    $user = User::factory()->role(Role::EM)->create(['must_change_password' => true]);

    $this->actingAs($user)->get('/')->assertRedirect(route('auth03'));
});

it('go-live: the staff\'s installed app starts at AUTH-01, which passes a signed-in user on to the home page', function () {
    $app = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    expect($app['start_url'])->toBe('/login');

    $this->get($app['start_url'])->assertOk();

    $user = User::factory()->role(Role::WH)->create();
    $this->actingAs($user)->get($app['start_url'])->assertRedirect(route($user->homeRoute()));
});
