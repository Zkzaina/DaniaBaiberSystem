<?php

/*
 * The landing front of WEB-01 in a browser (LANDING AC-9 and AC-12, asked by Zeina on 30-12-2026; its loading changed on
 * 2027-01-01, asked by Leen: «ال landing page كتير بطيء وفيه تعليق»). The game is played inside the page, in a frame the
 * script loads only when the visitor presses the button of its box, and closes when she has left it, so the rest of the page
 * never waits for the game. The test runs with the game that is delivered (public/game); what happens inside the game is the
 * game's own and is not tested here. The film (it starts after the page, and rests off the screen and while the game runs) is
 * manual QA: the test browser does not play its format.
 * The open box has the shape the game draws itself well in (asked by Zeina on 2027-01-01, when the cards of the game's models
 * showed their hair only): the second test, which opens the box with a light page in the place of the game.
 */

use App\Support\WebsiteLanding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

it('LANDING AC-9 the game is played inside the page: asked for only by its button, quiet out of sight, and closed when the visitor has left it', function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
    Website::content('landing', ['enabled' => true]);

    $page = visit('/ar')->resize(360, 740);
    // «game» is read anew each time: a closed game leaves an empty frame in the place of its own
    $at = fn (string $what) => $page->script("(() => { const game = document.getElementById('studioFrame'), stage = game.parentElement, offer = document.getElementById('studioStart'); return $what; })()");
    $goTo = fn (string $part) => "scrollTo(0, document.getElementById('$part').getBoundingClientRect().top + scrollY - 60)";
    $until = function (string $what) use ($page, $at): bool {   // the game is heavy: what follows it is waited for, not timed
        for ($i = 0; $i < 60; $i++) {
            if ($at($what) === true) {
                return true;
            }
            $page->wait(0.5);
        }

        return false;
    };
    $page->script("document.documentElement.style.scrollBehavior = 'auto'");

    // with the page: the game is not asked for, and its box offers it
    $page->wait(1);
    expect($at("game.hasAttribute('src')"))->toBeFalse()
        ->and($at('offer.hidden'))->toBeFalse()
        ->and($at("stage.classList.contains('loading')"))->toBeFalse();
    $short = $at('stage.offsetHeight');   // until it is asked for, its box is a short invitation
    expect($short)->toBeLessThanOrEqual(330);

    // stopping at it is not asking for it, and neither is a link to its part: the page stays light until she presses the button
    $page->script($goTo('studio'));
    $page->wait(2);
    expect($at("game.hasAttribute('src')"))->toBeFalse();
    $page->script($goTo('home'));
    $page->script("document.querySelector('#home a.try').click()");
    $page->wait(2);
    expect($at("game.hasAttribute('src')"))->toBeFalse()
        ->and($at('offer.hidden'))->toBeFalse();
    $steps = $page->script('history.length');   // the link to the part is a step of «back»; the game must add none

    // the button: the game's own page is asked for in the frame inside this page, and the waiting mark goes when it shows
    $page->script($goTo('studio'));
    $at('offer.click()');
    expect($at("game.getAttribute('src')"))->toContain('/'.WebsiteLanding::STUDIO.'?v='.filemtime(public_path(WebsiteLanding::STUDIO)).'&lang=ar')
        ->and($at('offer.hidden'))->toBeTrue()
        ->and($until("stage.classList.contains('ready')"))->toBeTrue()
        ->and($until("game.contentDocument.readyState === 'complete'"))->toBeTrue()
        ->and($at('game.contentDocument.URL'))->toContain('/'.WebsiteLanding::STUDIO)
        ->and($at("game.closest('#studio') !== null && game.closest('dialog') === null"))->toBeTrue()
        ->and($at('stage.offsetHeight'))->toBeGreaterThan($short + 200)   // the box has taken the game's size ...
        ->and($at('Math.round(stage.getBoundingClientRect().top) >= 0 && stage.getBoundingClientRect().top < 140'))->toBeTrue()   // ... and stands at the top of the screen
        // on a phone the game is given a screen it is at ease in (430 px) and shown smaller, over the whole width of the phone
        ->and($at('game.contentWindow.innerWidth'))->toBe(430)
        ->and($at("Math.round(parseFloat(getComputedStyle(stage).getPropertyValue('--fit')) * 1000)"))->toBe((int) round(360 / 430 * 1000))
        ->and($at('[Math.round(game.getBoundingClientRect().left), Math.round(game.getBoundingClientRect().width), Math.round(stage.getBoundingClientRect().width)]'))->toBe([0, 360, 360])
        ->and($at('Math.round(game.getBoundingClientRect().height) === stage.clientHeight'))->toBeTrue()
        ->and($page->script('location.pathname'))->toBe('/ar')   // the visitor has not left the page
        ->and($page->script('document.documentElement.scrollWidth <= 360'))->toBeTrue();

    // out of sight it is told to be quiet at once (this page's own word, and the one Zeina's game listens for) ...
    $at("(window.heard = [], game.contentWindow.addEventListener('message', (e) => window.heard.push(typeof e.data === 'string' ? e.data : e.data.type)), window.opened = game, true)");
    $page->script($goTo('home'));
    expect($until("window.heard.includes('studio:pause') && window.heard.includes('s3d-pause')"))->toBeTrue()
        ->and($at("window.heard.includes('studio:resume')"))->toBeFalse();

    // ... and then it is closed: its frame is out of the page, an empty one stands in its place, and its box offers it again
    expect($until("! game.hasAttribute('src')"))->toBeTrue()
        ->and($at('game !== window.opened && ! window.opened.isConnected'))->toBeTrue()
        ->and($at('game.contentDocument.URL'))->toBe('about:blank')
        ->and($at("game.dataset.src.includes('/".WebsiteLanding::STUDIO."')"))->toBeTrue()
        ->and($at('offer.hidden'))->toBeFalse()
        ->and($at("stage.classList.contains('loading') || stage.classList.contains('ready')"))->toBeFalse()
        ->and($at('stage.offsetHeight'))->toBe($short)
        ->and($page->script('history.length'))->toBe($steps);   // opening and closing added nothing to «back»

    // it is opened again from its box, and starts anew
    $page->script($goTo('studio'));
    $page->wait(1);
    expect($at("game.hasAttribute('src')"))->toBeFalse();
    $at('offer.click()');
    expect($until("stage.classList.contains('ready')"))->toBeTrue()
        ->and($at('game.contentDocument.URL'))->toContain('/'.WebsiteLanding::STUDIO)
        ->and($page->script('history.length'))->toBe($steps);

    // a short slip out of sight and back does not close it
    $at('(window.opened = game, true)');
    $page->script("(async () => { {$goTo('home')}; await new Promise((done) => setTimeout(done, 300)); {$goTo('studio')}; })()");
    $page->wait(2.5);
    expect($at('game === window.opened && game.hasAttribute("src")'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->skip(fn () => ! is_file(public_path(WebsiteLanding::STUDIO)), 'no game is delivered in public/game');

it('LANDING AC-9 the open box of the game has the shape the game draws itself well in, and the page is not pushed sideways', function (int $width, int $height, string $shape) {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
    Website::content('landing', ['enabled' => true]);

    $page = visit('/ar')->resize($width, $height);
    $page->script("document.documentElement.style.scrollBehavior = 'auto'");
    // the shape is the box's own, whatever is in it: a light page stands for the game here
    $page->script("(document.getElementById('studioFrame').dataset.src = 'about:blank', document.getElementById('studioStart').click())");
    $page->wait(0.6);
    $box = json_decode($page->script("(() => { const stage = document.querySelector('.studio-stage'), box = stage.getBoundingClientRect(); return JSON.stringify({ open: stage.classList.contains('loading') || stage.classList.contains('ready'), width: box.width, height: box.height, left: box.left, right: box.right, top: box.top, bottom: box.bottom, header: document.querySelector('header').getBoundingClientRect().bottom, given: document.getElementById('studioFrame').contentWindow.innerWidth, side: document.documentElement.scrollWidth }); })()"), true);

    expect($box['open'])->toBeTrue()
        ->and($box['side'])->toBeLessThanOrEqual($width)
        ->and($box['left'])->toBeGreaterThanOrEqual(0)
        ->and($box['right'])->toBeLessThanOrEqual($width)
        ->and(abs(($box['left'] + $box['right']) / 2 - $width / 2))->toBeLessThanOrEqual(1)   // in the middle of the page
        ->and($box['top'])->toBeGreaterThanOrEqual($box['header'] - 1);   // the page has gone to it, and it is not under the header

    match ($shape) {
        // as a phone held upright, twice as tall as wide: the game draws its one column there, and its cards show. In a wide
        // and short box that column's cards were too large to be seen. The whole box is on the screen, and the game is given
        // a screen it is at ease in (shown smaller where the box is narrower than that)
        'upright' => expect($box['width'])->toBeLessThanOrEqual($box['height'] / 2 + 1)
            ->and($box['height'])->toBeGreaterThanOrEqual(640)
            ->and($box['bottom'])->toBeLessThanOrEqual($height + 1)
            ->and($box['given'])->toBeGreaterThanOrEqual(410),
        // wide, for the game's three columns side by side: they need 1040 px; and the whole box fits under the header
        'wide' => expect($box['width'])->toBeGreaterThanOrEqual(1040)
            ->and($box['height'])->toBeGreaterThanOrEqual(460)
            ->and($box['bottom'])->toBeLessThanOrEqual($height + 1)
            ->and($box['given'])->toBeGreaterThanOrEqual(1040),
        // a phone held upright keeps the whole width of its screen, and the game a screen of 430 px
        'phone' => expect(round($box['width']))->toBe((float) $width)
            ->and($box['height'])->toBeLessThanOrEqual(720)
            ->and($box['given'])->toBe(430),
        // low and as wide as it can be, on a phone that lies on its side: the game has an arrangement of its own for it,
        // which needs a screen of 600 px
        'lying' => expect($box['width'])->toBeGreaterThanOrEqual($width * .85)
            ->and($box['height'])->toBeLessThanOrEqual($height)
            ->and($box['given'])->toBeGreaterThanOrEqual(600),
    };

    $page->assertNoJavaScriptErrors();
})->with([
    'a small tablet' => [600, 960, 'upright'],
    'a tablet' => [768, 1024, 'upright'],
    'the preview pane of the system' => [790, 915, 'upright'],
    'a tablet on its side' => [1024, 768, 'upright'],
    'a small laptop' => [1100, 800, 'wide'],
    'a laptop' => [1280, 720, 'wide'],
    'a large screen' => [1920, 1080, 'wide'],
    'a phone' => [390, 844, 'phone'],
    'a phone lying on its side' => [667, 375, 'lying'],
    'a large phone lying on its side' => [844, 390, 'lying'],
])->skip(fn () => ! is_file(public_path(WebsiteLanding::STUDIO)), 'no game is delivered in public/game');
