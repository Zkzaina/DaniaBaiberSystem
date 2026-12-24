<?php

/*
 * US-020 in a browser, at phone width 360 px: CUS-01 cards, «+ عميل» and «⋮ ← تعديل» open CUS-02 and the list shows
 * the change, «⋮ ← حذف» asks C-002, a card opens CUS-03 with its tabs; EM has no «حذف».
 */

use App\Enums\CreditDirection;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => registerDemoPages());

it('US-020 on a phone: add, edit and delete from CUS-01', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create());
    $c = Customer::factory()->create(['name' => 'سلمى', 'phone' => '962781111111']);

    $page = visit('/customers')->resize(360, 740)
        ->assertSee('العملاء')->assertVisible('[data-card="'.$c->id.'"]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true);

    $page->click('[data-new]')->assertVisible('[data-customer-form] .ov')
        ->typeSlowly('#name', 'هبة', 20)->typeSlowly('#phone', '0791234567', 20)
        ->click('[data-customer-form] [data-save]')
        ->assertSee(msg('S-301'))->assertSee('هبة');

    $page->click('[data-card="'.$c->id.'"] [data-kebab]')->click('[data-card="'.$c->id.'"] [data-edit]')
        ->assertValue('#name', 'سلمى')->clear('#name')->typeSlowly('#name', 'سلمى العمري', 20)
        ->click('[data-customer-form] [data-save]')
        ->assertSee('سلمى العمري');

    $page->click('[data-card="'.$c->id.'"] [data-kebab]')->click('[data-card="'.$c->id.'"] [data-delete]')
        ->assertSee(msg('C-002', ['الاسم' => 'سلمى العمري']))
        ->click('.ov.cf [data-ok]')
        ->assertSee(msg('S-002'))
        ->assertMissing('[data-card="'.$c->id.'"]')
        ->assertNoJavaScriptErrors();
    expect($c->fresh()->trashed())->toBeTrue();
});

it('US-020 AC-4 on a phone: a card opens CUS-03; «سجل الرصيد» shows +100 then −60 and 40; EM sees no «حذف» or «السجل»', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());
    $c = Customer::factory()->create(['name' => 'رهف', 'phone' => '962791234567']);
    $b = Booking::factory()->create(['customer_id' => $c->id]);
    CreditEntry::create(['customer_id' => $c->id, 'direction' => CreditDirection::In, 'amount_fils' => 100_000, 'note' => 'عربون حجز ملغى'])
        ->forceFill(['created_at' => now()->subDay()])->save();
    CreditEntry::create(['customer_id' => $c->id, 'booking_id' => $b->id, 'direction' => CreditDirection::Out, 'amount_fils' => 60_000, 'note' => 'استخدام في دفعة']);

    $page = visit('/customers')->resize(360, 740)
        ->assertMissing('[data-delete]')
        ->click('[data-card="'.$c->id.'"]')
        ->assertPathIs('/customers/'.$c->id)
        ->assertSee('رهف')->assertSee($b->number)
        ->assertMissing('[data-delete]')->assertMissing('[data-tab="log"]');

    $page->click('[data-tab="credit"]')
        ->assertSeeIn('[data-pane="credit"]', '−60 د.أ')
        ->assertSeeIn('[data-pane="credit"]', '+100 د.أ')
        ->assertSeeIn('[data-fig="credit"]', '40 د.أ')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});
