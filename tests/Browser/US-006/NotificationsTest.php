<?php

/*
 * US-006 in a browser on a 360 px phone: the bell list, opening a notice, «تعليم الكل كمقروء»,
 * the full page with its filter, and the counter refreshing without reloading the page.
 */

use App\Enums\Role;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => registerDemoPages());

function seedNotice(User $u, array $x = []): Notification
{
    return tap((new Notification)->forceFill($x + ['user_id' => $u->id, 'code' => 'N-14', 'text' => 'جاهزية تجهيز الحجز DB-2026-0124 ليوم 26/12/2026 — 4 صور.', 'link' => '/bookings/124?tab=warehouse']))->save();
}

it('US-006 AC-1 on a phone: the bell list opens, the N-14 notice opens BKG-07 and the counter drops by 1', function () {
    $ad = User::factory()->role(Role::AD)->create();
    seedNotice($ad, ['text' => 'تم تأكيد إرجاع أغراض الحجز DB-2026-0100.', 'code' => 'N-15', 'created_at' => now()->subHours(2)]);
    seedNotice($ad, ['created_at' => now()->subMinutes(5)]);
    $this->actingAs($ad);

    $page = visit('/dashboard')->resize(360, 740);

    $page->assertSeeIn('[data-bell] .cnt', '2')
        ->click('[data-bell]')
        ->assertVisible('[data-bell-list]')
        ->assertSee('منذ 5 دقائق')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('جاهزية تجهيز الحجز DB-2026-0124 ليوم 26/12/2026 — 4 صور.')
        ->assertPathIs('/bookings/124')
        ->assertQueryStringHas('tab', 'warehouse')
        ->assertSee('تفاصيل الحجز')
        ->assertSeeIn('[data-bell] .cnt', '1')
        ->assertNoJavaScriptErrors();
});

it('US-006 AC-2 «تعليم الكل كمقروء» in the bell list empties the counter; the notices stay on the page', function () {
    $em = User::factory()->role(Role::EM)->create();
    seedNotice($em);
    seedNotice($em, ['text' => 'إشعار ثانٍ.']);
    $this->actingAs($em);

    $page = visit('/today')->resize(360, 740);

    $page->click('[data-bell]')
        ->click('[data-bell-list] [data-all]')
        ->assertMissing('[data-bell-list]')
        ->assertMissing('[data-bell] .cnt')
        ->click('[data-bell]')
        ->click('[data-all-page]')
        ->assertPathIs('/notifications')
        ->assertSee('إشعار ثانٍ.')
        ->assertDontSee('تعليم الكل كمقروء');
});

it('US-006 NTF-01 the page filter «غير المقروء» and «تحميل المزيد»', function () {
    $em = User::factory()->role(Role::EM)->create();
    foreach (range(1, 27) as $i) {
        seedNotice($em, ['text' => "إشعار رقم {$i}.", 'read_at' => $i <= 20 ? now() : null, 'created_at' => now()->subMinutes(100 - $i)]);
    }
    $this->actingAs($em);

    $page = visit('/notifications')->resize(360, 740);

    $page->assertCount('[data-ntf]', 25)
        ->click('[data-load-more]')
        ->assertCount('[data-ntf]', 27)
        ->assertMissing('[data-load-more]')
        ->click('[data-f="unread"]')
        ->assertCount('[data-ntf]', 7)
        ->assertAttribute('[data-f="unread"]', 'aria-pressed', 'true')
        ->click('[data-all]')
        ->assertSee('لا توجد نتائج مطابقة.')
        ->click('مسح البحث والفلاتر')
        ->assertCount('[data-ntf]', 25)
        ->assertNoJavaScriptErrors();
});

it('US-006 AC-5 no notices: «لا توجد إشعارات.» in the list and no counter', function () {
    $this->actingAs(User::factory()->role(Role::WH)->create());

    visit('/warehouse')->resize(360, 740)
        ->assertMissing('[data-bell] .cnt')
        ->click('[data-bell]')
        ->assertSeeIn('[data-bell-list]', 'لا توجد إشعارات.');
});

it('US-006 AC-6 a new notice shows on the counter without reloading the page', function () {
    $em = User::factory()->role(Role::EM)->create();
    $this->actingAs($em);

    $page = visit('/today')->resize(360, 740)->assertMissing('[data-bell] .cnt');

    seedNotice($em);
    // the poll that runs every 60 s (wire:poll.60s), triggered now instead of waiting a minute
    $page->assertAttribute('[data-bell]', 'aria-label', 'الإشعارات')
        ->script("Livewire.find(document.querySelector('.bell-w').closest('[wire\\\\:id]').getAttribute('wire:id')).\$refresh(); true");
    $page->assertSeeIn('[data-bell] .cnt', '1');
});
