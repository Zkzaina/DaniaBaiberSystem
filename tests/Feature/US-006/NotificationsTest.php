<?php

/*
 * US-006 · NTF-01 on the server: the bell list (last 10), the full page (filter, load more),
 * open a notice (mark read, go to its screen, E-904 when gone), «تعليم الكل كمقروء», the 90-day limit,
 * warehouse notices without customer data, and the counter refreshing every 60 seconds.
 */

use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Notifications\Bell;
use App\Livewire\Notifications\NotificationsPage;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Notices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function notice(User $u, array $x = []): Notification
{
    // forceFill: created_at and read_at are set by the system, not mass-assigned
    return tap((new Notification)->forceFill($x + ['user_id' => $u->id, 'code' => 'N-14', 'text' => 'جاهزية تجهيز الحجز DB-2026-0001 ليوم 26/12/2026 — 3 صور.', 'link' => '/bookings/1?tab=warehouse']))->save();
}

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

/* ---------- AC-1 ---------- */

it('US-006 AC-1 tapping an unread N-14 marks it read, the counter drops by 1, and BKG-07 opens on «المستودع»', function () {
    $ad = User::factory()->role(Role::AD)->create();
    notice($ad, ['created_at' => now()->subHour()]);
    notice($ad, ['created_at' => now()->subHour()]);
    $n = notice($ad, ['text' => 'جاهزية تجهيز الحجز DB-2026-0124 ليوم 26/12/2026 — 4 صور.', 'link' => '/bookings/124?tab=warehouse']);

    $bell = Livewire::actingAs($ad)->test(Bell::class)->assertSeeHtml('<span class="cnt" data-count>3</span>');
    $bell->call('toggle')->assertSee('جاهزية تجهيز الحجز DB-2026-0124 ليوم 26/12/2026 — 4 صور.')
        ->call('openNotice', $n->id)
        ->assertRedirect(url('/bookings/124?tab=warehouse'));

    expect($n->fresh()->read_at)->not->toBeNull()
        ->and(Notification::badge($ad))->toBe('2');

    // BKG-07 (US-048a) opens on «المستودع»
    $b = Booking::factory()->create();
    Livewire::withQueryParams(['tab' => 'warehouse'])->actingAs($ad)
        ->test(BookingPage::class, ['booking' => $b->id])->assertSet('tab', 'warehouse');
});

it('US-006 AC-1 the same from the full page', function () {
    $em = User::factory()->role(Role::EM)->create();
    $n = notice($em);

    Livewire::actingAs($em)->test(NotificationsPage::class)
        ->call('openNotice', $n->id)
        ->assertRedirect(url('/bookings/1?tab=warehouse'));
    expect(Notification::badge($em))->toBeNull();
});

it('US-006 AC-1 N-14 goes to the staff member and the managers, never to the warehouse', function () {
    $em = User::factory()->role(Role::EM)->create();
    $ad = User::factory()->role(Role::AD)->create();
    $wh = User::factory()->role(Role::WH)->create();

    $sent = Notices::send([$em, $ad, $wh], 'N-14', ['رقم_الحجز' => 'DB-2026-0124', 'التاريخ' => '26/12/2026', 'عدد_الصور' => 4], '/bookings/124?tab=warehouse');

    expect($sent)->toBe(2)
        ->and(Notification::where('user_id', $wh->id)->count())->toBe(0)
        ->and(Notification::where('user_id', $ad->id)->value('text'))->toBe('جاهزية تجهيز الحجز DB-2026-0124 ليوم 26/12/2026 — 4 صور.');
});

it('US-006 AC-1 a notice that is gone shows E-904 and goes nowhere', function () use ($toast) {
    $em = User::factory()->role(Role::EM)->create();
    $mine = notice($em);
    $other = notice(User::factory()->role(Role::EM)->create());
    $old = notice($em, ['created_at' => now()->subDays(91)]);

    $bell = Livewire::actingAs($em)->test(Bell::class)->call('toggle');
    $mine->delete();
    $bell->call('openNotice', $mine->id)->assertDispatched('dania-toast', $toast('E-904'))->assertNoRedirect();
    $bell->call('openNotice', $other->id)->assertDispatched('dania-toast', $toast('E-904'))->assertNoRedirect();
    $bell->call('openNotice', $old->id)->assertDispatched('dania-toast', $toast('E-904'))->assertNoRedirect();

    expect($other->fresh()->read_at)->toBeNull();
});

it('US-006 AC-1 a notice opens only paths inside the system, otherwise the home page', function () {
    $em = User::factory()->role(Role::EM)->create();

    foreach (['https://example.com/x', '//example.com', null] as $link) {
        $n = notice($em, ['link' => $link]);
        Livewire::actingAs($em)->test(Bell::class)->call('openNotice', $n->id)->assertRedirect(route('dsh02'));
    }
});

/* ---------- AC-2 ---------- */

