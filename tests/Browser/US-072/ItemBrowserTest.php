<?php

/*
 * US-072 in a browser: WEB-06 at 360 px and on a computer. The chosen branch gets every order of the page (AC-1), the photos
 * move with a finger, the arrows and the small photos and open enlarged (#1, #2), and «نسخ الرابط» says S-880 (#6).
 */

use App\Models\InventoryItem;
use App\Models\Kosha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    [, $this->mall] = Website::branches();
    $this->mall->update(['whatsapp' => '962790000004']);
});

/** A kosha with three photos: wide, tall and square. */
function koshaWithPhotos(array $attributes = []): Kosha
{
    $kosha = Website::item('kosha', $attributes + ['name' => 'كوشة الورد', 'name_en' => 'Rose kosha']);
    foreach ([[800, 450], [450, 800], [600, 600]] as [$width, $height]) {
        Website::photo($kosha, width: $width, height: $height);
    }

    return $kosha;
}

/** The number of the photo in the middle of a row of photos: what the visitor sees, whatever the page thinks it shows. */
function photoIn(string $row): string
{
    return "(() => { const row = document.querySelector('$row'), r = row.getBoundingClientRect(), under = document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2); return [...row.children].findIndex((e) => e.contains(under)); })()";
}

it('US-072 AC-1 on a phone, choosing «فرع المول» sends every order of the page to its number, with the kosha\'s name and link', function () {
    $kosha = koshaWithPhotos(['price_display' => 'hide']);
    $chat = fn (string $number) => 'https://wa.me/'.$number.'?text='.rawurlencode('مرحباً، أود الاستفسار عن: كوشة الورد — '.url('/ar/kosha/'.$kosha->id));
    // «اطلب عبر واتساب», «اسألنا عن السعر» and the button at the bottom of the phone
    $orders = "[...new Set([...document.querySelectorAll('.wbtn.big, .winfo .ask, [data-float]')].map((a) => a.href))].join(' and ')";

    visit('/ar/kosha/'.$kosha->id)->resize(360, 740)
        ->assertScript("document.querySelectorAll('.wbtn.big, .winfo .ask, [data-float]').length", 3)
        ->assertScript($orders, $chat('962790000002'))
        ->click('[data-choose="'.$this->mall->id.'"]')
        ->assertScript($orders, $chat('962790000004'))
        ->assertAttribute('[data-choose="'.$this->mall->id.'"]', 'aria-pressed', 'true')
        ->assertScript("[...document.querySelectorAll('.chip2.on')].map((b) => b.textContent).join()", 'فرع المول')
        ->assertScript("document.querySelectorAll('[data-choose][aria-pressed=\"true\"]').length", 1)
        ->click('[data-choose]:first-of-type')->assertScript($orders, $chat('962790000002'))
        ->assertNoJavaScriptErrors();
});

it('US-072 #1 the photos move with a finger, the arrows and the small photos, and go round', function (string $lang) {
    $kosha = koshaWithPhotos();
    $marked = "document.querySelector('.wth.on').dataset.photo";
    $shown = photoIn('.wgal .wrow');

    $page = visit("/$lang/kosha/".$kosha->id)->resize(360, 740)->assertScript($shown, 0)->assertScript($marked, '0')
        ->click('.wgal [data-next]')->assertScript($shown, 1)->assertScript($marked, '1')
        ->click('.wgal [data-previous]')->click('.wgal [data-previous]')->assertScript($shown, 2)->assertScript($marked, '2')
        ->click('.wgal [data-next]')->assertScript($shown, 0)
        ->click('[data-photo="1"]')->assertScript($shown, 1)->assertAttribute('[data-photo="1"]', 'aria-current', 'true');
    // a finger moves the row itself: the page then marks the photo it stopped at, and the arrows go on from there
    $page->assertScript(<<<'JS'
        (async () => {
            const row = document.querySelector('.wgal .wrow');
            row.scrollBy({ left: row.clientWidth * (document.documentElement.dir === 'rtl' ? -1 : 1), behavior: 'smooth' });
            for (let i = 0; i < 60 && document.querySelector('.wth.on').dataset.photo !== '2'; i++) await new Promise((done) => setTimeout(done, 50));
            return document.querySelector('.wth.on').dataset.photo;
        })()
        JS, '2')->click('.wgal [data-next]')->assertScript($shown, 0)
        // only the photo that shows is reached with the keyboard
        ->assertScript("[...document.querySelectorAll('[data-zoom]')].map((b) => b.tabIndex).join()", '0,-1,-1')
        ->assertNoJavaScriptErrors();
})->with(['ar', 'en']);

