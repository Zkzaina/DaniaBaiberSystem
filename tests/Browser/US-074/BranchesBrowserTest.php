<?php

/*
 * US-074 in a browser: WEB-08 at 360 px and on a computer, with texts as long as SET-03 allows, opened from the phone menu
 * and used with the keyboard.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    [$this->souq, $this->mall] = Website::branches();
    $this->mall->update(['phone' => '962790000003', 'whatsapp' => '962790000004', 'map_url' => 'https://maps.example.com/mall', 'name_en' => 'Mall branch']);
    Website::content('contact', ['instagram' => 'https://instagram.com/dania', 'facebook' => 'https://facebook.com/dania', 'tiktok' => 'https://tiktok.com/@dania']);
});

/** How many cards stand beside the first one. */
const BRANCHES_IN_ROW = "(() => { const c = [...document.querySelectorAll('.brgrid > article')]; return c.filter(x => x.offsetTop === c[0].offsetTop).length; })()";

it('US-074 at 360 px the page fits the screen in both languages, however long the texts of SET-03 are', function () {
    $long = fn (string $words, int $max) => mb_substr(str_repeat($words.' ', 40), 0, $max);
    $this->souq->update(['name' => $long('فرع السوق القديم', 60), 'name_en' => $long('Old souq branch', 60), 'address_ar' => $long('شارع الهاشمي مقابل البنك', 200),
        'address_en' => str_repeat('AlHashmiStreet', 14), 'hours_ar' => $long('السبت إلى الخميس من العاشرة', 100), 'hours_en' => $long('Saturday to Thursday', 100)]);

    foreach (['/ar/branches', '/en/branches'] as $address) {
        visit($address)->resize(360, 740)->assertVisible('[data-screen="WEB-08"] .brc:first-child')
            ->assertScript('document.documentElement.scrollWidth <= 360', true)
            ->assertScript("[...document.querySelectorAll('main *')].every(e => { const r = e.getBoundingClientRect(); return ! r.width || (r.left >= -1 && r.right <= 361); })", true)
            ->assertScript("[...document.querySelectorAll('.brc > *')].every(e => { const r = e.getBoundingClientRect(), c = e.parentElement.getBoundingClientRect(); return e.scrollWidth <= e.clientWidth + 1 && r.left >= c.left && r.right <= c.right; })", true)
            ->assertScript("[...document.querySelectorAll('main a')].every(a => a.getBoundingClientRect().height >= 44)", true)   // for a finger
            ->assertScript(BRANCHES_IN_ROW, 1)->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues(3);   // NFR-14: contrast, names, order of the titles
    }
});

it('US-074 on a computer the cards of the two branches stand beside each other', function () {
    visit('/ar/branches')->resize(1280, 800)->assertScript(BRANCHES_IN_ROW, 2)->assertScript('document.documentElement.scrollWidth <= innerWidth', true)
        ->assertNoJavaScriptErrors();
});

it('US-074 the phone menu opens the page, the language button keeps it, and the keyboard goes from button to button', function () {
    $page = visit('/ar')->resize(360, 740)->click('[data-menu]')->click('.wnav [data-go="WEB-08"]')->assertPathIs('/ar/branches')->assertMissing('.wnav')
        ->click('[data-language]')->assertPathIs('/en/branches')->assertScript("document.querySelector('h1').textContent", 'Branches and contact')
        ->click('[data-language]')->assertPathIs('/ar/branches');

    // Tab: the three buttons of a card, then the next card, then the accounts; the one in use has its ring
    $page->script("document.querySelector('.brc [data-call]').focus()");
    $said = [];
    foreach (range(1, 8) as $ignored) {
        $page->keys(':focus', 'Tab')->assertScript('getComputedStyle(document.activeElement).outlineStyle', 'solid');
        $said[] = $page->script('document.activeElement.textContent.trim()');
    }
    expect($said)->toBe(['واتساب', 'الموقع على الخريطة', 'اتصال', 'واتساب', 'الموقع على الخريطة', 'إنستغرام', 'فيسبوك', 'تيك توك']);
});