it('US-006 AC-2 «تعليم الكل كمقروء» on the page: counter 0, the notices stay', function () {
    $em = User::factory()->role(Role::EM)->create();
    foreach (range(1, 4) as $i) {
        notice($em, ['text' => "إشعار {$i}"]);
    }

    $page = Livewire::actingAs($em)->test(NotificationsPage::class)->assertSee('تعليم الكل كمقروء');
    $page->call('markAllRead')
        ->assertDontSee('تعليم الكل كمقروء')
        ->assertSee('إشعار 1')->assertSee('إشعار 4');

    expect(Notification::badge($em))->toBeNull()
        ->and(Notification::where('user_id', $em->id)->count())->toBe(4);
    Livewire::actingAs($em)->test(Bell::class)->assertDontSeeHtml('data-count');
});

it('US-006 AC-2 «تعليم الكل كمقروء» in the bell list closes it and empties the counter', function () {
    $em = User::factory()->role(Role::EM)->create();
    $other = User::factory()->role(Role::EM)->create();
    notice($em);
    notice($em);
    notice($other);

    Livewire::actingAs($em)->test(Bell::class)->call('toggle')
        ->assertSeeHtml('data-all')
        ->call('markAllInBell')
        ->assertSet('open', false)
        ->assertDontSeeHtml('data-count');

    expect(Notification::badge($other))->toBe('1'); // only the user's own notices
});

/* ---------- AC-3 ---------- */

it('US-006 AC-3 a warehouse keeper\'s notices hold no customer name, amount or price', function () {
    $wh = User::factory()->role(Role::WH)->create();
    Notices::send($wh, 'N-17', ['التاريخ' => '26/12/2026', 'الوقت' => '4:00 م', 'العدد' => 12], '/warehouse');
    // even a row written around the sender is neither listed nor counted
    Notification::create(['user_id' => $wh->id, 'code' => 'N-24', 'text' => 'تقييم جديد: 5 من 5 للحجز DB-2026-0124 — سلمى خالد 350.000 د.أ', 'link' => '/reviews']);

    expect(Notification::badge($wh))->toBe('1');

    $page = Livewire::actingAs($wh)->test(NotificationsPage::class);
    $bell = Livewire::actingAs($wh)->test(Bell::class)->call('toggle');
    foreach ([$page->html(), $bell->html()] as $html) {
        expect($html)->toContain('مهمة تجهيز جديدة ليوم 26/12/2026 الساعة 4:00 م (12 أغراض).')
            ->not->toContain('سلمى')->not->toContain('د.أ')->not->toContain('350');
    }
});

it('US-006 AC-3 only task, shipment and return notices can be sent to the warehouse', function () {
    $wh = User::factory()->role(Role::WH)->create();

    foreach (['N-13', 'N-14', 'N-15', 'N-16', 'N-19', 'N-20', 'N-21', 'N-22', 'N-23', 'N-24', 'N-27', 'N-32'] as $code) {
        expect(Notices::send($wh, $code, []))->toBe(0);
    }
    foreach (Notification::FOR_WAREHOUSE as $code) {
        expect(Notices::send($wh, $code, []))->toBe(1);
    }
});

/* ---------- AC-4 ---------- */

it('US-006 AC-4 a notice created 91 days ago is not shown or counted', function () {
    $em = User::factory()->role(Role::EM)->create();
    notice($em, ['text' => 'قبل 91 يوماً', 'created_at' => now()->subDays(91)]);
    notice($em, ['text' => 'قبل 89 يوماً', 'created_at' => now()->subDays(89)]);

    Livewire::actingAs($em)->test(NotificationsPage::class)->assertSee('قبل 89 يوماً')->assertDontSee('قبل 91 يوماً');
    Livewire::actingAs($em)->test(Bell::class)->call('toggle')->assertSee('قبل 89 يوماً')->assertDontSee('قبل 91 يوماً');
    expect(Notification::badge($em))->toBe('1');
});

/* ---------- AC-5 ---------- */

it('US-006 AC-5 with no notices the bell list reads «لا توجد إشعارات.» and shows no counter', function () {
    $em = User::factory()->role(Role::EM)->create();

    Livewire::actingAs($em)->test(Bell::class)
        ->assertDontSeeHtml('data-count')
        ->call('toggle')
        ->assertSee('لا توجد إشعارات.')
        ->assertDontSee('تعليم الكل كمقروء')
        ->assertSee('كل الإشعارات');

    $this->actingAs($em)->get('/notifications')->assertOk()->assertSee('لا توجد إشعارات.')->assertDontSee('data-count', false);
});

/* ---------- AC-6 ---------- */

it('US-006 AC-6 the counter asks the server every 60 seconds and shows a new notice', function () {
    $em = User::factory()->role(Role::EM)->create();

    $bell = Livewire::actingAs($em)->test(Bell::class)->assertDontSeeHtml('data-count');
    expect($bell->html())->toContain('wire:poll.60s');

    Notices::send($em, 'N-14', ['رقم_الحجز' => 'DB-2026-0001', 'التاريخ' => '26/12/2026', 'عدد_الصور' => 2]);
    $bell->call('$refresh')->assertSeeHtml('<span class="cnt" data-count>1</span>');
});

