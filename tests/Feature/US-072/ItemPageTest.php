<?php

/*
 * US-072 · WEB-06 صفحة العنصر و«اطلب عبر واتساب»: the ready message with the item's name and link to the chosen branch
 * (AC-1, BR-172), an item that no longer shows on the website (AC-2, BR-170), nothing that books or pays (AC-3, A-95), and
 * what the page shows for each kind, in both languages. The choice of a branch, the photos and «نسخ الرابط» are tested in
 * tests/Browser/US-072.
 */

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Service;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    [$this->souq, $this->mall] = Website::branches();
    $this->mall->update(['name_en' => 'Mall branch', 'whatsapp' => '962790000004']);
});

/** The page of an address, to look inside it. */
function itemPage(string $address): HTMLDocument
{
    return HTMLDocument::createFromString(test()->get($address)->assertOk()->getContent(), LIBXML_NOERROR);
}

/** The texts of what a selector finds. @return list<string> */
function textsOf(HTMLDocument $page, string $selector): array
{
    return array_map(fn (Element $e) => Str::squish($e->textContent), iterator_to_array($page->querySelectorAll($selector)));
}

/** The WhatsApp link of a number with a message. */
function chatWith(string $number, string $message): string
{
    return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
}

test('US-072 AC-1 with «فرع المول» chosen, «اطلب عبر واتساب» opens its chat with the kosha\'s name and link', function () {
    $kosha = Website::item('kosha', ['name' => 'كوشة الورد الأبيض', 'name_en' => 'White rose kosha']);
    $arabic = 'مرحباً، أود الاستفسار عن: كوشة الورد الأبيض — '.url('/ar/kosha/'.$kosha->id);

    $page = itemPage('/ar/kosha/'.$kosha->id);
    $mall = $page->querySelector('[data-choose="'.$this->mall->id.'"]');
    expect(textsOf($page, '.wbr .lbl'))->toBe(['الفرع'])->and(textsOf($page, '[data-choose]'))->toBe(['فرع السوق', 'فرع المول'])
        // the link «فرع المول» gives to every order button of the page (the tap itself: tests/Browser/US-072)
        ->and($mall->getAttribute('data-chat'))->toBe(chatWith('962790000004', $arabic));

    // before a branch is chosen: the one of SET-12, here the first; «اطلب عبر واتساب» of the page and the one at the bottom of a phone
    $orders = iterator_to_array($page->querySelectorAll('a[data-order]'));
    expect($orders)->toHaveCount(2)->and(textsOf($page, 'a[data-order]'))->toBe(['اطلب عبر واتساب', 'اطلب عبر واتساب']);
    foreach ($orders as $order) {
        expect($order->getAttribute('href'))->toBe(chatWith('962790000002', $arabic))->and($order->getAttribute('target'))->toBe('_blank');
    }

    // the page in English: the message and the link too
    $english = 'Hello, I would like to ask about: White rose kosha — '.url('/en/kosha/'.$kosha->id);
    $page = itemPage('/en/kosha/'.$kosha->id);
    expect($page->querySelector('[data-choose="'.$this->mall->id.'"]')->getAttribute('data-chat'))->toBe(chatWith('962790000004', $english))
        ->and(textsOf($page, '[data-choose]'))->toBe(['Souq branch', 'Mall branch'])
        ->and($page->querySelector('.wbtn.big')->getAttribute('href'))->toBe(chatWith('962790000002', $english))
        ->and(textsOf($page, '.wbtn.big'))->toBe(['Order on WhatsApp']);
});

test('US-072 AC-2 the old link of an item taken off the website shows WEB-10, as for one that is disabled, deleted or never was', function (array $change) {
    $package = Website::item('package', ['name' => 'البكج الذهبي']);
    $this->get('/ar/packages/'.$package->id)->assertOk()->assertSee('البكج الذهبي');

    isset($change['deleted']) ? $package->delete() : $package->update($change);
    foreach (['ar' => 'الصفحة غير موجودة.', 'en' => 'Page not found.'] as $lang => $text) {
        $this->get("/$lang/packages/".$package->id)->assertNotFound()->assertSee($text)->assertSeeHtml('data-screen="WEB-10"')->assertDontSee('البكج الذهبي');
    }
})->with([
    '«يظهر على الموقع» switched off' => [['show_on_website' => false]],
    'disabled' => [['is_active' => false]],
    'deleted' => [['deleted' => true]],
]);

