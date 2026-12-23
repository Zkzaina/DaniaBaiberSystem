<?php

/*
 * US-088 in a browser: the bottom bar on a 360 px phone and the side menu from 1024 px (CMP-01),
 * «→» with C-001, the bell, the avatar menu with «تسجيل الخروج», and «المزيد».
 */

use App\Enums\Role;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('US-088 AC-1 on a 360 px phone the manager sees the bottom bar and no side menu; from 1024 px the side menu folds', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit('/dashboard');

    $page->resize(360, 740)
        ->assertVisible('[data-bottom-bar]')
        ->assertMissing('aside.side')
        ->assertScript('[...document.querySelectorAll(".bbar [data-go] span")].map(s => s.textContent).join("|")', 'لوحة التحكم|الحجوزات|حجز جديد|التقويم|المزيد')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();

    $page->resize(1280, 800)
        ->assertVisible('aside.side')
        ->assertMissing('[data-bottom-bar]')
        ->assertScript('document.querySelector("aside.side").getBoundingClientRect().left > 600', true) // on the right (RTL)
        ->click('[data-collapse]')
        ->assertScript('document.querySelector("aside.side").getBoundingClientRect().width < 100', true)
        ->assertScript("localStorage.getItem('dania.sideCol')", '1');
});

it('US-088 AC-2 the warehouse keeper\'s phone bar ends with «حسابي», and the header has the bell and no search', function () {
    $this->actingAs(User::factory()->role(Role::WH)->create());

    visit('/warehouse')->resize(360, 740)
        ->assertScript('[...document.querySelectorAll(".bbar [data-go] span")].map(s => s.textContent).join("|")', 'مهامي|الشحنات|أغراض المستودع|التقويم|حسابي')
        ->assertVisible('[data-bell]')
        ->assertMissing('[data-search]')
        ->assertNoJavaScriptErrors();
});

it('US-088 AC-3 «→» with unsaved changes asks C-001; «متابعة التعديل» stays, «الخروج دون حفظ» goes back', function () {
    registerDemoPages();
    $this->actingAs(User::factory()->role(Role::EM)->create());

    $page = visit('/customers')->resize(1280, 800);
    $page->click('.snav [data-go="FRL-01"]')->assertPathIs('/freelancers');
    $page->script("location.href = '/_demo/shell-form'; true"); // a link from /freelancers, as a real screen would have
    $page->assertSee('نموذج تجريبي')->assertPathIs('/_demo/shell-form');

    $page->type('#nm', 'سلمى')
        ->click('[data-back]')
        ->assertSee('لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟')
        ->click('متابعة التعديل')
        ->assertPathIs('/_demo/shell-form')
        ->assertValue('#nm', 'سلمى')
        ->click('[data-back]')
        ->click('الخروج دون حفظ')
        ->assertPathIs('/freelancers');
});

it('US-088 AC-3 «→» with no earlier screen opens the role\'s home page', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());

    visit('/notifications')
        ->click('[data-back]')
        ->assertPathIs('/today')
        ->assertNoJavaScriptErrors();
});

it('US-088 AC-4 the bell shows «99+» and opens NTF-01', function () {
    $u = User::factory()->role(Role::AD)->create();
    Notification::insert(array_fill(0, 120, ['user_id' => $u->id, 'code' => 'N-14', 'text' => 'نص', 'created_at' => now()]));
    $this->actingAs($u);

    visit('/dashboard')->resize(360, 740)
        ->assertSeeIn('[data-bell] .cnt', '99+')
        ->click('[data-bell]')              // US-006: the bell opens the list of the last 10
        ->click('[data-all-page]')
        ->assertPathIs('/notifications')
        ->assertSee('الإشعارات');
});

it('US-088 AC-5 the avatar menu shows the name and role; «تسجيل الخروج» ends the session and opens AUTH-01', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create(['name' => 'دانيا']));

    $page = visit('/dashboard')->resize(360, 740);

    $page->assertMissing('[data-avatar-menu]')
        ->click('[data-avatar]')
        ->assertSeeIn('[data-avatar-menu]', 'دانيا')
        ->assertSeeIn('[data-avatar-menu]', 'المديرة')
        ->click('[data-avatar-menu] [data-logout]')
        ->assertPathIs('/login')
        ->assertDontSee(msg('E-902'));

    $page->navigate('/dashboard')->assertPathIs('/login');
});

it('US-088 «المزيد» opens the rest of the menu with its groups, and Escape closes it', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create());

    visit('/dashboard')->resize(360, 740)
        ->click('[data-go="MORE"]')
        ->assertVisible('[data-more]')
        ->assertSeeIn('[data-more]', 'المالية')
        ->assertSeeIn('[data-more]', 'سجل التدقيق')
        ->assertSeeIn('[data-more]', 'تسجيل الخروج')
        ->keys('[data-more]', 'Escape')
        ->assertMissing('[data-more]')
        ->click('[data-go="MORE"]')
        ->click('[data-more] [data-go="CUS-01"]')
        ->assertPathIs('/customers');
});