it('US-072 #2 a tap enlarges the photo; the arrows and the keyboard move it; «×», Escape and a tap beside it close it', function (string $lang) {
    $kosha = koshaWithPhotos();
    $enlarged = photoIn('.wlb .wrow');
    [$forward, $back] = $lang === 'ar' ? ['ArrowLeft', 'ArrowRight'] : ['ArrowRight', 'ArrowLeft'];
    $focus = "document.activeElement.getAttribute('data-zoom')";
    // a key goes to what has the focus, wherever that is now
    $after = fn (string $key, string $then) => "(async () => { document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: '$key', bubbles: true, cancelable: true })); await Alpine.nextTick(); return $then; })()";

    visit("/$lang/kosha/".$kosha->id)->resize(360, 740)->assertMissing('.wlb')
        ->click('[data-photo="1"]')->click('[data-zoom="1"]')->assertVisible('.wlb')->assertScript($enlarged, 1)
        ->assertScript('getComputedStyle(document.documentElement).overflow', 'hidden')   // the page behind stays still
        ->click('.wlb [data-next]')->assertScript($enlarged, 2)->click('.wlb [data-next]')->assertScript($enlarged, 0)
        ->click('.wlb [data-previous]')->assertScript($enlarged, 2)
        ->keys('.wlb [data-previous]', $forward)->assertScript($enlarged, 0)->keys('.wlb [data-previous]', $back)->assertScript($enlarged, 2)
        ->keys('.wlb [data-previous]', 'Escape')->assertMissing('.wlb')->assertScript($focus, '1')
        ->click('[data-zoom="1"]')->assertScript($enlarged, 1)->click('.wlb [data-close]')->assertMissing('.wlb')
        // beside the photo, below it
        ->click('[data-zoom="1"]')->assertVisible('.wlb')->assertScript('(() => { const e = document.elementFromPoint(innerWidth / 2, innerHeight - 8); e.click(); return e.tagName; })()', 'FIGURE')->assertMissing('.wlb')
        // a tap on the photo itself does not close it, and the keyboard still works after it
        ->click('[data-zoom="1"]')->click('.wlb figure:nth-child(2) img')->assertVisible('.wlb')
        ->assertScript($after($forward, $enlarged), 2)->assertScript($after('Escape', "getComputedStyle(document.querySelector('.wlb')).display"), 'none')
        ->assertNoJavaScriptErrors();
})->with(['ar', 'en']);

it('US-072 #2 the enlarged photos fit a phone, a phone on its side and a computer, clear of «×»', function () {
    $kosha = koshaWithPhotos(['name' => 'اسم طويل جداً لكوشة من كوشات الكتالوج يأخذ أكثر من سطر على شاشة الهاتف']);
    $fits = <<<'JS'
        (async () => {
            const row = document.querySelector('.wlb .wrow'), close = document.querySelector('.wlb [data-close]').getBoundingClientRect(), wrong = [];
            for (const [i, figure] of [...row.children].entries()) {
                figure.scrollIntoView({ behavior: 'instant', inline: 'start' });
                const img = figure.querySelector('img');
                await img.decode();
                const [r, name] = [img, figure.querySelector('figcaption')].map((e) => e.getBoundingClientRect());
                if (r.left < 0 || r.right > innerWidth || r.top < close.bottom || name.bottom > innerHeight || r.height < 100) wrong.push([i, r.left, r.top, r.right, r.bottom, name.bottom].join(' '));
                if (Math.abs(r.width / r.height - img.naturalWidth / img.naturalHeight) > 0.02) wrong.push(i + ' is stretched');
            }
            return wrong.join(' | ');
        })()
        JS;

    $page = visit('/ar/kosha/'.$kosha->id)->resize(360, 740)->click('[data-zoom="0"]')->assertVisible('.wlb')->assertScript($fits, '');
    $page->resize(740, 360)->assertScript($fits, '');
    $page->resize(1280, 800)->assertScript($fits, '');
});