test('US-072 AC-2 an item opens only under its own section', function () {
    $service = Website::item('service');

    $this->get('/ar/services/'.$service->id)->assertOk();
    foreach (['/ar/kosha/'.$service->id, '/ar/services/'.($service->id + 1), '/ar/services/0'] as $address) {
        $this->get($address)->assertNotFound()->assertSee('الصفحة غير موجودة.');
    }
});

test('US-072 AC-3 no page of the website books or pays: it only reads, has no form, and every order goes to WhatsApp', function () {
    foreach (['service', 'package', 'kosha', 'product'] as $kind) {
        $items[$kind] = Website::item($kind, ['price_display' => $kind === 'kosha' ? 'hide' : 'price']);
    }
    $pages = ['/ar', '/en', '/ar/services', '/ar/packages', '/ar/kosha', '/ar/products', '/ar/gallery', '/ar/branches',
        '/ar/services/'.$items['service']->id, '/ar/packages/'.$items['package']->id, '/ar/kosha/'.$items['kosha']->id, '/en/products/'.$items['product']->id];
    $this->get('/ar');   // the rows of SET-12 are made on the first visit

    foreach ($pages as $address) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $page = itemPage($address);
        // nothing is written, so no booking and no payment
        expect(array_filter(array_column(DB::getQueryLog(), 'query'), fn (string $sql) => ! str_starts_with($sql, 'select')))->toBe([])
            ->and($page->querySelectorAll('form, input, select, textarea, [wire\:id]')->length)->toBe(0);
        foreach ($page->querySelectorAll('a[data-order], a.ask, [data-chat]') as $order) {
            expect($order->getAttribute('data-chat') ?? $order->getAttribute('href'))->toStartWith('https://wa.me/');
        }
        foreach ($page->querySelectorAll('a') as $link) {
            expect($link->getAttribute('href'))->not->toMatch('~login|pay|checkout|cart|book~i');
        }
    }
    expect([Booking::count(), BookingPayment::count(), Customer::count()])->toBe([0, 0, 0]);

    // and the website takes nothing from a visitor: its addresses answer to reading only
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => Str::startsWith($r->uri(), ['{lang}', 'sitemap', 'site-photos']));
    expect($routes)->not->toBeEmpty()->and($routes->flatMap->methods()->unique()->sort()->values()->all())->toBe(['GET', 'HEAD']);
    $this->post('/ar/packages/'.$items['package']->id)->assertMethodNotAllowed();
});

test('US-072 the page in its order: the way back, the photos, the name and «نسخ الرابط», the price, the description, the branch, the order, similar items', function () {
    $kosha = Website::item('kosha', ['name' => 'كوشة الورد', 'description_ar' => "كوشة بورد طبيعي\nتناسب القاعات الكبيرة", 'description_en' => 'Fresh flowers']);
    $kosha->saveGroups([['الثيمة', ['زفاف', 'حنة']]]);
    Website::photo($kosha);
    Website::item('kosha', ['name' => 'كوشة التراث']);

    $html = $this->get('/ar/kosha/'.$kosha->id)->assertOk()->assertSeeInOrder([
        'class="crumbs"', 'data-zoom="0"', '<h1>', 'data-copy=', 'data-price', 'كوشة بورد طبيعي', 'خيارات متاحة', 'data-choose=', 'class="wbtn big"', 'عناصر مشابهة', 'كوشة التراث',
    ], false)->getContent();
    // the lines of the description stay lines
    expect($html)->toContain("كوشة بورد طبيعي\nتناسب القاعات الكبيرة")->not->toContain('قيد البناء');

    $page = itemPage('/ar/kosha/'.$kosha->id);
    expect(textsOf($page, '.crumbs a'))->toBe(['الرئيسية', 'الكوشات والديكور'])->and(textsOf($page, '.crumbs [aria-current]'))->toBe(['كوشة الورد'])
        ->and(array_map(fn (Element $a) => $a->getAttribute('href'), iterator_to_array($page->querySelectorAll('.crumbs a'))))->toBe([url('/ar'), url('/ar/kosha')])
        ->and(textsOf($page, 'h1'))->toBe(['كوشة الورد'])
        ->and($page->querySelector('[data-copy]')->getAttribute('data-copy'))->toBe(url('/ar/kosha/'.$kosha->id))
        ->and($page->querySelector('.wnav [aria-current]')->getAttribute('data-go'))->toBe('WEB-04');   // the menu shows its section

    $page = itemPage('/en/kosha/'.$kosha->id);
    expect(textsOf($page, '.crumbs a'))->toBe(['Home', __('website.pages.WEB-04', [], 'en')])->and(textsOf($page, '.wdesc'))->toBe(['Fresh flowers'])
        ->and($page->querySelector('[data-copy]')->getAttribute('data-copy'))->toBe(url('/en/kosha/'.$kosha->id))->and(textsOf($page, '[data-copy]'))->toBe(['Copy link']);
});

