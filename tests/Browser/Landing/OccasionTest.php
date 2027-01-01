<?php

/*
 * The «خدماتنا» tiles of the landing front in a browser (asked by Leen on 2027-01-02: «هاد بوديني ع باقات ليلة الحنّة؟»). Every
 * tile leads to the packages, which are the same for every occasion, and the request remembers the occasion she came through:
 * the line beside the request names it, and so does the WhatsApp message the branch receives. Nothing is sent to the system
 * (A-95). Sending each tile to a part of its own was tried the same day and taken back at her word («رجعه متل قبل»).
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Website;

uses(RefreshDatabase::class);

it('LANDING a «خدماتنا» tile leads to the packages and its occasion is written in the request', function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
    Website::item('package', ['name' => 'البكج الذهبي']);
    Website::content('landing', ['enabled' => true]);

    $page = visit('/ar')->resize(360, 740);
    $page->script("document.documentElement.style.scrollBehavior = 'auto'");
    $page->script('window.open = (address) => { window.opened = address; }');   // the chat is not opened in the test
    $send = "(document.getElementById('request').requestSubmit(), document.getElementById('message').value)";

    // no tile: the request names no occasion
    expect($page->script("[...document.querySelectorAll('[data-tile]')].map((tile) => tile.textContent.trim())"))->toBe(['ليلة الحناء', 'الأعراس', 'الخطوبة', 'أعياد الميلاد'])
        ->and($page->script("document.querySelectorAll('[data-tile].on').length"))->toBe(0)
        ->and($page->script("document.getElementById('selectedText').textContent"))->toBe('البكج الذهبي')
        ->and($page->script($send))->not->toContain('المناسبة');

    // «الأعراس»: the packages, the tile keeps its mark, and the request names the occasion
    $page->script("document.querySelectorAll('[data-tile]')[1].click()");
    expect($page->script('location.hash'))->toBe('#packages')
        ->and($page->script("[...document.querySelectorAll('[data-tile].on')].map((tile) => tile.textContent.trim())"))->toBe(['الأعراس'])
        ->and($page->script("document.getElementById('selectedText').textContent"))->toBe('الأعراس · البكج الذهبي')
        ->and($page->script("document.getElementById('message').hidden"))->toBeTrue();   // the message written before is hidden again
    $message = $page->script($send);
    expect(explode("\n", $message))->toContain('المناسبة: الأعراس')
        ->and(array_slice(explode("\n", $message), 0, 3))->toBe(['طلب استفسار — دانيا بيبرس', 'المناسبة: الأعراس', 'الباقة: البكج الذهبي'])
        ->and($page->script('window.opened'))->toContain('wa.me/')->toContain(rawurlencode('المناسبة: الأعراس'));

    // another tile takes its place: one occasion at a time
    $page->script("document.querySelectorAll('[data-tile]')[0].click()");
    expect($page->script("[...document.querySelectorAll('[data-tile].on')].map((tile) => tile.textContent.trim())"))->toBe(['ليلة الحناء'])
        ->and($page->script($send))->toContain('المناسبة: ليلة الحناء')->not->toContain('الأعراس')
        ->and($page->script('document.documentElement.scrollWidth <= 360'))->toBeTrue();

    // every tile leads to the same part
    expect($page->script("[...new Set([...document.querySelectorAll('[data-tile]')].map((tile) => tile.getAttribute('href')))]"))->toBe(['#packages']);

    $page->assertNoJavaScriptErrors();
});

it('LANDING the occasion line is written in the page language', function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
    Website::item('package', ['name' => 'البكج الذهبي', 'name_en' => 'Gold package']);
    Website::content('landing', ['enabled' => true]);

    $page = visit('/en')->resize(360, 740);
    $page->script("document.documentElement.style.scrollBehavior = 'auto'");
    $page->script('window.open = () => {}');
    $tile = $page->script("(document.querySelectorAll('[data-tile]')[2].click(), document.querySelectorAll('[data-tile]')[2].textContent.trim())");
    expect($page->script("(document.getElementById('request').requestSubmit(), document.getElementById('message').value)"))->toContain('Occasion: '.$tile);
});
