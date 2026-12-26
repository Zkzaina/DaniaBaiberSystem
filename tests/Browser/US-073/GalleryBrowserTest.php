<?php

/*
 * US-073 in a browser: WEB-07 at 360 px and on a computer. The tabs, the enlarged view with its caption, its arrows and «×»
 * (AC-3), «عرض المزيد», the keyboard, the longest captions and photos of every size. A swipe with a real finger is manual QA;
 * here the row is moved by itself, as a finger does.
 *
 * The photos here are no wider than 960 px, so the enlarged view gets the photo itself: the server of the browser tests trims
 * the end of every answer, and a WEBP copy does not survive that. The copies are tested in tests/Feature/US-071/PhotosTest.php.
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

/** The caption of the photo in the middle of the screen: what the visitor sees, whatever the page thinks it shows. */
const GALLERY_OPEN = "(() => { const photo = document.elementFromPoint(innerWidth / 2, innerHeight / 2)?.closest('.wlb figure'); return photo ? photo.querySelector('figcaption').textContent.trim() : null; })()";

const GALLERY_GRID = "[...document.querySelectorAll('.ggrid .arch')].map((b) => b.getAttribute('aria-label')).join(' | ')";

/** How many photos stand beside the first one. */
const GALLERY_ROW = "(() => { const g = [...document.querySelectorAll('.ggrid .arch')]; return g.filter((b) => b.offsetTop === g[0].offsetTop).length; })()";

it('US-073 AC-3 a tap opens the photo enlarged with its caption; the arrows bring the next and the previous one, «×» closes it', function (string $lang, string $first, string $second, string $third) {
    foreach ([['مدخل بالسدو والورد', 'Sadu and roses entrance'], ['كوشة ذهبية', 'Golden kosha'], ['صينية البخور', 'Incense tray']] as [$ar, $en]) {
        Website::galleryPhoto($ar, $en, width: 640, height: 480);
    }

    visit("/$lang/gallery")->resize(360, 740)->assertMissing('.wlb')->assertScript(GALLERY_OPEN, null)
        ->click('[data-zoom="1"]')->assertVisible('.wlb')->assertScript(GALLERY_OPEN, $second)
        ->assertScript('getComputedStyle(document.documentElement).overflow', 'hidden')   // the page behind stays still
        ->assertScript("document.querySelector('.wlb :focus-visible')", null)   // and no frame around the photo for a tap
        ->click('.wlb [data-next]')->assertScript(GALLERY_OPEN, $third)->click('.wlb [data-next]')->assertScript(GALLERY_OPEN, $first)   // round
        ->click('.wlb [data-previous]')->assertScript(GALLERY_OPEN, $third)->click('.wlb [data-previous]')->assertScript(GALLERY_OPEN, $second)
        // a finger moves the row itself, and the arrows go on from the photo it stopped at
        ->assertScript(<<<'JS'
            (async () => {
                const row = document.querySelector('.wlb .wrow'), start = Math.abs(row.scrollLeft);
                row.scrollBy({ left: row.clientWidth * (document.documentElement.dir === 'rtl' ? -1 : 1), behavior: 'smooth' });
                for (let i = 0; i < 60 && Math.abs(row.scrollLeft) < start + row.clientWidth - 1; i++) await new Promise((done) => setTimeout(done, 50));
                return Math.round(Math.abs(row.scrollLeft) / row.clientWidth);
            })()
            JS, 2)
        ->assertScript(GALLERY_OPEN, $third)->click('.wlb [data-next]')->assertScript(GALLERY_OPEN, $first)
        ->click('.wlb [data-close]')->assertMissing('.wlb')->assertScript('document.activeElement.dataset.zoom', '1')   // back to the photo that was tapped
        ->assertNoJavaScriptErrors();
})->with([
    'ar' => ['ar', 'مدخل بالسدو والورد', 'كوشة ذهبية', 'صينية البخور'],
    'en' => ['en', 'Sadu and roses entrance', 'Golden kosha', 'Incense tray'],
]);

