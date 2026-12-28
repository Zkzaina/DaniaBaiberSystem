<?php

/* US-033 in a browser: the titles above the lines of SUP-05 never cover the save bar, and SUP-04 fits a 360 px phone. */

use App\Enums\Role;
use App\Models\Purchase;
use App\Models\User;
use App\Support\PurchaseOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->role(Role::AD)->create()));

it('US-033 SUP-05 on a phone hides the titles of the lines; on a computer they stand in place', function () {
    $page = visit('/purchases/new')->resize(360, 740);
    $page->assertScript("getComputedStyle(document.querySelector('.plhead')).display", 'none')
        ->assertScript('document.documentElement.scrollWidth <= 360', true);

    $page->resize(1280, 800)
        ->assertScript("getComputedStyle(document.querySelector('.plhead')).display", 'flex')
        ->assertScript("getComputedStyle(document.querySelector('.plhead')).position", 'static')
        ->assertNoJavaScriptErrors();
});

it('US-033 SUP-04 fits a 360 px phone with a late order that is not paid', function () {
    $po = Purchase::factory()->create(['order_date' => now()->subDays(9), 'expected_date' => now()->subDays(4)]);
    PurchaseOrders::createPayable($po);

    visit('/purchases')->resize(360, 740)
        ->assertSee('متأخرة')->assertSee('غير مدفوع')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});
