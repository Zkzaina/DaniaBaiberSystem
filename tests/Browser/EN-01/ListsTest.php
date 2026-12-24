<?php

/*
 * EN-01e browser tests: a list on a computer (table, page numbers, 25 / 50 / 100, side panel) and on a
 * phone (cards, «تحميل المزيد», drawer from the bottom), search as you type, and «تصدير».
 */

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    User::factory()->role(Role::EM)->count(57)->create();
    User::factory()->role(Role::AD)->create(['name' => 'فاطمة المديرة']);
    User::factory()->role(Role::WH)->count(2)->create();
});

it('EN-01 AC-1 on a computer a list shows 25 rows a page, page numbers and 25 / 50 / 100', function () {
    $page = visit('/_demo/list');

    $page->resize(1280, 900)
        ->assertSee('60 نتيجة')
        ->assertCount('.only-desk tbody tr', 25)
        ->assertVisible('.pg-desk [aria-label="صفحة 3"]')
        ->assertMissing('[data-more]')
        ->assertScript("[...document.querySelectorAll('[data-size] option')].map(o => o.value).join(',')", '25,50,100')
        ->click('[aria-label="صفحة 3"]')
        ->assertCount('.only-desk tbody tr', 10)
        ->select('[data-size]', '50')
        ->assertCount('.only-desk tbody tr', 50)
        ->assertNoJavaScriptErrors();
});

it('EN-01 AC-1 on a phone a list shows 25 cards, then «تحميل المزيد» until the end', function () {
    $page = visit('/_demo/list');

    $page->resize(360, 740)
        ->assertScript("document.querySelectorAll('[data-card]').length", 25)
        ->assertVisible('[data-more]')
        ->assertMissing('.pg-desk')
        ->click('[data-more]')
        ->assertScript("document.querySelectorAll('[data-card]').length", 50)
        ->click('[data-more]')
        ->assertScript("document.querySelectorAll('[data-card]').length", 60)
        ->assertMissing('[data-more]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true);
});

it('EN-01e search runs as you type and ignores ة/ه', function () {
    // the other users get random Arabic names, and about once in 16 runs one of them is another «فاطمة»
    User::where('role', '!=', Role::AD->value)->update(['name' => 'موظفة']);

    $page = visit('/_demo/list');

    $page->resize(1280, 900)
        ->type('[data-q]', 'فاطمه')
        ->assertSee('1 نتيجة')
        ->assertSee('فاطمة المديرة');
});

it('EN-01e «فلترة» opens a panel; «تطبيق» shows chips and «×» removes one', function () {
    $page = visit('/_demo/list');

    $page->resize(360, 740)
        ->click('[data-filters]')
        ->assertVisible('[data-filter-panel]')
        ->assertSee('مسح الكل')
        ->click('[data-filter-panel] label.chip:has(input[value="warehouse"])')
        ->click('[data-apply]')
        ->assertMissing('[data-filter-panel]')
        ->assertSee('2 نتيجة')
        ->assertSee('الدور: موظف المستودع')
        ->click('[data-chips] .x')
        ->assertSee('60 نتيجة');
});

it('EN-01 AC-4 «تصدير» prepares the file and says S-003', function () {
    $page = visit('/_demo/list');

    $page->click('[data-export]')
        ->assertSee('تم تجهيز الملف.')
        ->assertNoJavaScriptErrors();
});