it('US-073 AC-1 on a phone, from «المعرض الكامل»: a tap on «كوشات» leaves its 3 photos of 10, and the arrows go round those 3', function () {
    foreach (['weddings', 'kosha', 'henna', 'other', 'kosha', 'weddings', 'henna', 'kosha', 'weddings', 'other'] as $i => $category) {
        Website::galleryPhoto("$category $i", category: $category);
    }

    visit('/ar')->resize(360, 740)->click('المعرض الكامل')->assertPathIs('/ar/gallery')->assertScript("document.querySelectorAll('.ggrid .arch').length", 10)
        ->click('[data-cat="kosha"]')->assertScript(GALLERY_GRID, 'kosha 1 | kosha 4 | kosha 7')
        ->assertScript("[...document.querySelectorAll('.wtabs .on')].map((a) => a.textContent).join()", 'كوشات')
        ->click('[data-zoom="2"]')->assertScript(GALLERY_OPEN, 'kosha 7')->click('.wlb [data-next]')->assertScript(GALLERY_OPEN, 'kosha 1')
        ->click('.wlb [data-previous]')->assertScript(GALLERY_OPEN, 'kosha 7')->click('.wlb [data-close]')->assertMissing('.wlb')
        ->click('[data-language]')->assertPathIs('/en/gallery')->assertScript(GALLERY_GRID, 'kosha 1 | kosha 4 | kosha 7')->assertSeeIn('.wtabs .on', 'Kosha')
        ->click('[data-cat="all"]')->assertScript("document.querySelectorAll('.ggrid .arch').length", 10)
        ->assertNoJavaScriptErrors();
});

it('US-073 #4 «عرض المزيد» goes on from the first new photo, under the header; the arrows reach the new ones even before it', function () {
    foreach (range(1, 27) as $i) {
        Website::galleryPhoto("photo $i");
    }

    visit('/ar/gallery')->resize(360, 740)
        ->click('[data-zoom="23"]')->assertScript(GALLERY_OPEN, 'photo 24')->click('.wlb [data-next]')->assertScript(GALLERY_OPEN, 'photo 25')
        ->click('.wlb [data-close]')->click('[data-zoom="0"]')->click('.wlb [data-previous]')->assertScript(GALLERY_OPEN, 'photo 27')
        ->click('.wlb [data-close]')->click('[data-more]')->assertScript('location.search', '?show=48')
        ->assertScript("document.querySelectorAll('.ggrid .arch').length", 27)->assertMissing('[data-more]')
        ->assertScript("(() => { const top = document.getElementById('item-25').getBoundingClientRect().top - document.querySelector('.whd').getBoundingClientRect().bottom; return top >= 7 && top < 60; })()", true)
        ->assertNoJavaScriptErrors();
});

it('US-073 at 360 px the page fits the screen in both languages, whatever the captions are, and so does an open photo', function () {
    $long = fn (string $words) => mb_substr(str_repeat($words.' ', 20), 0, WebsiteContent::CAPTION_MAX);
    foreach (array_keys(WebsiteContent::GALLERY_CATEGORIES) as $i => $category) {
        Website::galleryPhoto($long('كوشة بالورد والسدو والقش'), $i === 1 ? str_repeat('W', WebsiteContent::CAPTION_MAX) : $long('A kosha with roses and straw'), $category, ...[[960, 640], [800, 1200], [900, 1600], [240, 160]][$i]);
    }
    // every photo whole on the screen, clear of «×», not stretched, with its whole caption under it
    $fits = <<<'JS'
        (async () => {
            const row = document.querySelector('.wlb .wrow'), close = document.querySelector('.wlb [data-close]').getBoundingClientRect(), wrong = [];
            for (const [i, figure] of [...row.children].entries()) {
                figure.scrollIntoView({ behavior: 'instant', inline: 'start' });
                const img = figure.querySelector('img');
                await img.decode();
                const [r, caption] = [img, figure.querySelector('figcaption')].map((e) => e.getBoundingClientRect());
                if (r.left < 0 || r.right > innerWidth || r.top < close.bottom || r.height < 100 || caption.top < r.bottom || caption.bottom > innerHeight || caption.left < 0 || caption.right > innerWidth) wrong.push([i, r.left, r.top, r.right, r.bottom, caption.left, caption.right, caption.bottom].map(Math.round).join(' '));
                if (Math.abs(r.width / r.height - img.naturalWidth / img.naturalHeight) > 0.02) wrong.push(i + ' is stretched');
            }
            return wrong.join(' | ');
        })()
        JS;

    foreach (['/ar/gallery', '/en/gallery'] as $address) {
        $page = visit($address)->resize(360, 740)->assertScript(GALLERY_ROW, 2)->assertScript('document.documentElement.scrollWidth <= 360', true)
            ->assertScript("[...document.querySelectorAll('main *')].filter((e) => ! e.closest('.wlb')).every((e) => { const r = e.getBoundingClientRect(); return ! r.width || (r.left >= -1 && r.right <= 361); })", true)
            ->assertScript("[...document.querySelectorAll('.arch')].every((b) => { const r = b.getBoundingClientRect(); return r.left >= 7 && r.right <= 353; })", true)   // with the frame around it
            ->assertScript("[...document.querySelectorAll('.wtabs a')].every((a) => a.getBoundingClientRect().height >= 44)", true)   // for a finger
            ->assertNoAccessibilityIssues(3)   // NFR-14
            ->click('[data-zoom="0"]')->assertVisible('.wlb')->assertScript($fits, '')->assertNoAccessibilityIssues(3);
        $page->resize(740, 360)->assertScript($fits, '')->assertNoJavaScriptErrors();   // a phone on its side
    }
});

