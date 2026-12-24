<?php

/*
 * US-025 AC-3 in a browser, at phone width 360 px (review: hover does not work on a phone): the ⚠ of a package
 * holding an inactive service carries W-651 as its tooltip and accessible label, and a tap shows it.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
});

it('US-025 AC-3 on a phone: the ⚠ of a package with an inactive service shows W-651 on tap', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());
    $band = Service::factory()->inactive()->create(['name' => 'زفة شعبية']);
    Package::factory()->withItems([[Kosha::factory()->create()], [$band]])->create(['name' => 'البكج الفضي']);
    $w = msg('W-651', ['الأسماء' => 'زفة شعبية']);

    $page = visit('/catalogue/packages')->resize(360, 740);
    $page->assertSee('البكج الفضي')
        ->assertAttribute('.only-mob [data-w651]', 'aria-label', $w)
        ->assertAttribute('.only-mob [data-w651]', 'title', $w)
        ->click('.only-mob [data-w651]')
        ->assertSee($w)
        ->assertPathIs('/catalogue/packages');
});
