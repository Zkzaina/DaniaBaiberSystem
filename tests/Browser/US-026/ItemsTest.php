<?php

/*
 * US-026 in a browser, at phone width 360 px: «+ غرض» with «المستودع» and 1 by default, both prices, «حفظ» with
 * S-504 back on INV-01; then the quantity changed in the form, and «⋮» «تعطيل» with C-504 and S-504.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\StockLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
});

it('US-026 on a phone: a new item is saved with S-504, then its quantity is changed and it is disabled', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());

    $page = visit('/stock/items')->resize(360, 740);
    $page->assertSee('لا توجد أغراض بعد.')
        ->click('.ph [data-new]')
        ->assertPathIs('/stock/items/new')
        ->assertSee('غرض جديد')
        ->assertSelected('#location_id', (string) StockLocation::warehouse()->id)
        ->assertValue('#quantity', '1')
        ->type('#name', 'Chairs')
        ->clear('#quantity')->type('#quantity', '20')
        ->type('#prices\\.'.$this->souq->id, '10')
        ->type('#prices\\.'.$this->mall->id, '12')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-save]')
        ->assertPathIs('/stock/items')
        ->assertSee(msg('S-504'))
        ->assertSee('Chairs')
        ->assertScript('document.documentElement.scrollWidth <= 360', true);

    $item = InventoryItem::sole();
    $page->click('[data-card="'.$item->id.'"]')
        ->assertPathIs('/stock/items/'.$item->id)
        ->clear('#quantity')->type('#quantity', '18')
        ->click('[data-save]')
        ->assertPathIs('/stock/items')
        ->click('[data-card="'.$item->id.'"] [data-kebab]')
        ->click('[data-card="'.$item->id.'"] [data-disable]')
        ->assertSee(msg('C-504', ['الاسم' => 'Chairs']))
        ->click('.ov.cf [data-ok]')
        ->assertMissing('[data-card="'.$item->id.'"]')   // the «نشط» list no longer shows it
        ->assertSee(msg('S-504'))
        ->assertNoJavaScriptErrors();

    expect($item->fresh()->quantity)->toBe(18)->and($item->fresh()->is_active)->toBeFalse();
});