it('US-072 #6 «نسخ الرابط» copies the page\'s own link and says S-880 for 4 seconds, only when it was copied', function () {
    $kosha = koshaWithPhotos();
    $address = url('/en/kosha/'.$kosha->id);
    $clipboard = fn (string $write) => "Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText: $write } })";

    $page = visit('/en/kosha/'.$kosha->id.'?from=share')->resize(360, 740)->assertMissing('[data-copied]');
    $page->script($clipboard('async (text) => { window.copied = text; }'));
    $page->click('[data-copy]')->assertSeeIn('.wtoast', 'Link copied.')->assertScript('window.copied', $address)
        ->assertScript("(() => { const r = document.querySelector('[data-copied]').getBoundingClientRect(); return r.top >= 0 && r.bottom < 100 && document.elementsFromPoint(180, r.top + 5).length > 0; })()", true)
        ->assertScript(<<<'JS'
            (async () => {
                document.querySelector('[data-copy]').click();   // the 4 seconds start again
                const start = performance.now();
                await new Promise((done) => setTimeout(done, 300));
                const said = !! document.querySelector('[data-copied]');
                while (document.querySelector('[data-copied]') && performance.now() - start < 8000) await new Promise((done) => setTimeout(done, 50));
                return `${said}, gone after ${Math.round((performance.now() - start) / 1000)} seconds`;
            })()
            JS, 'true, gone after 4 seconds');

    // an older browser, or a page not opened over https: the text is copied the old way
    $page->script($clipboard("async () => { throw new Error('refused'); }"));
    $page->script("window.old = null; document.addEventListener('copy', () => { window.old = document.activeElement.value; })");
    $page->click('[data-copy]')->assertSeeIn('.wtoast', 'Link copied.')->assertScript('window.old', $address)
        ->assertScript("document.activeElement.hasAttribute('data-copy') && ! document.querySelector('textarea')", true);

    // and when that is refused too, it never says it was copied (assertScript asks again until it is right, so the page keeps the answer)
    $page = visit('/en/kosha/'.$kosha->id)->resize(360, 740);
    $page->script($clipboard("async () => { throw new Error('refused'); }"));
    $page->script('document.execCommand = () => false');
    $page->script("window.said = false; new MutationObserver(() => { window.said ||= !! document.querySelector('[data-copied]'); }).observe(document.querySelector('.wtoast'), { childList: true });");
    $page->click('[data-copy]')->assertScript('new Promise((done) => setTimeout(() => done(window.said), 300))', false)
        ->assertNoJavaScriptErrors();
});

it('US-072 at 360 px the page of every kind fits the screen in both languages, with room for a finger and an end clear of the floating button', function () {
    $long = ['name' => 'اسم طويل لعنصر من عناصر الكتالوج يأخذ أكثر من سطر على الهاتف', 'name_en' => 'A long name of a catalogue item that takes more than one line',
        'description_ar' => str_repeat('وصف طويل للعنصر. ', 30), 'description_en' => str_repeat('A long description. ', 30), 'price_display' => 'from', 'display_price_fils' => 1_250_500];
    $chairs = InventoryItem::factory()->create(['name' => 'غرض باسم طويل جداً من أغراض المستودع يأخذ أكثر من سطر']);
    $items = ['services' => 'service', 'packages' => 'package', 'kosha' => 'kosha', 'products' => 'product'];
    foreach ($items as $section => $kind) {
        $items[$section] = Website::item($kind, $long + ($kind === 'product' ? ['kind' => 'made_to_order', 'lead_days' => 21, 'quantity' => 0] : []));
        foreach (range(1, 6) as $i) {
            Website::photo($items[$section]);
        }
        Website::item($kind, $long);
        Website::item($kind, $long);
    }
    $items['packages']->saveItems([['inventory_item', $chairs->id, 1000]]);
    $items['kosha']->saveGroups([['مجموعة باسم طويل', array_map(fn ($i) => 'خيار رقم '.$i, range(1, 25))]]);

    foreach ($items as $section => $item) {
        foreach (['ar', 'en'] as $lang) {
            visit("/$lang/$section/".$item->id)->resize(360, 740)->assertScript('document.documentElement.scrollWidth <= 360', true)
                ->assertScript("[...document.querySelectorAll('main *')].filter((e) => ! e.closest('.wrow, .wlb')).every((e) => { const r = e.getBoundingClientRect(); return ! r.width || (r.left >= -1 && r.right <= 361); })", true)
                ->assertScript("[...document.querySelectorAll('.crumbs a, .wth, .wgal .hb, .winfo a, .winfo button')].filter((e) => e.getBoundingClientRect().height < 40).map((e) => e.outerHTML.slice(0, 80)).join()", '')
                ->assertScript("(() => { scrollTo({ top: document.body.scrollHeight, behavior: 'instant' }); return document.querySelector('.copy').getBoundingClientRect().bottom <= document.querySelector('[data-float]').getBoundingClientRect().top; })()", true)
                ->assertNoJavaScriptErrors();
        }
    }
});

it('US-072 on a computer the details stand beside the photos, with no floating button', function () {
    $kosha = koshaWithPhotos();

    visit('/ar/kosha/'.$kosha->id)->resize(1280, 800)->assertMissing('[data-float]')->assertVisible('.wbtn.big')
        ->assertScript("(() => { const [photo, info] = ['.wgal', '.winfo'].map((s) => document.querySelector(s).getBoundingClientRect()); return info.right <= photo.left && Math.abs(info.top - photo.top) < 2 && document.documentElement.scrollWidth <= innerWidth; })()", true)
        ->click('.crumbs a:last-of-type')->assertPathIs('/ar/kosha');
});
