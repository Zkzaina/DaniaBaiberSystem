<?php

/*
 * US-007 in a browser: the header icon and Ctrl+K open the window, one character sends nothing,
 * «فاطمه» finds «فاطمة» and her bookings, a result opens its screen, Esc and «×» close. Phone width 360 px.
 */

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => registerDemoPages());

/** Ctrl+K as the page receives it (a real Ctrl+K is taken by the test browser itself). */
const CTRL_K = "document.body.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, bubbles: true })), true";

/** Livewire requests the page has sent so far. */
const LIVEWIRE_CALLS = "performance.getEntriesByType('resource').filter((e) => e.name.includes('livewire') && e.name.includes('update')).length";

it('US-007 AC-1 and AC-2 on a phone: one character sends nothing, «فاطمه» finds «فاطمة» and her two bookings', function () {
    $em = User::factory()->role(Role::EM)->create();
    $fatima = Customer::factory()->create(['name' => 'فاطمة']);
    $b1 = Booking::factory()->create(['customer_id' => $fatima->id]);
    $b2 = Booking::factory()->create(['customer_id' => $fatima->id]);
    $this->actingAs($em);

    $page = visit('/notifications')->resize(360, 740);
    $page->click('[data-search]')
        ->assertVisible('[data-search-window] .ov')
        ->assertSee('اكتبي حرفين على الأقل للبحث.')
        ->typeSlowly('[data-q]', 'ف', 50)
        ->wait(0.8);
    expect($page->script(LIVEWIRE_CALLS))->toBe(0);                  // AC-2: no request for one character

    $page->typeSlowly('[data-q]', 'اطمه', 50)
        ->assertSee($b1->number)->assertSee($b2->number)
        ->assertVisible('[data-group="customer"]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
    expect($page->script(LIVEWIRE_CALLS))->toBe(1);                  // one request, after typing stopped

    $page->click('[data-group="customer"] [data-result]')
        ->assertPathIs('/customers/'.$fatima->id)
        ->assertSee('سجل الرصيد');                                     // CUS-03 (US-020)
});

it('US-007 Ctrl+K opens the window on a computer; Esc and «×» close it', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit('/notifications')->resize(1280, 800)->assertMissing('[data-search-window] .ov');
    $page->script(CTRL_K);
    $page->assertVisible('[data-search-window] .ov')
        ->keys('[data-q]', 'Escape')
        ->assertMissing('[data-search-window] .ov')
        ->click('[data-search]')
        ->assertVisible('[data-search-window] .ov')
        ->wait(0.3)
        ->assertScript("document.activeElement.matches('[data-q]')", true)
        ->click('[data-search-window] [data-search-close]')
        ->assertMissing('[data-search-window] .ov')
        ->assertPathIs('/notifications');
});

it('US-007 AC-5 the warehouse keeper has no search icon and Ctrl+K does nothing', function () {
    $this->actingAs(User::factory()->role(Role::WH)->create());

    $page = visit('/warehouse')->resize(360, 740)->assertMissing('[data-search]');
    $page->script(CTRL_K);
    $page->assertMissing('[data-search-window]')
        ->assertNoJavaScriptErrors();
});
