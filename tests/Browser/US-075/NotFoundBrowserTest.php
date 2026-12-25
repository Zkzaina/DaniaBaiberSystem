<?php

/*
 * US-075 in a browser: WEB-10 at 360 px in both languages, and the ways out of it (AC-2): the home page, WhatsApp, the
 * menu and the language button.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
});

it('US-075 AC-2 at 360 px WEB-10 fits the screen in both languages, and its buttons, menu and language button all open a page', function () {
    $page = visit('/ar/xyz')->resize(360, 740);
    $fits = fn ($page) => $page->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("[...document.querySelectorAll('.wnf *')].every(e => { const r = e.getBoundingClientRect(); return r.left >= 0 && r.right <= 360; })", true)
        ->assertScript("[...document.querySelectorAll('.wnf a')].every(a => a.getBoundingClientRect().height >= 44)", true);

    $fits($page->assertSee('الصفحة غير موجودة.'));
    $fits($page->click('[data-language]')->assertPathIs('/en/xyz')->assertSee('Page not found.'));
    $page->assertAttributeContains('[data-ask]', 'href', 'https://wa.me/962790000002?text=')->assertAttribute('[data-ask]', 'target', '_blank')
        ->click('[data-back]')->assertPathIs('/en')->assertVisible('[data-screen="WEB-01"]');

    visit('/ar/kosha/999999')->resize(360, 740)->assertMissing('.wnav')->click('[data-menu]')->assertVisible('.wnav')
        ->click('.wnav [data-go="WEB-04"]')->assertPathIs('/ar/kosha')
        ->assertNoJavaScriptErrors();
});