test('US-072 #6 «نسخ الرابط» says S-880 in the page\'s language', function () {
    $service = Website::item('service');

    $this->get('/ar/services/'.$service->id)->assertSee('نسخ الرابط')->assertSeeHtml('data-copied>تم نسخ الرابط.<');
    $this->get('/en/services/'.$service->id)->assertSeeHtml('data-copied>Link copied.<')->assertDontSee('تم نسخ الرابط');
    expect(msg('S-880'))->toBe('تم نسخ الرابط.');
});

test('US-072 a package lists «تشمل»: its contents in their order with their quantities, and no price', function () {
    $package = Website::item('package', ['name' => 'البكج الذهبي', 'price_display' => 'hide', 'display_price_fils' => 555_000, 'booking_note' => 'ملاحظة داخلية للحجز']);
    $chairs = InventoryItem::factory()->create(['name' => 'كرسي ذهبي', 'name_en' => 'Gold chair', 'quantity' => 987]);
    $kosha = Website::item('kosha', ['name' => 'كوشة الورد', 'show_on_website' => false, 'display_price_fils' => 666_000]);
    $service = Service::factory()->withPrices(777_000)->create(['name' => 'فرقة دبكة']);
    $product = Website::item('product', ['name' => 'علب حنة', 'display_price_fils' => 888_000]);
    $package->saveItems([['inventory_item', $chairs->id, 100], ['kosha', $kosha->id, 1], ['service', $service->id, 1], ['product', $product->id, 2]]);

    $page = itemPage('/ar/packages/'.$package->id);
    expect(textsOf($page, '.winfo h2'))->toBe(['تشمل'])
        ->and(textsOf($page, '[data-contents] li'))->toBe(['كرسي ذهبي × 100', 'كوشة الورد', 'فرقة دبكة', 'علب حنة × 2'])
        // no prices of the contents, no note of the bookings and no stock
        ->and($page->body->textContent)->not->toMatch('/555|666|777|888|987|ملاحظة داخلية|د\.أ/u');
    $page = itemPage('/en/packages/'.$package->id);
    expect(textsOf($page, '.winfo h2'))->toBe(['Includes'])->and(textsOf($page, '[data-contents] li')[0])->toBe('Gold chair × 100')
        ->and(textsOf($page, '[data-contents] li')[1])->toBe('كوشة الورد');   // no English name: the Arabic one (A-94)
});

test('US-072 a package leaves out what a booking would not get: its disabled and deleted contents', function () {
    $package = Website::item('package');
    [$stays, $disabled, $deleted] = [Service::factory()->create(['name' => 'زفة شعبية']), Service::factory()->create(['name' => 'خدمة معطّلة']), Service::factory()->create(['name' => 'خدمة محذوفة'])];
    $package->saveItems([['service', $disabled->id, 1], ['service', $stays->id, 1], ['service', $deleted->id, 3]]);
    $disabled->update(['is_active' => false]);
    $deleted->delete();

    expect(textsOf(itemPage('/ar/packages/'.$package->id), '[data-contents] li'))->toBe(['زفة شعبية']);
    // with nothing left to list there is no heading either
    $stays->update(['is_active' => false]);
    $this->get('/ar/packages/'.$package->id)->assertOk()->assertDontSeeHtml('data-contents')->assertDontSee('<h2>تشمل', false);
});

