<?php

/*
 * US-027 in a browser, at phone width 360 px: «+ منتج», «حسب الطلب» hides the quantity and the opening cost and
 * shows an empty «مدة التجهيز بالأيام»; back to «جاهز», the opening cost; «حفظ» with S-504; «الكمية صفر» filter.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
});

it('US-027 on a phone: the product type switches the stock fields, and a ready product is saved with S-504', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());

    $page = visit('/stock/products')->resize(360, 740);
    $page->assertSee('لا توجد منتجات بعد.')
        ->click('.ph [data-new]')
        ->assertSee('منتج جديد')
        ->assertVisible('#quantity')
        ->assertVisible('#opening_cost')
        ->click('[data-kind] label:has(input[value="made_to_order"])')
        ->assertMissing('#quantity')
        ->assertMissing('#opening_cost')
        ->assertValue('#lead_days', '')
        ->click('[data-kind] label:has(input[value="ready"])')
        ->assertVisible('#quantity')
        ->type('#name', 'أكياس الحنة')
        ->type('#quantity', '0')
        ->type('#opening_cost', '1.250')
        ->type('#prices\\.'.$this->souq->id, '3')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-save]')
        ->assertPathIs('/stock/products')
        ->assertSee(msg('S-504'))
        ->assertSee('أكياس الحنة')
        ->assertNoJavaScriptErrors();

    expect(Product::sole()->only(['quantity', 'avg_cost_fils']))->toBe(['quantity' => 0, 'avg_cost_fils' => 1_250]);
});
