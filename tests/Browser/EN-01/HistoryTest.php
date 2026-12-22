<?php

/*
 * EN-01f in a browser: the «السجل» tab (CMP-15) on a 360 px phone scrolls inside its card,
 * and phone numbers keep their order inside the Arabic table.
 */

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('EN-01f the «السجل» tab fits a 360 px phone and keeps phone numbers in order', function () {
    registerDemoPages();
    $u = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'phone' => '962791234567']);
    $manager = User::factory()->role(Role::AD)->create();
    $this->actingAs($manager);
    $u->update(['phone' => '962781112222']);

    $page = visit("/_demo/history/{$u->id}");

    $page->resize(360, 740)
        ->assertSee('القيمة السابقة')
        ->assertSee('079 123 4567')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("getComputedStyle(document.querySelector('[data-history] bdi')).direction", 'ltr')
        ->assertNoJavaScriptErrors();
});