test('US-072 a kosha lists «خيارات متاحة» by group; one with no options has no heading', function () {
    $kosha = Website::item('kosha');
    $kosha->saveGroups([['الثيمة', ['زفاف', 'حنة']], ['الورد', ['أحمر', 'أبيض', 'زهري']]]);

    $page = itemPage('/ar/kosha/'.$kosha->id);
    expect(textsOf($page, '.winfo h2'))->toBe(['خيارات متاحة'])
        ->and(textsOf($page, '[data-options] p'))->toBe(['الثيمة: زفاف، حنة', 'الورد: أحمر، أبيض، زهري']);
    expect(textsOf(itemPage('/en/kosha/'.$kosha->id), '.winfo h2'))->toBe(['Available options']);

    $plain = Website::item('kosha');
    $this->get('/ar/kosha/'.$plain->id)->assertOk()->assertDontSee('خيارات متاحة');
});

test('US-072 a made-to-order product says «مدة التجهيز»; a ready one, and one with no days, do not', function () {
    $made = Website::item('product', ['kind' => 'made_to_order', 'lead_days' => 7, 'quantity' => 0]);
    $ready = Website::item('product', ['name' => 'علب حنة', 'quantity' => 4321, 'lead_days' => 5]);   // it was made to order before
    $open = Website::item('product', ['kind' => 'made_to_order', 'lead_days' => null, 'quantity' => 0]);

    expect(textsOf(itemPage('/ar/products/'.$made->id), '[data-lead]'))->toBe(['مدة التجهيز 7 أيام'])
        ->and(textsOf(itemPage('/en/products/'.$made->id), '[data-lead]'))->toBe(['Preparation time 7 days'])
        ->and(textsOf(itemPage('/ar/products/'.$open->id), '[data-lead]'))->toBe([]);
    // the quantity in stock is not for visitors
    $page = itemPage('/ar/products/'.$ready->id);
    expect(textsOf($page, '[data-lead]'))->toBe([])->and(textsOf($page, '.winfo')[0])->toContain('علب حنة')->not->toContain('4321');
});

test('US-072 the price follows «طريقة عرض السعر»; for «إخفاء» «اسألنا عن السعر» asks about this item', function () {
    $kosha = Website::item('kosha', ['name' => 'كوشة الورد', 'price_display' => 'from', 'display_price_fils' => 250_000]);
    $address = '/ar/kosha/'.$kosha->id;
    expect(textsOf(itemPage($address), '.winfo [data-price]'))->toBe(['ابتداءً من 250 د.أ']);
    $kosha->update(['price_display' => 'price']);
    expect(textsOf(itemPage($address), '.winfo [data-price]'))->toBe(['250 د.أ']);

    $kosha->update(['price_display' => 'hide']);
    $page = itemPage($address);
    $ask = $page->querySelector('.winfo .wprice');
    expect(textsOf($page, '[data-price]'))->toBe([])->and(Str::squish($ask->textContent))->toBe('اسألنا عن السعر')
        ->and($ask->getAttribute('href'))->toBe(chatWith('962790000002', 'مرحباً، أود الاستفسار عن: كوشة الورد — '.url($address)))
        ->and($ask->hasAttribute('data-order'))->toBeTrue()   // so it follows the chosen branch too
        ->and($page->body->textContent)->not->toContain('250');
});

