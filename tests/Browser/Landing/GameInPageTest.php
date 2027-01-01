<?php

/*
 * The landing front of WEB-01 in a browser (LANDING AC-9 and AC-12, asked by Zeina on 30-12-2026; its loading changed on
 * 2027-01-01, asked by Leen: «ال landing page كتير بطيء وفيه تعليق»). The game is played inside the page, in a frame the
 * script loads only when the visitor presses the button of its box, and closes when she has left it, so the rest of the page
 * never waits for the game. The test runs with the game that is delivered (public/game); what happens inside the game is the
 * game's own and is not tested here. The film (it starts after the page, and rests off the screen and while the game runs) is
 * manual QA: the test browser does not play its format.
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
