<?php

/*
 * The landing front of WEB-01 in a browser (LANDING AC-9 and AC-12, asked by Zeina on 30-12-2026): the game is played inside
 * the page, in a frame the script loads only when the visitor stops at it, and it is told when it leaves the screen. The test
 * runs with the game that is delivered (public/game); what happens inside the game is the game's own and is not tested here.
 * The film (it starts after the page and rests off the screen) is manual QA: the test browser does not play its format.
 */

use App\Support\WebsiteLanding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

it('LANDING AC-9 the game is played inside the page: asked for only when the visitor stops at it, and told when it leaves the screen', function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
    Website::content('landing', ['enabled' => true]);

    $page = visit('/ar')->resize(360, 740);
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

    // passing by is not stopping: a visitor who scrolls on pays nothing for the game
    $page->script("(async () => { {$goTo('studio')}; await new Promise((done) => setTimeout(done, 150)); {$goTo('contact')}; })()");
    $page->wait(1.5);
    expect($at("game.hasAttribute('src')"))->toBeFalse();

    // stopping at it: the game's own page is asked for in the frame inside this page, and the waiting mark goes when it shows
    $page->script($goTo('studio'));
    expect($until("game.hasAttribute('src')"))->toBeTrue()
        ->and($at("game.getAttribute('src')"))->toContain('/'.WebsiteLanding::STUDIO.'?v='.filemtime(public_path(WebsiteLanding::STUDIO)).'&lang=ar')
        ->and($at('offer.hidden'))->toBeTrue()
        ->and($until("stage.classList.contains('ready')"))->toBeTrue()
        ->and($at('game.contentDocument.URL'))->toContain('/'.WebsiteLanding::STUDIO)
        ->and($at("game.closest('#studio') !== null && game.closest('dialog') === null"))->toBeTrue()
        ->and($page->script('location.pathname'))->toBe('/ar')   // the visitor has not left the page
        ->and($page->script('document.documentElement.scrollWidth <= 360'))->toBeTrue();

    // out of sight the game is told to rest (this page's own word, and the one Zeina's game listens for); back in sight, to go on
    $at("(window.heard = [], game.contentWindow.addEventListener('message', (e) => window.heard.push(typeof e.data === 'string' ? e.data : e.data.type)), true)");
    $page->script($goTo('home'));
    expect($until("window.heard.includes('studio:pause') && window.heard.includes('s3d-pause')"))->toBeTrue()
        ->and($at("window.heard.includes('studio:resume')"))->toBeFalse();
    $page->script($goTo('studio'));
    expect($until("window.heard[window.heard.length - 1] === 'studio:resume'"))->toBeTrue();

    $page->assertNoJavaScriptErrors();
})->skip(fn () => ! is_file(public_path(WebsiteLanding::STUDIO)), 'no game is delivered in public/game');
