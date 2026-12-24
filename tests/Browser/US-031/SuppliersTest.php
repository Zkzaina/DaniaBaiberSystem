<?php

/*
 * US-031 in a browser, at phone width 360 px: «+ مورد» with W-601 under the empty phone field, hidden while a
 * number is typed and shown again when it is cleared; WhatsApp follows the phone; «حفظ» with S-601;
 * then the row «⋮» «تعطيل» with C-603.
 */

use App\Enums\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
});

it('US-031 on a phone: a new supplier with W-601 while the phone is empty, saved with S-601, then disabled after C-603', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());

    $page = visit('/suppliers')->resize(360, 740);
    $page->assertSee('لا يوجد موردون بعد.')
        ->click('.ph [data-new]')
        ->assertSee('مورد جديد')
        ->assertVisible('[data-w601]')
        ->type('#name', 'زهور الشمال')
        ->type('#supplies', 'ورد')
        ->type('#phone', '0791234567')
        ->assertMissing('[data-w601]')
        ->assertValue('#whatsapp', '0791234567')
        ->clear('#phone')
        ->assertVisible('[data-w601]')
        ->type('#phone', '0791234567')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-supplier-form] [data-save]')
        ->assertSee(msg('S-601'))
        ->assertMissing('[data-supplier-form] .ov')
        ->assertSee('زهور الشمال');

    $s = Supplier::sole();
    expect($s->only('phone', 'whatsapp', 'supplies'))->toBe(['phone' => '962791234567', 'whatsapp' => '962791234567', 'supplies' => 'ورد']);

    $page->click('[data-card="'.$s->id.'"] [data-kebab]')
        ->click('[data-card="'.$s->id.'"] [data-disable]')
        ->assertSee(msg('C-603', ['الاسم' => 'زهور الشمال']))
        ->click('.ov.cf [data-ok]')
        ->assertSee(msg('S-352', ['الاسم' => 'زهور الشمال']))
        ->assertVisible('[data-card="'.$s->id.'"] .st-draft')
        ->assertNoJavaScriptErrors();

    expect($s->fresh()->is_active)->toBeFalse();
});
