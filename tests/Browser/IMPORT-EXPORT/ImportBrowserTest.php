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
        ->click('[data-next]')->assertPresent('#im-file');
});
