<?php

/*
 * US-071 in a browser: the website at 360 px and on a computer (nothing wider than the screen, two and four cards in a
 * row), the phone menu, the language button, the photos of WEB-01 that change every 5 seconds, «اطلب عبر واتساب» at the
 * bottom of a phone, and a card that opens its item wherever it is tapped.
 */

use App\Support\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
});

/** Everything the pages can show, with names as long as they get. */
function siteFull(): array
{
    foreach (['service', 'kosha', 'product', 'package'] as $kind) {
        foreach (range(1, 5) as $i) {
            $items[$kind][] = Website::item($kind, ['name' => 'اسم طويل لعنصر من عناصر الكتالوج رقم '.$i, 'name_en' => 'A long name of a catalogue item, number '.$i, 'price_display' => ['from', 'hide', 'price'][$i % 3], 'display_price_fils' => 1_250_500]);
        }
        Website::photo($items[$kind][0]);
    }
    Website::content('home', ['featured' => ['package:'.$items['package'][0]->id, 'service:'.$items['service'][0]->id]]);
    foreach (range(1, 3) as $i) {
        Website::photo(WebsiteContent::row('home'), 'hero');
        Website::galleryPhoto();
    }

    return $items;
}

/** How many cards stand beside the first one. */
const CARDS_IN_ROW = "(() => { const c = [...document.querySelectorAll('.wgrid4 > article')]; return c.filter(x => x.offsetTop === c[0].offsetTop).length; })()";

it('US-071 at 360 px every page fits the screen in both languages, with two cards in a row', function () {
    siteFull();

    foreach (['/ar', '/en', '/ar/services', '/en/packages', '/ar/kosha', '/en/products'] as $address) {
        visit($address)->resize(360, 740)->assertScript('document.documentElement.scrollWidth <= 360', true)
            ->assertScript("[...document.querySelectorAll('main *')].every(e => { const r = e.getBoundingClientRect(); return ! r.width || (r.left >= -1 && r.right <= 361); })", true)
            ->assertScript(CARDS_IN_ROW, 2)->assertNoJavaScriptErrors();
    }
});

it('US-071 on a computer the menu is open, four cards stand in a row, and there is no floating button', function () {
    siteFull();

    visit('/ar/services')->resize(1280, 800)->assertVisible('.wnav')->assertMissing('[data-menu]')->assertMissing('[data-float]')
        ->assertScript(CARDS_IN_ROW, 4)->assertScript('document.documentElement.scrollWidth <= innerWidth', true)
        ->click('.wnav [data-go="WEB-05"]')->assertPathIs('/ar/products')->assertScript(CARDS_IN_ROW, 4);
});

it('US-071 AC-5 on a phone: «☰» opens the menu, Escape closes it, a page opens from it, and the language button keeps the page', function () {
    siteFull();

    visit('/ar')->resize(360, 740)->assertMissing('.wnav')->assertAttribute('[data-menu]', 'aria-expanded', 'false')
        ->click('[data-menu]')->assertVisible('.wnav')->assertAttribute('[data-menu]', 'aria-expanded', 'true')
        ->keys('.wnav [data-go="WEB-03"]', 'Escape')->assertMissing('.wnav')->assertScript("document.activeElement.hasAttribute('data-menu')", true)
        ->click('[data-menu]')->click('.wnav [data-go="WEB-03"]')->assertPathIs('/ar/packages')->assertMissing('.wnav')
        ->click('[data-language]')->assertPathIs('/en/packages')->assertScript("document.querySelector('h1').textContent", 'Packages')->assertScript('document.documentElement.dir', 'ltr')
        ->click('[data-language]')->assertPathIs('/ar/packages')->assertScript('document.documentElement.dir', 'rtl');
});

it('US-071 the photos of WEB-01 change by themselves every 5 seconds, and at once with an arrow or a dot', function () {
    siteFull();
    $shown = "document.querySelector('.hframe img.on').dataset.hero";

    // every tap starts the 5 seconds again, so what shows after it does not depend on how fast the computer is
    $page = visit('/ar')->resize(360, 740)->click('[data-dot="2"]')->assertScript($shown, '2')
        ->assertAttribute('[data-dot="2"]', 'aria-current', 'true')->assertScript("document.querySelectorAll('.hframe img.on').length", 1)
        ->click('[data-next]')->assertScript($shown, '0')     // round to the first
        ->click('[data-previous]')->assertScript($shown, '2');
    // left alone after a tap, the next photo comes 5 seconds later: timed inside the page
    $page->assertScript(<<<'JS'
        (async () => {
            const shown = () => document.querySelector('.hframe img.on').dataset.hero;
            document.querySelector('[data-dot="1"]').click();
            const start = performance.now();
            await Alpine.nextTick();
            const first = shown();
            while (shown() === first) await new Promise((done) => setTimeout(done, 50));
            return `${first}, then ${shown()} after ${Math.round((performance.now() - start) / 1000)} seconds`;
        })()
        JS, '1, then 2 after 5 seconds')->assertNoJavaScriptErrors();
});

it('US-071 on a phone «اطلب عبر واتساب» stays at the bottom, and a card opens its item wherever it is tapped, except «اسألنا عن السعر»', function () {
    $items = siteFull();
    [$asks, $priced] = $items['kosha'];
    // the link a finger touches in the middle of a part of a card
    $under = fn (int $id, string $part) => "(() => { const e = document.querySelector('[data-item=\"kosha:$id\"] $part'); e.scrollIntoView({ block: 'center', behavior: 'instant' }); const r = e.getBoundingClientRect(); return document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2).closest('a'); })()";

    $page = visit('/ar/kosha')->resize(360, 740)->assertVisible('[data-float]')
        ->assertScript("(() => { const r = document.querySelector('[data-float]').getBoundingClientRect(); return r.height >= 44 && r.bottom <= innerHeight && r.bottom > innerHeight - 40; })()", true)
        ->assertScript($under($asks->id, '.arch').'.pathname', '/ar/kosha/'.$asks->id)
        ->assertScript($under($asks->id, '.ask').'.host', 'wa.me')
        ->assertScript($under($priced->id, '[data-price]').'.pathname', '/ar/kosha/'.$priced->id);
    $page->script($under($priced->id, '.arch').'.click()');
    $page->assertPathIs('/ar/kosha/'.$priced->id)->assertVisible('[data-screen="WEB-06"]');
});