test('US-072 the branch buttons show only for more than one active branch with a number; SET-12\'s branch comes first', function () {
    $service = Website::item('service', ['name' => 'زفة شعبية']);
    $address = '/ar/services/'.$service->id;
    $message = 'مرحباً، أود الاستفسار عن: زفة شعبية — '.url($address);
    $order = fn () => itemPage($address)->querySelector('.wbtn.big')?->getAttribute('href');
    $pressed = fn () => textsOf(itemPage($address), '[data-choose][aria-pressed="true"]');

    expect($pressed())->toBe(['فرع السوق'])->and($order())->toBe(chatWith('962790000002', $message));
    Website::content('contact', ['wa_branch_id' => $this->mall->id]);
    expect($pressed())->toBe(['فرع المول'])->and($order())->toBe(chatWith('962790000004', $message));

    // a third branch: offered while it is active and has a number to open
    $third = Branch::create(['name' => 'فرع ثالث', 'sort' => 3]);
    expect(textsOf(itemPage($address), '[data-choose]'))->toBe(['فرع السوق', 'فرع المول']);
    $third->update(['whatsapp' => '962790000005']);
    expect(textsOf(itemPage($address), '[data-choose]'))->toBe(['فرع السوق', 'فرع المول', 'فرع ثالث']);
    $third->update(['is_active' => false]);

    // one branch left: no choice, and its number
    $this->mall->update(['is_active' => false]);
    $this->get($address)->assertDontSeeHtml('data-choose')->assertDontSee('class="lbl"', false);
    expect($order())->toBe(chatWith('962790000002', $message));

    // no active branch: the page still opens, with nothing to order through (#4)
    $this->souq->update(['is_active' => false]);
    $this->get($address)->assertOk()->assertSee('زفة شعبية')->assertDontSeeHtml('data-order')->assertDontSee('wa.me');
});

test('US-072 #7 up to four similar items of the same kind, never the item itself or one that does not show', function () {
    $item = Website::item('product', ['name' => 'ب صينية']);
    foreach (['أ شمع', 'ت علبة', 'ث لوحة', 'ج كيس', 'ح طوق'] as $name) {
        $others[$name] = Website::item('product', ['name' => $name]);
    }
    Website::item('product', ['name' => 'ا منتج مخفي', 'show_on_website' => false]);
    Website::item('service', ['name' => 'ا خدمة']);

    $page = itemPage('/ar/products/'.$item->id);
    expect(textsOf($page, '[data-section="similar"] h3'))->toBe(['أ شمع', 'ت علبة', 'ث لوحة', 'ج كيس'])
        ->and($page->querySelector('[data-section="similar"] h3 a')->getAttribute('href'))->toBe(url('/ar/products/'.$others['أ شمع']->id));
    expect(textsOf(itemPage('/en/products/'.$item->id), '[data-section="similar"] h2'))->toBe(['Similar items']);

    // the only one of its kind
    $this->get('/ar/kosha/'.Website::item('kosha')->id)->assertOk()->assertDontSee('عناصر مشابهة');
});

test('US-072 #1 the arrows and the small photos show from two photos on, in the order of the form; with none, the rose of the brand', function () {
    $kosha = Website::item('kosha', ['name' => 'كوشة الورد']);
    $address = '/ar/kosha/'.$kosha->id;
    $page = itemPage($address);
    expect($page->querySelectorAll('.wmainimg .noimg')->length)->toBe(1)->and($page->querySelectorAll('[data-zoom], [data-enlarged], .wthumbs')->length)->toBe(0);

    $photos = [Website::photo($kosha)];
    $page = itemPage($address);
    expect($page->querySelectorAll('[data-zoom]')->length)->toBe(1)->and($page->querySelectorAll('[data-enlarged] figure')->length)->toBe(1)
        ->and($page->querySelectorAll('.wthumbs, [data-previous], [data-next]')->length)->toBe(0)
        ->and($page->querySelector('[data-zoom]')->getAttribute('aria-label'))->toBe('تكبير: كوشة الورد');

    $photos[] = Website::photo($kosha);
    $photos[] = Website::photo($kosha);
    $photos[0]->update(['sort' => 9]);   // moved to the end
    $page = itemPage($address);
    $numbers = fn (string $selector) => array_map(fn (Element $e) => (int) Str::match('~site-photos/(\d+)~', $e->getAttribute('src')), iterator_to_array($page->querySelectorAll($selector)));
    $order = [$photos[1]->id, $photos[2]->id, $photos[0]->id];
    expect($numbers('.wmainimg img'))->toBe($order)->and($numbers('.wthumbs img'))->toBe($order)->and($numbers('[data-enlarged] img'))->toBe($order)
        ->and($page->querySelectorAll('.wgal [data-previous], .wgal [data-next]')->length)->toBe(2)
        ->and(textsOf($page, '[data-enlarged] figcaption'))->toBe(['كوشة الورد', 'كوشة الورد', 'كوشة الورد']);
    // the photos open for a visitor who is not signed in
    foreach ($page->querySelectorAll('.wgal img, [data-enlarged] img') as $img) {
        $this->get($img->getAttribute('src'))->assertOk();
    }
});

