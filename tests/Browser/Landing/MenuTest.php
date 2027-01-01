<?php

/*
 * The menu of the landing front of WEB-01 in a browser (asked by Zeina on 01-01-2027): the website's other pages, which the
 * foot links, show in the menu at the top. Under «القائمة» they are entries like the others; in the row they open under
 * «المزيد», and the row has room for it in both languages. Which pages the menu holds is in tests/Feature/Landing.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
    Website::content('landing', ['enabled' => true]);
});

/** The texts of the menu's links that are on the screen, in their order. */
const LANDING_MENU_SHOWN = "[...document.querySelectorAll('#nav a')].filter(a => a.getClientRects().length).map(a => a.textContent.trim()).join('|')";

it('LANDING on a phone «القائمة» holds the website\'s other pages as entries like the others, and one opens its page', function () {
    $page = visit('/ar')->resize(360, 740);

    $page->assertScript(LANDING_MENU_SHOWN, '')   // folded: «القائمة» is the way in
        ->click('#menu')
        ->assertScript(LANDING_MENU_SHOWN, 'الرئيسية|الخدمات|أفكار الديكور|استوديو الحناء|الباقات|الكوشات والديكور|المنتجات|المعرض|الفروع والتواصل|English')
        ->assertScript("document.getElementById('more').getClientRects().length", 0)   // «المزيد» belongs to the row
        ->assertScript("[...document.querySelectorAll('#nav a')].every(a => a.getBoundingClientRect().height >= 44)", true)   // each one a finger's size
        ->assertScript('document.documentElement.scrollWidth <= innerWidth', true)
        ->click('#nav [data-go="WEB-05"]')->assertPathIs('/ar/products');
});

it('LANDING in the row the website\'s other pages open under «المزيد», and the row has room for it', function (string $lang, string $more, string $pages) {
    Website::item('package', ['name' => 'باقة الورد']);   // the longest row: «الباقات» is a part of the page
    $page = visit('/'.$lang)->resize(1280, 800);
    $open = "document.getElementById('more').getAttribute('aria-expanded')";
    $under = "[...document.querySelectorAll('#morePages a')].filter(a => a.getClientRects().length).map(a => a.textContent.trim()).join('|')";
    // nothing of the row leaves it, the page does not scroll sideways, and the name keeps clear of the first entry
    $fits = "(() => { const nav = document.getElementById('nav'), name = document.querySelector('header .brand').getBoundingClientRect(), first = nav.firstElementChild.getBoundingClientRect();"
        ." return nav.scrollWidth <= nav.clientWidth && document.documentElement.scrollWidth <= innerWidth && (document.documentElement.dir === 'rtl' ? first.right <= name.left : first.left >= name.right); })()";

    $page->assertScript("document.getElementById('menu').getClientRects().length", 0)   // the row, not «القائمة»
        ->assertScript("document.getElementById('more').textContent.trim()", $more)
        ->assertScript($under, '')
        ->click('#more')->assertScript($open, 'true')->assertScript($under, $pages)
        ->keys('#more', 'Escape')->assertScript($open, 'false')->assertScript($under, '')->assertScript('document.activeElement.id', 'more')
        ->click('#more')->assertScript($open, 'true')
        ->click('#home h1')->assertScript($open, 'false');   // a press anywhere else closes it
    foreach ([1101, 1200, 1300, 1301, 1600] as $width) {
        $page->resize($width, 800)->assertScript("document.getElementById('menu').getClientRects().length", 0)->assertScript($fits, true);
    }
    $page->resize(1100, 800)->assertScript("document.getElementById('menu').getClientRects().length", 1)   // narrower than its row: «القائمة»
        ->assertScript("document.getElementById('more').getClientRects().length", 0);

    $page->resize(1280, 800)->click('#more')->click('#morePages [data-go="WEB-07"]')->assertPathIs('/'.$lang.'/gallery');
})->with([
    'Arabic' => ['ar', 'المزيد', 'الكوشات والديكور|المنتجات|المعرض'],
    'English' => ['en', 'More', 'Kosha and decor|Products|Gallery'],
]);
