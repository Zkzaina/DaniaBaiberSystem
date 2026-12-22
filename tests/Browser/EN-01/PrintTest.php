<?php

/*
 * EN-01d in a browser: the A4 preview fits a computer and a 360 px phone, «مشاركة» shows on a phone only,
 * «طباعة» opens the device's print window, and «إغلاق» or Escape returns to the screen.
 */

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    Branch::create(['name' => 'فرع المول', 'sort' => 1]);
    $this->actingAs(User::factory()->create());
});

it('EN-01d on a computer the preview shows the A4 sheet at full size; «إغلاق» closes it', function () {
    $page = visit('/_demo/print');

    $page->resize(1280, 900)
        ->click('[data-open]')
        ->assertVisible('[data-print-preview]')
        ->assertVisible('[data-pdf]')
        ->assertVisible('[data-png]')
        ->assertMissing('[data-share]')
        ->wait(1)
        ->assertScript("document.querySelector('.pp-sheet').getBoundingClientRect().width", 794)
        ->assertScript("document.querySelector('.pp-sheet iframe').contentDocument.querySelector('.ttl').textContent", 'كشف تجريبي')
        ->click('[data-close]')
        ->assertMissing('[data-print-preview]')
        ->assertNoJavaScriptErrors();
});

it('EN-01d on a 360 px phone the sheet is scaled to fit, «مشاركة» shows, and Escape closes', function () {
    $page = visit('/_demo/print');

    $page->resize(360, 740)
        ->click('[data-open]')
        ->assertVisible('[data-share]')
        ->wait(1)
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("document.querySelector('.pp-sheet').getBoundingClientRect().width <= 330", true)
        ->keys('[data-close]', 'Escape')
        ->assertMissing('[data-print-preview]');
});

it('EN-01d «طباعة» opens the print window of the device for the sheet and writes the audit line', function () {
    $page = visit('/_demo/print');

    $page->click('[data-open]')
        ->wait(1)
        ->script("window.__printed = []; document.querySelector('.pp-sheet iframe').contentWindow.print = () => window.__printed.push(1); true");

    $page->click('[data-print]')
        ->wait(1)
        ->assertScript('window.__printed.length', 1);

    expect(AuditLog::where('action', 'print')->count())->toBe(1);
});