test('US-072 NFR-17 search engines and shared links get the item: its name, its description, its photo and both languages', function () {
    $package = Website::item('package', ['name' => 'البكج الذهبي', 'name_en' => 'Gold package', 'description_ar' => 'كوشة ذهبية ومرآة ترحيب', 'description_en' => 'A gold kosha']);
    $photo = Website::photo($package);

    $page = itemPage('/en/packages/'.$package->id);
    $meta = fn (string $name) => $page->querySelector("meta[name=\"$name\"], meta[property=\"$name\"]")?->getAttribute('content');
    expect($page->title)->toBe('Gold package | Dania Baibars')->and($meta('description'))->toBe('A gold kosha')->and($meta('robots'))->toBeNull()
        ->and($meta('og:title'))->toBe('Gold package | Dania Baibars')->and($meta('og:image'))->toBe(route('website.photo', $photo))
        ->and($page->querySelector('link[rel="canonical"]')->getAttribute('href'))->toBe(url('/en/packages/'.$package->id))
        ->and($page->querySelector('link[hreflang="ar"]')->getAttribute('href'))->toBe(url('/ar/packages/'.$package->id));
    $this->get('/ar/packages/'.$package->id)->assertSee('كوشة ذهبية ومرآة ترحيب')->assertDontSeeHtml('noindex');
});

test('US-072 any sign in a name is safe on the page and whole in the message', function () {
    $name = 'كوشة "A&B" <b>#1</b> 100% + ورد';
    $service = Website::item('service', ['name' => $name, 'description_ar' => '<script>alert(1)</script> & وصف']);

    $page = itemPage('/ar/services/'.$service->id);
    expect(textsOf($page, 'h1'))->toBe([$name])->and($page->querySelectorAll('h1 b, .wdesc script')->length)->toBe(0)
        ->and($page->querySelector('.wbtn.big')->getAttribute('href'))->toBe(chatWith('962790000002', "مرحباً، أود الاستفسار عن: $name — ".url('/ar/services/'.$service->id)));
    parse_str(parse_url($page->querySelector('.wbtn.big')->getAttribute('href'), PHP_URL_QUERY), $sent);
    expect(array_keys($sent))->toBe(['text'])->and($sent['text'])->toContain($name);
});

test('US-072 the number of database queries does not grow with the contents, the options, the photos or the similar items', function () {
    $queries = function (string $address): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($address)->assertOk();

        return count(DB::getQueryLog());
    };
    [$package, $kosha] = [Website::item('package'), Website::item('kosha')];
    $fill = function (int $n) use ($package, $kosha) {
        $package->saveItems(Service::factory($n)->create()->map(fn (Service $s) => ['service', $s->id, 1])->all());
        $kosha->saveGroups(array_map(fn (int $i) => ['مجموعة '.$i, ['أحمر', 'أبيض']], range(1, $n)));
        foreach (range(1, $n) as $i) {
            foreach (['package' => $package, 'kosha' => $kosha] as $kind => $item) {
                Website::photo($item);
                Website::item($kind);
            }
        }

        return ['/ar/packages/'.$package->id, '/ar/kosha/'.$kosha->id];
    };
    $few = array_map($queries, tap($fill(1), fn ($pages) => $this->get($pages[0])));   // the rows of SET-12 are made on the first visit

    expect(array_map($queries, $fill(6)))->toBe($few);
});
