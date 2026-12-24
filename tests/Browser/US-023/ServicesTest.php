<?php

/*
 * US-023 in a browser, at phone width 360 px: «+ خدمة», a price per branch, «يظهر على الموقع» with «السعر المعروض»
 * filled from the lowest price, «حفظ» with S-651 back on CAT-01; the row «⋮» «نسخ» with S-654 and «تعطيل» with C-504.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
});

it('US-023 on a phone: a new service with both prices is saved with S-651; the website switch fills «السعر المعروض»', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());

    $page = visit('/catalogue/services')->resize(360, 740);
    $page->assertSee('لا توجد خدمات بعد.')
        ->click('.ph [data-new]')
        ->assertSee('خدمة جديدة')
        ->type('#name', 'Zaffa')
        ->type('#prices\\.'.$this->souq->id, '120')
        ->type('#prices\\.'.$this->mall->id, '100')
        ->click('#show_on_website')
        ->assertSee('طريقة عرض السعر')
        ->assertValue('#display_price', '100')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('#show_on_website')
        ->assertDontSee('طريقة عرض السعر')
        ->click('[data-save]')
        ->assertPathIs('/catalogue/services')
        ->assertSee(msg('S-651'))
        ->assertSee('Zaffa')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();

    expect(Service::sole()->priceMap())->toEqual([$this->souq->id => 120_000, $this->mall->id => 100_000]);
});

it('US-023 «⋮» «نسخ» opens «(نسخة)» and saves it with S-654; «⋮» «تعطيل» asks C-504', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create());
    $s = Service::factory()->withPrices(50_000)->create(['name' => 'Photo']);

    $page = visit('/catalogue/services')->resize(360, 740);
    $page->click('[data-card="'.$s->id.'"] [data-kebab]')
        ->click('[data-card="'.$s->id.'"] [data-copy]')
        ->assertPathIs('/catalogue/services/new')
        ->assertSee('نسخة غير محفوظة من «Photo»')
        ->assertValue('#name', 'Photo (نسخة)')
        ->click('[data-save]')
        ->assertPathIs('/catalogue/services')
        ->assertSee(msg('S-654', ['الاسم' => 'Photo (نسخة)']))
        ->click('[data-card="'.$s->id.'"] [data-kebab]')
        ->click('[data-card="'.$s->id.'"] [data-disable]')
        ->assertSee(msg('C-504', ['الاسم' => 'Photo']))
        ->click('.ov.cf [data-ok]')
        ->assertSee(msg('S-352', ['الاسم' => 'Photo']))
        ->assertNoJavaScriptErrors();

    expect(Service::count())->toBe(2)->and($s->fresh()->is_active)->toBeFalse();
});
