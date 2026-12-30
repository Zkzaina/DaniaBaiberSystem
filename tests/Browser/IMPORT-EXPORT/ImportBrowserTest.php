<?php

/*
 * «استيراد» beside «تصدير» on a phone of 360 px (Leen, 30-12-2026). The upload and the last step are in the feature
 * test: the server of the browser tests takes no uploaded file.
 */

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('IMPORT-EXPORT on a phone: «استيراد» of the bookings list opens the template of the bookings', function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->actingAs(User::factory()->role(Role::AD)->create());

    visit('/bookings')->resize(360, 740)
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-import-list]')->assertSee('تنزيل القالب')->assertVisible('[data-export]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-next]')->assertPresent('#im-file')
        ->click('[data-step-back]')->assertPresent('[data-step="2"]')->assertPathIs('/settings/import')   // one step, not out of the page
        ->click('[data-step-back]')->wait(1)->assertPathIs('/bookings');
});

it('IMPORT-EXPORT on a phone: «استيراد» stays inside the screen on the other lists', function () {
    registerDemoPages();
    $this->actingAs(User::factory()->role(Role::AD)->create());

    foreach (['/suppliers', '/catalogue/koshas', '/purchases', '/finance/income', '/finance/payments', '/settings/lists'] as $url) {
        visit($url)->resize(360, 740)->assertVisible('[data-export]')->assertVisible('[data-import-list]')
            ->assertScript('document.documentElement.scrollWidth <= 360', true);
    }
    visit('/settings/import')->resize(360, 740)->assertVisible('[data-kind="lists"]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true);
});