it('US-073 on a computer four photos stand in a row; an open photo is up to 900 px wide, and a smaller one keeps its own size', function () {
    foreach ([[960, 600], [240, 160], [720, 540], [60, 80], [60, 80]] as [$width, $height]) {
        Website::galleryPhoto("$width", width: $width, height: $height);
    }
    $width = "(() => { const photo = document.elementFromPoint(innerWidth / 2, innerHeight / 2).closest('.wlb figure').querySelector('img'); return photo.complete ? Math.round(photo.getBoundingClientRect().width) : 0; })()";

    $page = visit('/ar/gallery')->resize(1280, 800)->assertScript(GALLERY_ROW, 4)->assertScript('document.documentElement.scrollWidth <= innerWidth', true)
        ->assertMissing('[data-float]')
        ->assertScript("[...document.querySelectorAll('.wlb img')].filter((i) => i.complete).length", 0)   // nothing large is downloaded before a photo is opened
        ->click('[data-zoom="0"]')->assertScript($width, 900)
        ->click('.wlb [data-next]')->assertScript(GALLERY_OPEN, '240')->assertScript($width, 240)
        ->click('.wlb [data-next]')->assertScript(GALLERY_OPEN, '720')->assertScript($width, 720);
    // on a phone the same photo fills the screen
    $page->resize(360, 740)->click('.wlb [data-close]')->click('[data-zoom="2"]')->assertScript(GALLERY_OPEN, '720')->assertScript($width, 320)
        ->assertNoJavaScriptErrors();
});

it('US-073 with the keyboard: from the tabs to the photos, Enter opens one, the arrow keys move it, Escape goes back to it', function (string $lang, string $forward, string $back) {
    foreach (range(1, 3) as $i) {
        Website::galleryPhoto("photo $i", category: 'kosha');
    }

    $page = visit("/$lang/gallery")->resize(360, 740);
    $page->script("document.querySelector('.wtabs a:last-child').focus()");
    $page->keys(':focus', 'Tab')->assertScript('document.activeElement.dataset.zoom', '0')->assertScript('getComputedStyle(document.activeElement).outlineStyle', 'solid')
        ->keys(':focus', 'Tab')->keys(':focus', 'Enter')->assertVisible('.wlb')->assertScript(GALLERY_OPEN, 'photo 2')
        // the focus goes in with it, with its frame inside the screen, and stays there however far Tab goes
        ->assertScript("(() => { const e = document.querySelector('.wlb :focus-visible'); return [e.className, getComputedStyle(e).outlineStyle, getComputedStyle(e).outlineOffset].join(' '); })()", 'wrow solid -6px')
        ->keys(':focus', 'Tab')->keys(':focus', 'Tab')->keys(':focus', 'Tab')->assertScript("document.activeElement.matches('.wlb [data-close]')", true)
        ->keys(':focus', 'Tab')->assertScript("document.activeElement.matches('.wlb .wrow')", true)
        ->keys(':focus', $forward)->assertScript(GALLERY_OPEN, 'photo 3')->keys(':focus', $back)->keys(':focus', $back)->assertScript(GALLERY_OPEN, 'photo 1')
        ->keys(':focus', 'Escape')->assertMissing('.wlb')->assertScript('document.activeElement.dataset.zoom', '1')
        ->assertNoJavaScriptErrors();
})->with(['ar' => ['ar', 'ArrowLeft', 'ArrowRight'], 'en' => ['en', 'ArrowRight', 'ArrowLeft']]);