/* ---------- NTF-01 list and page ---------- */

it('US-006 NTF-01 the bell lists the newest 10 with icon, text, «منذ…» and the unread dot', function () {
    $em = User::factory()->role(Role::EM)->create();
    foreach (range(1, 12) as $i) {
        notice($em, ['text' => "إشعار رقم {$i}.", 'created_at' => now()->subMinutes(100 - $i)]);
    }
    notice($em, ['text' => 'إشعار مقروء.', 'read_at' => now(), 'created_at' => now()->subMinutes(5)]);

    $html = Livewire::actingAs($em)->test(Bell::class)->call('toggle')->html();

    expect(substr_count($html, 'data-ntf='))->toBe(10)
        ->and(strpos($html, 'إشعار مقروء.'))->toBeLessThan(strpos($html, 'إشعار رقم 12.'))
        ->and($html)->not->toContain('إشعار رقم 3.')
        ->and($html)->toContain('منذ 5 دقائق')
        ->and($html)->toContain('class="ni read"')
        ->and(substr_count($html, 'غير مقروء'))->toBe(9);
});

it('US-006 NTF-01 the page shows 25, then 25 more with «تحميل المزيد», newest first', function () {
    $em = User::factory()->role(Role::EM)->create();
    foreach (range(1, 30) as $i) {
        notice($em, ['text' => "إشعار رقم {$i}.", 'created_at' => now()->subMinutes(100 - $i)]);
    }

    $page = Livewire::actingAs($em)->test(NotificationsPage::class);
    expect(substr_count($page->html(), 'data-ntf='))->toBe(25)->and($page->html())->toContain('تحميل المزيد')
        ->and($page->html())->toContain('إشعار رقم 30.')->not->toContain('إشعار رقم 5.');

    $page->call('loadMore');
    expect(substr_count($page->html(), 'data-ntf='))->toBe(30)->and($page->html())->not->toContain('تحميل المزيد');
});

it('US-006 NTF-01 «غير المقروء» keeps only unread notices and stays for the session', function () {
    $em = User::factory()->role(Role::EM)->create();
    notice($em, ['text' => 'جديد']);
    notice($em, ['text' => 'قديم مقروء', 'read_at' => now()]);

    Livewire::actingAs($em)->test(NotificationsPage::class)
        ->call('showOnly', true)
        ->assertSee('جديد')->assertDontSee('قديم مقروء');

    Livewire::actingAs($em)->test(NotificationsPage::class)->assertSet('unreadOnly', true)
        ->call('markAllRead')
        ->assertSee('لا توجد نتائج مطابقة.')->assertSee('مسح البحث والفلاتر')
        ->call('showOnly', false)
        ->assertSee('جديد')->assertSee('قديم مقروء');
});

it('US-006 NTF-01 every internal role opens the page and its own bell', function (Role $role) {
    $u = User::factory()->role($role)->create();

    $this->actingAs($u)->get('/notifications')->assertOk()->assertSee('الإشعارات')->assertSee('data-bell', false)->assertDontSee('قيد البناء');
})->with([Role::SA, Role::AD, Role::EM, Role::WH]);

it('US-006 NTF-01 «منذ…» counts minutes, hours and days as the prototype does', function () {
    expect(AmmanTime::ago(now()))->toBe('الآن')
        ->and(AmmanTime::ago(now()->subMinute()))->toBe('منذ دقيقة')
        ->and(AmmanTime::ago(now()->subMinutes(5)))->toBe('منذ 5 دقائق')
        ->and(AmmanTime::ago(now()->subMinutes(25)))->toBe('منذ 25 دقيقة')
        ->and(AmmanTime::ago(now()->subHours(6)))->toBe('منذ 6 ساعات')
        ->and(AmmanTime::ago(now()->subHours(20)))->toBe('منذ 20 ساعة')
        ->and(AmmanTime::ago(now()->subDay()))->toBe('منذ يوم')
        ->and(AmmanTime::ago(now()->subDays(5)))->toBe('منذ 5 أيام')
        ->and(AmmanTime::ago(now()->subDays(40)))->toBe('منذ 40 يوماً');
});

it('US-006 NTF-01 the notice texts are the FSD texts', function () {
    expect(trans('notifications.N-14', [], 'ar'))->toBe('جاهزية تجهيز الحجز {رقم_الحجز} ليوم {التاريخ} — {عدد_الصور} صور.{ ملاحظة: الملاحظة}')   // the note: US-056
        ->and(trans('notifications.N-17', [], 'ar'))->toBe('مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).');
});

it('US-006 NTF-01 BKG-07 is not open to the warehouse', function () {
    $this->actingAs(User::factory()->role(Role::WH)->create())->get('/bookings/1')->assertForbidden();
});
