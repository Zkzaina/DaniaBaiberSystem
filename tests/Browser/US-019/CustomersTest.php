<?php

/*
 * US-019 in a browser, at phone width 360 px: what only the page does — WhatsApp follows the phone until it is
 * edited (BR-100), E-301 when the phone field is left with «فتح ملفه», C-001 on «إلغاء», and in the picker
 * «+ عميل جديد» in the short mode, C-301 «اختيار العميل», and the new customer coming back chosen.
 */

use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    Route::middleware(['web', 'auth'])->get('/_demo/customers', fn () => view('fixtures::customers', ['editId' => request('edit')]));
    $this->actingAs(User::factory()->role(Role::EM)->create());
});

it('US-019 AC-1 AC-5 on a phone: WhatsApp follows the phone, E-301 on leaving the field, «فتح ملفه» asks C-001', function () {
    $um = Customer::factory()->create(['name' => 'أم أحمد', 'phone' => '962791234567']);
    $other = Customer::factory()->create(['name' => 'سلمى', 'phone' => '962781111111', 'whatsapp' => '962781111111']);

    $page = visit('/_demo/customers?edit='.$other->id)->resize(360, 740);
    $page->click('[data-edit-first]')
        ->assertVisible('[data-customer-form] .ov')
        ->assertSee('تعديل العميل')
        ->assertValue('#whatsapp', '078 111 1111');

    $page->clear('#phone')->typeSlowly('#phone', '0791234567', 20)
        ->assertValue('#whatsapp', '0791234567')                   // follows the phone on edit too
        ->click('#name')
        ->assertSee(msg('E-301', ['الاسم' => 'أم أحمد']))
        ->assertVisible('[data-open-file]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true);

    $page->click('[data-open-file]')
        ->assertSee(msg('C-001'))
        ->click('.ov.cf [data-ok]')
        ->assertPathIs('/customers/'.$um->id);
    expect($other->fresh()->phone)->toBe('962781111111');
});

it('US-019 a WhatsApp number typed by hand stops following the phone; «إلغاء» with changes asks C-001', function () {
    $page = visit('/_demo/customers')->resize(360, 740);
    $page->click('[data-customer-picker] [data-q]')->click('[data-new]')
        ->assertVisible('[data-customer-form] .ov')
        ->assertMissing('#whatsapp');                                  // short mode: name and phone only
    $page->click('[data-customer-form] [data-cancel]')->assertMissing('[data-customer-form] .ov');

    $page->script("Livewire.dispatch('open-customer-form', {})");
    $page->assertVisible('#whatsapp')
        ->typeSlowly('#phone', '079', 20)->assertValue('#whatsapp', '079')
        ->type('#whatsapp', '0795')
        ->typeSlowly('#phone', '1234567', 20)->assertValue('#whatsapp', '0795')
        ->click('[data-customer-form] [data-cancel]')
        ->assertSee(msg('C-001'))
        ->click('.ov.cf [data-cancel]')
        ->assertVisible('[data-customer-form] .ov')
        ->assertNoJavaScriptErrors();
});

it('US-019 AC-4 CMP-10: a new customer from the picker comes back chosen; an existing number offers C-301', function () {
    $um = Customer::factory()->create(['name' => 'أم أحمد', 'phone' => '962791234567']);

    $page = visit('/_demo/customers')->resize(360, 740);
    $page->typeSlowly('[data-customer-picker] [data-q]', 'أم سليم', 30)
        ->assertSee('+ عميل جديد')->assertSee('بدون عميل')
        ->click('[data-new]')
        ->assertValue('#name', 'أم سليم')
        ->typeSlowly('#phone', '0781234567', 20)
        ->click('[data-customer-form] [data-save]')
        ->assertSee(msg('S-301'))
        ->assertMissing('[data-customer-form] .ov')
        ->assertSeeIn('[data-chosen]', 'أم سليم')
        ->assertSeeIn('[data-chosen]', '078 123 4567');

    $page->click('[data-change]')
        ->typeSlowly('[data-customer-picker] [data-q]', 'منى', 30)
        ->click('[data-new]')
        ->typeSlowly('#phone', '0791234567', 20)
        ->click('[data-customer-form] [data-save]')
        ->assertSee(msg('C-301', ['الاسم' => 'أم أحمد']))
        ->assertSeeIn('.ov.cf [data-ok]', 'اختيار العميل')
        ->click('.ov.cf [data-ok]')
        ->assertMissing('[data-customer-form] .ov')
        ->assertSeeIn('[data-chosen]', 'أم أحمد')
        ->assertNoJavaScriptErrors();
    expect(Customer::count())->toBe(2)->and($um->fresh()->name)->toBe('أم أحمد');
});
