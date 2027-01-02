<?php

/*
 * The packages of the landing front of WEB-01 in a browser (asked by Zeina on 02-01-2027): the names of the packages stand above
 * their cards, not between the cards and the details, and a press on one chooses that package and goes to its details, as the
 * button of its card does. What the part holds (which packages, their order, prices and contents) is in tests/Feature/Landing.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

it('LANDING AC-4 the names of the packages stand above their cards, and a press on one chooses it and goes to its details', function (int $width, int $height) {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
    Website::content('landing', ['enabled' => true]);
    Website::item('package', ['name' => 'البكج الماسي', 'display_price_fils' => 790_000]);
    Website::item('package', ['name' => 'البكج الفضي', 'display_price_fils' => 199_000]);
    Website::item('package', ['name' => 'البكج الذهبي', 'display_price_fils' => 380_000]);

    $page = visit('/ar')->resize($width, $height);
    $page->script("document.documentElement.style.scrollBehavior = 'auto'");
    $read = fn () => json_decode($page->script("JSON.stringify({
        names: [...document.querySelectorAll('#packages .tabs [data-plan]')].map((b) => b.textContent.trim()),
        above: document.querySelector('#packages .tabs').getBoundingClientRect().bottom <= document.querySelector('#packages .plan-row').getBoundingClientRect().top,
        inDetails: document.querySelector('#details .tabs') !== null,
        pressed: [...document.querySelectorAll('[data-plan][aria-pressed=true]')].map((b) => b.textContent.trim()),
        chosen: [...document.querySelectorAll('.plan.chosen h3')].map((h) => h.textContent.trim()),
        board: [...document.querySelectorAll('.board:not([hidden]) .dtitle')].map((h) => h.textContent.trim()),
        details: document.getElementById('details').getBoundingClientRect().top,
        header: document.querySelector('header').getBoundingClientRect().bottom,
        side: document.documentElement.scrollWidth <= innerWidth,
    })"), true);

    // from the lightest price to the heaviest, above the cards; the page opens on the first
    $at = $read();
    expect($at['names'])->toBe(['البكج الفضي', 'البكج الذهبي', 'البكج الماسي'])
        ->and($at['above'])->toBeTrue()
        ->and($at['inDetails'])->toBeFalse()
        ->and($at['pressed'])->toBe(['البكج الفضي'])
        ->and($at['chosen'])->toBe(['البكج الفضي'])
        ->and($at['side'])->toBeTrue();

    // a press on a name: that package is the chosen one everywhere, and the page is at its details, under the header
    $page->click('[data-plan="2"]');
    $page->wait(0.5);
    $at = $read();
    expect($at['pressed'])->toBe(['البكج الماسي'])
        ->and($at['chosen'])->toBe(['البكج الماسي'])
        ->and($at['board'])->toBe(['البكج الماسي'])
        ->and($at['details'])->toBeGreaterThanOrEqual($at['header'] - 1)
        ->and($at['details'])->toBeLessThanOrEqual($at['header'] + 40);

    $page->assertNoJavaScriptErrors();
})->with(['a phone' => [390, 844], 'a laptop' => [1280, 800]]);
