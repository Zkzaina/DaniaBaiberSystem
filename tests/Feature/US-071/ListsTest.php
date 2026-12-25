<?php

/*
 * US-071 · WEB-02 الخدمات، WEB-03 الباقات، WEB-04 الكوشات والديكور، WEB-05 المنتجات: the card and its price by «طريقة عرض
 * السعر» (BR-171, A-73), what each kind adds, the order, «عرض المزيد» every 24 (A-95) and the empty list (W-880).
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->branches = Website::branches());

test('US-071 AC-3 a visible package at «ابتداءً من» with 350 shows «ابتداءً من 350 د.أ» on its card in WEB-03', function () {
    $package = Website::item('package', ['name' => 'البكج الذهبي', 'price_display' => 'from', 'display_price_fils' => 350_000]);

    $this->get('/ar/packages')->assertOk()->assertSeeHtml('data-item="package:'.$package->id.'"')->assertSee('البكج الذهبي')->assertSee('ابتداءً من 350 د.أ');
    $this->get('/en/packages')->assertSee('From 350 JOD');
});

test('US-071 AC-4 «إخفاء» shows no price: «اسألنا عن السعر» opens WhatsApp', function () {
    Website::item('service', ['price_display' => 'hide', 'display_price_fils' => 777_000]);

    $page = $this->get('/ar/services')->assertOk()->assertDontSee('777')->assertDontSee('د.أ')->assertDontSeeHtml('data-price')
        ->assertSee('اسألنا عن السعر');
    expect($page->getContent())->toMatch('~class="wprice ask" href="https://wa\.me/962790000002\?text=[^"]+" target="_blank"~');
    $this->get('/en/services')->assertSee('Ask us about the price')->assertDontSee('777')->assertDontSeeHtml('data-price');
});

test('US-071 the price: «السعر» shows the amount alone, with three decimals only when there are fils', function (int $fils, string $ar, string $en) {
    Website::item('product', ['price_display' => 'price', 'display_price_fils' => $fils]);

    $this->get('/ar/products')->assertSeeHtml('data-price>'.$ar.'<')->assertDontSee('ابتداءً من');
    $this->get('/en/products')->assertSeeHtml('data-price>'.$en.'<');
})->with([[4_000, '4 د.أ', '4 JOD'], [12_500, '12.500 د.أ', '12.500 JOD'], [1_250_000, '1,250 د.أ', '1,250 JOD']]);

test('US-071 a package card adds «تشمل … عناصر» and the first line of its description; a made-to-order product its days', function () {
    $service = Website::item('service');
    $kosha = Website::item('kosha');
    $package = Website::item('package', ['description_ar' => "كوشة وفرقة\nالسطر الثاني", 'description_en' => 'A kosha and a band']);
    $package->saveItems([['service', $service->id, 1], ['kosha', $kosha->id, 1]]);

    $this->get('/ar/packages')->assertSee('تشمل 2 عناصر')->assertSee('كوشة وفرقة')->assertDontSee('السطر الثاني')->assertSee('عرض التفاصيل والصور');
    $this->get('/en/packages')->assertSee('Includes 2 items')->assertSee('A kosha and a band')->assertSee('Details and photos');

    $made = Website::item('product', ['name' => 'لوحة ترحيب', 'kind' => 'made_to_order', 'lead_days' => 7, 'quantity' => 0]);
    Website::item('product', ['name' => 'شموع']);
    $html = $this->get('/ar/products')->getContent();
    expect(substr_count($html, 'يُجهَّز خلال'))->toBe(1)
        ->and(Str::after($html, 'data-item="product:'.$made->id.'"'))->toContain('يُجهَّز خلال 7 أيام');
    $this->get('/en/products')->assertSee('Ready in 7 days');
});

test('US-071 each list shows only its own visible items, by name, and a card opens WEB-06', function () {
    $b = Website::item('kosha', ['name' => 'ب كوشة الورد']);
    $a = Website::item('kosha', ['name' => 'أ كوشة التراث']);
    Website::item('kosha', ['name' => 'كوشة مخفية', 'show_on_website' => false]);
    Website::item('kosha', ['name' => 'كوشة معطّلة', 'is_active' => false]);
    Website::item('kosha', ['name' => 'كوشة محذوفة'])->delete();
    Website::item('service', ['name' => 'خدمة لا مكان لها هنا']);

    $page = $this->get('/ar/kosha')->assertOk()->assertSeeInOrder(['أ كوشة التراث', 'ب كوشة الورد'])
        ->assertDontSee('كوشة مخفية')->assertDontSee('كوشة معطّلة')->assertDontSee('كوشة محذوفة')->assertDontSee('خدمة لا مكان لها هنا')
        ->assertSee(route('web06', ['lang' => 'ar', 'section' => 'kosha', 'item' => $a->id]));
    // no search and no filters (A-95)
    foreach (['<input', '<select', '<form'] as $tag) {
        $page->assertDontSeeHtml($tag);
    }

    // WEB-06 is «قيد البناء» until US-072, and only for an item that shows on the website
    $this->get('/ar/kosha/'.$b->id)->assertOk()->assertSee('ب كوشة الورد')->assertSee('قيد البناء')->assertSeeHtml('content="noindex"');
    $this->get('/ar/services/'.$b->id)->assertNotFound();
    $b->update(['show_on_website' => false]);
    $this->get('/ar/kosha/'.$b->id)->assertNotFound();
    $this->get('/ar/kosha/999999')->assertNotFound();
});

test('US-071 «عرض المزيد» adds 24 at a time, in the same language, and goes on from the first new card', function () {
    foreach (range(1, 50) as $i) {
        Website::item('service', ['name' => sprintf('خدمة %02d', $i)]);
    }
    $count = fn (string $address) => substr_count($this->get($address)->assertOk()->getContent(), 'data-item=');

    $this->get('/ar/services')->assertSee('خدمة 24')->assertDontSee('خدمة 25')->assertSee(url('/ar/services?show=48').'#item-25', false)->assertSee('عرض المزيد');
    $this->get('/ar/services?show=48')->assertSee('خدمة 48')->assertDontSee('خدمة 49')->assertSeeHtml('id="item-25"')->assertSee(url('/ar/services?show=72').'#item-49', false)
        ->assertSee(url('/en/services?show=48'), false);   // the language button keeps them
    $this->get('/en/services?show=72')->assertSee('خدمة 50')->assertDontSee('Show more');

    // anything else in the address is brought to whole groups
    expect($count('/ar/services'))->toBe(24)->and($count('/ar/services?show=30'))->toBe(48)->and($count('/ar/services?show=-5'))->toBe(24)
        ->and($count('/ar/services?show=abc'))->toBe(24)->and($count('/ar/services?show[]=9'))->toBe(24)->and($count('/ar/services?show=99999999999'))->toBe(50);
});

test('US-071 an empty list shows W-880 with a WhatsApp button, in the page\'s language', function () {
    foreach (['services', 'packages', 'kosha', 'products'] as $section) {
        $page = $this->get('/ar/'.$section)->assertOk()->assertSee(msg('W-880'))->assertDontSeeHtml('data-item=')->assertDontSee('عرض المزيد');
        expect(Str::after($page->getContent(), 'data-empty'))->toMatch('~<a class="wbtn" href="https://wa\.me/962790000002\?text=~');
        $this->get('/en/'.$section)->assertSee('Nothing to show right now. Contact us on WhatsApp.');
    }
});

test('US-071 an address that is not there says 404, whatever is typed in it', function (string $address) {
    Website::item('service');
    $this->get($address)->assertNotFound();
})->with(['/ar/xyz', '/fr', '/ar/services/0', '/ar/services/99999999999999999999', '/site-photos/0', '/site-photos/99999999999999999999/480', '/site-photos/1/481']);

test('US-071 the number of database queries does not grow with the number of items', function () {
    $queries = function (string $address): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($address)->assertOk();

        return count(DB::getQueryLog());
    };
    foreach (['service', 'package', 'kosha', 'product'] as $kind) {
        $first[$kind] = Website::item($kind, ['price_display' => 'hide']);
    }
    Website::content('home', ['featured' => ['service:'.$first['service']->id]]);
    $this->get('/ar');   // the rows of SET-12 are made on the first visit
    $few = [$queries('/ar'), $queries('/ar/packages')];
    foreach (range(1, 12) as $i) {
        foreach (['service', 'package', 'kosha', 'product'] as $kind) {
            Website::item($kind, ['price_display' => 'hide']);
        }
    }

    expect([$queries('/ar'), $queries('/ar/packages')])->toBe($few);
});
