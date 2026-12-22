<?php

/*
 * US-089 in a browser: no connection (W-901, S-901), the inputs kept on the device and offered back
 * with W-950, and a button that creates a movement waiting for the server's answer.
 */

use App\Enums\Role;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/** What this device keeps for the demo form, or null. */
function keptName(): string
{
    return "(() => { const k = Object.keys(localStorage).find(k => k.startsWith('dania.draft.')); return k ? JSON.parse(localStorage.getItem(k)).name : null; })()";
}

it('US-089 AC-1 without a connection W-901 shows, saving is disabled and the inputs stay on the device', function () {
    registerDemoPages();
    $record = User::factory()->role(Role::EM)->create(['name' => 'سلمى']);
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit("/_demo/record/{$record->id}")->resize(360, 740);

    $page->script('Dania.setOffline(true); true');
    $page->assertVisible('#netbar')
        ->assertSeeIn('#netbar', msg('W-901'))
        ->assertScript("document.querySelector('#save').disabled", true)
        ->assertScript("document.querySelector('#confirm').disabled", true)
        ->clear('#name')
        ->type('#name', 'سلمى محمود')
        ->assertScript(keptName(), 'سلمى محمود')
        ->assertValue('#name', 'سلمى محمود');
});

it('US-089 AC-2 when the connection comes back S-901 shows, saving works again and the inputs are intact', function () {
    registerDemoPages();
    $record = User::factory()->role(Role::EM)->create(['name' => 'سلمى']);
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit("/_demo/record/{$record->id}");
    $page->script('Dania.setOffline(true); true');
    $page->clear('#name')->type('#name', 'سلمى محمود');
    $page->script('Dania.setOffline(false); true');

    $page->assertSee(msg('S-901'))
        ->assertMissing('#netbar')
        ->assertScript("document.querySelector('#save').disabled", false)
        ->assertValue('#name', 'سلمى محمود')
        ->click('#save')
        ->assertSee(msg('S-001'))
        ->assertScript(keptName(), null); // saved: nothing kept any more

    expect($record->fresh()->name)->toBe('سلمى محمود');
});

it('US-089 AC-4 «تأكيد» stays disabled until the server answers', function () {
    registerDemoPages();
    $record = User::factory()->create();
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit("/_demo/record/{$record->id}");

    $page->click('#confirm')
        ->assertScript("document.querySelector('#confirm').disabled", true);
    $page->wait(1.5);
    $page->assertScript("document.querySelector('#confirm').disabled", false)
        ->assertNoJavaScriptErrors();
});

it('US-089 W-950 unsaved inputs are offered back on the next visit: «استرجاع» brings them, «تجاهل» forgets them', function () {
    registerDemoPages();
    $record = User::factory()->role(Role::EM)->create(['name' => 'سلمى']);
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit("/_demo/record/{$record->id}");
    $page->clear('#name')->type('#name', 'سلمى محمود');

    $page->navigate("/_demo/record/{$record->id}")
        ->assertSee(msg('W-950'))
        ->click('استرجاع')
        ->assertValue('#name', 'سلمى محمود')
        ->click('#save')
        ->assertSee(msg('S-001'));
    expect($record->fresh()->name)->toBe('سلمى محمود');

    $page->clear('#name')->type('#name', 'نص لن يُحفظ');
    $page->navigate("/_demo/record/{$record->id}")
        ->assertSee(msg('W-950'))
        ->click('تجاهل')
        ->assertValue('#name', 'سلمى محمود')
        ->assertScript(keptName(), null);

    $page->navigate("/_demo/record/{$record->id}")->assertDontSee(msg('W-950'));
});

it('US-089 W-950 after the session ends: E-902, AUTH-01, and after signing in the form is offered back', function () {
    registerDemoPages();
    // Laravel skips the session check (CSRF, 419) in tests; this test needs it as on the real site.
    $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
    {
        protected function runningUnitTests()
        {
            return false;
        }
    });
    $record = User::factory()->role(Role::EM)->create(['name' => 'سلمى']);
    User::factory()->role(Role::AD)->create(['phone' => '962791234567']);

    $page = visit('/login');
    $page->fill('#phone', '0791234567')->fill('#password', UserFactory::PASSWORD)->click('[data-save]')->assertPathIs('/dashboard');
    $page->navigate("/_demo/record/{$record->id}")->clear('#name')->type('#name', 'سلمى محمود');

    // the session ends on the server (the test server also keeps it in memory)
    foreach (File::files(storage_path('framework/sessions')) as $file) {
        File::delete($file->getPathname());
    }
    app('session')->driver()->flush();
    app('auth')->forgetGuards();

    $page->click('#save')->assertSee(msg('E-902'));
    $page->wait(2.5);
    $page->assertPathIs('/login')->assertSee(msg('E-902'));
    expect($record->fresh()->name)->toBe('سلمى');

    $page->fill('#phone', '0791234567')->fill('#password', UserFactory::PASSWORD)->click('[data-save]')
        ->assertPathIs("/_demo/record/{$record->id}")
        ->assertSee(msg('W-950'))
        ->click('استرجاع')
        ->assertValue('#name', 'سلمى محمود');
});

it('US-089 signing out forgets the inputs kept on the device', function () {
    registerDemoPages();
    $record = User::factory()->role(Role::EM)->create(['name' => 'سلمى']);
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit("/_demo/record/{$record->id}")->resize(1280, 800);
    $page->clear('#name')->type('#name', 'سلمى محمود')->assertScript(keptName(), 'سلمى محمود');

    $page->click('[data-avatar]')->click('[data-avatar-menu] [data-logout]')
        ->assertPathIs('/login')
        ->assertScript(keptName(), null);
});
