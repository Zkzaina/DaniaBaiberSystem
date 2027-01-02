<?php

/*
 * The landing front of WEB-01 («صفحة الهبوط», asked by Zeina on 30-12-2026), as a visitor gets it: drawn only while SET-12 has
 * it switched on (AC-1), with the texts of SET-12 (AC-2), only the parts that are on and have something to show (AC-3), the
 * packages of the catalogue (AC-4), a request that is written in the browser and sent nowhere (AC-5, A-95) and the henna
 * studio while its page is there (AC-9). Like every page of the website it sets no cookie (AC-10) and tells search engines
 * the same things (AC-11). It opens light: the film and the game are not loaded with it, and a delivered photo offers its
 * lighter copies (AC-12). SET-12's side (AC-6 to AC-8) is in LandingContentTest.php, and the game as the script runs it in
 * tests/Browser/Landing. What else the script does in the browser (the colours on the photos, the enlarged photo, the
 * WhatsApp message, the film that starts after the page and rests off the screen) and the look are manual QA.
 */

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Package;
use App\Models\Service;
use App\Support\WebsiteContent;
use App\Support\WebsiteLanding;
use App\Support\WebsitePhotos;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    [$this->souq, $this->mall] = Website::branches();
    WebsiteLanding::$studioFile = __DIR__.'/no-game.html';   // the game is not there, unless a test puts it
});

afterEach(function () {
    WebsiteLanding::$studioFile = null;
});

/** Switches the landing front on, with these fields of «صفحة الهبوط». */
function landingOn(array $fields = []): void
{
    Website::content('landing', ['enabled' => true] + $fields);
}

/** The page of an address, to look inside it. */
function landingDom(string $address = '/ar'): HTMLDocument
{
    return HTMLDocument::createFromString(test()->get($address)->assertOk()->getContent(), LIBXML_NOERROR);
}

/** The texts of what a selector finds. @return list<string> */
function landingTexts(HTMLDocument $page, string $selector): array
{
    return array_map(fn (Element $e) => Str::squish($e->textContent), iterator_to_array($page->querySelectorAll($selector)));
}

/** An attribute of everything a selector finds. @return list<?string> */
function landingAttributes(HTMLDocument $page, string $selector, string $attribute): array
{
    return array_map(fn (Element $e) => $e->getAttribute($attribute), iterator_to_array($page->querySelectorAll($selector)));
}

/** What the page hands to its script. */
function landingData(HTMLDocument $page): array
{
    return json_decode($page->querySelector('#landing-data')->textContent, true, flags: JSON_THROW_ON_ERROR);
}

test('LANDING AC-1 WEB-01 keeps its classic front until «صفحة الهبوط» is switched on; then both languages show the landing page', function () {
    $this->get('/ar')->assertOk()->assertSeeHtml('data-screen="WEB-01"')->assertSeeHtml('class="wlang"')->assertDontSeeHtml('data-front="landing"');

    landingOn();
    foreach (['ar' => 'rtl', 'en' => 'ltr'] as $lang => $direction) {
        $this->get('/'.$lang)->assertOk()->assertSeeHtml('<html lang="'.$lang.'" dir="'.$direction.'">')
            ->assertSeeHtml('<body data-screen="WEB-01" data-front="landing">')->assertDontSeeHtml('class="wlang"')
            ->assertSeeHtml(asset('css/dania-landing.css'))->assertSeeHtml(asset('js/dania-landing.js'))
            ->assertDontSeeHtml('livewire')->assertDontSeeHtml('dania-site.css');   // a page of its own, with its own styles and script
    }
    // the other pages of the website keep their frame
    $this->get('/ar/packages')->assertOk()->assertSeeHtml('class="wlang"')->assertDontSeeHtml('data-front="landing"');

    Website::content('landing', ['enabled' => false]);
    $this->get('/ar')->assertOk()->assertSeeHtml('class="wlang"')->assertDontSeeHtml('data-front="landing"');
});

test('LANDING AC-2 the texts are SET-12\'s: the title of «الرئيسية» on two lines, the rest from «صفحة الهبوط», in Arabic where there is no English (A-94)', function () {
    Website::content('home', ['title' => ['ar' => 'كل مناسبة حكاية تستحق الاحتفال', 'en' => ''], 'sub' => ['ar' => 'ننظّم حفلتك من أولها إلى آخرها', 'en' => 'We plan your party from start to end']]);
    landingOn(['eyebrow' => ['ar' => 'لمسة تراثية', 'en' => 'A heritage touch'], 'film_caption' => ['ar' => 'لحظات من حفلاتنا', 'en' => ''],
        'story' => ['heading' => ['ar' => 'حكاية الحناء', 'en' => 'The henna story']], 'contact_heading' => ['ar' => 'زورينا في إربد', 'en' => '']]);

    $page = landingDom('/ar');
    expect($page->querySelector('h1')->innerHTML)->toBe('كل مناسبة<br><span>حكاية تستحق الاحتفال</span>')
        ->and(landingTexts($page, '#home .eyebrow'))->toBe(['لمسة تراثية'])
        ->and(landingTexts($page, '#home .sub'))->toBe(['ننظّم حفلتك من أولها إلى آخرها'])
        ->and(landingTexts($page, '#home figcaption'))->toBe(['لحظات من حفلاتنا'])
        ->and(landingTexts($page, '#story h2'))->toBe(['حكاية الحناء'])
        ->and(landingTexts($page, '#contact h2'))->toBe(['زورينا في إربد']);

    $page = landingDom('/en');
    expect($page->querySelector('h1')->innerHTML)->toBe('كل مناسبة<br><span>حكاية تستحق الاحتفال</span>')   // no English title: the Arabic one
        ->and(landingTexts($page, '#home .eyebrow'))->toBe(['A heritage touch'])
        ->and(landingTexts($page, '#home .sub'))->toBe(['We plan your party from start to end'])
        ->and(landingTexts($page, '#home figcaption'))->toBe(['لحظات من حفلاتنا'])
        ->and(landingTexts($page, '#story h2'))->toBe(['The henna story'])
        ->and(landingTexts($page, '#contact h2'))->toBe(['زورينا في إربد']);

    // the first half of the words, then the rest; a title of one word has no second line
    expect(WebsiteLanding::titleLines('one two three'))->toBe(['one', 'two three'])->and(WebsiteLanding::titleLines('  أهلاً  '))->toBe(['أهلاً', '']);
    Website::content('home', ['title' => ['ar' => 'أهلاً'], 'sub' => ['ar' => '', 'en' => '']]);
    Website::content('landing', ['eyebrow' => ['ar' => '', 'en' => '']]);   // an emptied line is not drawn
    $page = landingDom('/ar');
    expect($page->querySelector('h1')->innerHTML)->toBe('أهلاً')
        ->and($page->querySelector('#home .eyebrow'))->toBeNull()->and($page->querySelector('#home .sub'))->toBeNull();
});

test('LANDING AC-3 a part that is switched off or has nothing to show is not drawn, and the menu holds the parts of the page, then the other pages no part stands for', function () {
    WebsiteLanding::$studioFile = __FILE__;   // the game is there
    Website::item('package', ['name' => 'باقة الورد']);
    landingOn();
    $parts = fn (HTMLDocument $page) => landingAttributes($page, 'main > [data-section]', 'data-section');
    $menu = fn (HTMLDocument $page) => landingAttributes($page, '#nav > a:not([data-language])', 'href');   // the parts of the page
    $pages = fn (HTMLDocument $page) => landingAttributes($page, '#nav [data-go]', 'data-go');               // the website's other pages

    $page = landingDom();
    expect($parts($page))->toBe(['home', 'story', 'services', 'ideas', 'studio', 'packages', 'details', 'booking', 'contact'])
        ->and($menu($page))->toBe(['#home', '#services', '#packages', '#works', '#studio', '#contact'])
        ->and($pages($page))->toBe(['WEB-04', 'WEB-05', 'WEB-07'])   // «الخدمات», «الباقات» and the branches are parts of this page
        ->and(landingTexts($page, '#nav a:not([data-language])'))->toBe(['الرئيسية', 'الخدمات', 'الباقات', 'أفكار الديكور', 'استوديو الحناء', 'الكوشات والديكور', 'المنتجات', 'المعرض', 'الفروع والتواصل'])
        ->and(landingTexts($page, '#services [data-tile]'))->toBe(['ليلة الحناء', 'الأعراس', 'الخطوبة', 'أعياد الميلاد'])
        ->and(array_unique(landingAttributes($page, '#services [data-tile]', 'href')))->toBe(['#packages'])   // a tile opens what a visitor asks from
        ->and(landingAttributes($page, '#home .actions a', 'href'))->toBe(['#works', '#booking']);
    expect(landingTexts(landingDom('/en'), '#nav a:not([data-language])'))->toBe(['Home', 'Services', 'Packages', 'Decor ideas', 'Henna studio', 'Kosha and decor', 'Products', 'Gallery', 'Branches and contact']);

    // switched off in SET-12; without the request, the way to ask is the WhatsApp button
    Website::content('landing', ['show' => ['services' => false, 'studio' => false, 'booking' => false]]);
    $page = landingDom();
    expect($parts($page))->toBe(['home', 'story', 'ideas', 'packages', 'details', 'contact'])
        ->and($menu($page))->toBe(['#home', '#packages', '#works', '#contact'])
        ->and($pages($page))->toBe(['WEB-02', 'WEB-04', 'WEB-05', 'WEB-07'])   // no «خدماتنا» on the page: the menu links the page of the services
        ->and($page->querySelector('#home a.try'))->toBeNull()->and($page->querySelector('a[href="#booking"]'))->toBeNull()
        ->and($page->querySelector('#home a[data-order]')->getAttribute('href'))->toStartWith('https://wa.me/962790000002?text=')
        ->and($page->querySelector('#details .contents a.btn')->getAttribute('href'))->toStartWith('https://wa.me/962790000002?text=');

    // nothing to show: no package on the website, the two lists of photos emptied, no text in any tile
    Package::query()->update(['show_on_website' => false]);
    WebsiteContent::row('story')->update(['content' => ['items' => []]]);
    WebsiteContent::row('ideas')->update(['content' => ['items' => []]]);
    Website::content('landing', ['show' => ['services' => true, 'booking' => true], 'tiles' => array_fill(0, 4, ['ar' => ' ', 'en' => ''])]);
    $page = landingDom();
    expect($parts($page))->toBe(['home', 'booking', 'contact'])
        ->and($menu($page))->toBe(['#home', '#contact'])
        ->and($pages($page))->toBe(['WEB-02', 'WEB-03', 'WEB-04', 'WEB-05', 'WEB-07'])
        ->and(landingAttributes($page, '#home .actions a', 'href'))->toBe(['#booking'])
        ->and($page->querySelector('#viewer'))->toBeNull()->and($page->querySelector('#bookPackage'))->toBeNull()
        ->and(landingData($page)['packages'])->toBe([]);

    // one tile with a text, and no package to ask from: it opens the request
    Website::content('landing', ['tiles' => [1 => ['ar' => 'الأعراس']]]);
    $page = landingDom();
    expect(landingTexts($page, '#services [data-tile]'))->toBe(['الأعراس'])->and(landingAttributes($page, '#services [data-tile]', 'href'))->toBe(['#booking'])
        ->and($menu($page))->toBe(['#home', '#services', '#contact'])
        ->and($pages($page))->toBe(['WEB-03', 'WEB-04', 'WEB-05', 'WEB-07']);
});

test('LANDING the menu holds the website\'s other pages that no part of the page stands for, before «الفروع والتواصل» and under «المزيد» in the row', function () {
    // asked by Zeina on 01-01-2027: the pages the foot links show in the menu at the top
    expect(WebsiteLanding::menuPages(['home', 'services', 'packages', 'works', 'studio', 'contact']))->toBe(['WEB-04', 'WEB-05', 'WEB-07'])
        ->and(WebsiteLanding::menuPages(['home', 'contact']))->toBe(['WEB-02', 'WEB-03', 'WEB-04', 'WEB-05', 'WEB-07']);

    Website::item('package', ['name' => 'باقة الورد']);
    landingOn();
    $links = fn (HTMLDocument $page) => array_combine(landingTexts($page, '#morePages a'), landingAttributes($page, '#morePages a', 'href'));
    $address = fn (string $lang) => fn (string $route) => route($route, ['lang' => $lang]);

    $page = landingDom('/ar');
    expect($links($page))->toBe(array_combine(['الكوشات والديكور', 'المنتجات', 'المعرض'], array_map($address('ar'), ['web04', 'web05', 'web07'])))
        // «المزيد» opens them in the row: a button that names what it opens, closed when the page comes
        ->and(landingTexts($page, '#nav .others > #more'))->toBe(['المزيد'])
        ->and(landingAttributes($page, '#more', 'aria-controls'))->toBe(['morePages'])->and(landingAttributes($page, '#more', 'aria-expanded'))->toBe(['false'])
        ->and($page->querySelector('#more + #morePages'))->not->toBeNull()
        // its place: after the parts of the page, before the way to ask
        ->and($page->querySelector('#nav > a[href="#works"] + .others + a.pill')?->getAttribute('href'))->toBe('#contact');
    $page = landingDom('/en');
    expect($links($page))->toBe(array_combine(['Kosha and decor', 'Products', 'Gallery'], array_map($address('en'), ['web04', 'web05', 'web07'])))
        ->and(landingTexts($page, '#more'))->toBe(['More']);
    foreach (['web04', 'web05', 'web07'] as $route) {
        $this->get(route($route, ['lang' => 'ar']))->assertOk();
    }

    // a name is in the menu once: without its part on the page, «الباقات» is the page of the packages
    Package::query()->update(['show_on_website' => false]);
    $page = landingDom('/ar');
    expect($page->querySelector('#nav a[href="#packages"]'))->toBeNull()
        ->and($links($page))->toBe(array_combine(['الباقات', 'الكوشات والديكور', 'المنتجات', 'المعرض'], array_map($address('ar'), ['web03', 'web04', 'web05', 'web07'])));
});

test('LANDING AC-3 the two lists of photos are drawn as the design asks: four scenes, then two large ideas and a strip', function () {
    landingOn();

    $page = landingDom();
    $story = WebsiteContent::items('story');
    expect(landingAttributes($page, '#story [data-shot] img', 'src'))->toBe(array_map(fn (int $n) => asset("landing/story-$n.jpg"), [1, 2, 3, 4]))
        ->and(landingTexts($page, '#story [data-shot] bdi'))->toBe($story->map(fn (array $shot) => $shot['cap']['ar'])->all())
        ->and(landingAttributes($page, '#story [data-shot] img', 'alt'))->toBe($story->map(fn (array $shot) => $shot['cap']['ar'])->all())
        ->and(landingTexts($page, '#story [data-shot] i'))->toBe(['01', '02', '03', '04']);

    $ideas = WebsiteContent::items('ideas');
    expect($ideas)->toHaveCount(8)
        ->and(landingAttributes($page, '#works .pair [data-idea]', 'data-full'))->toBe([asset('landing/idea-1.webp'), asset('landing/idea-2.webp')])
        ->and($page->querySelector('#works .pair')->getAttribute('style'))->toBe('--split:1.5fr 0.6667fr')   // each as wide as its shape asks
        ->and(landingAttributes($page, '#works .pair [data-idea]', 'class'))->toBe(['idea', 'idea tall'])
        ->and(landingAttributes($page, '#strip [data-idea]', 'data-full'))->toBe(array_map(fn (int $n) => asset("landing/idea-$n.webp"), range(3, 8)))
        ->and(landingTexts($page, '#works [data-idea] .name'))->toBe($ideas->map(fn (array $idea) => $idea['cap']['ar'])->all())
        ->and(landingTexts($page, '#works [data-idea] .cap i'))->toBe(['٠١', '٠٢', '٠٣', '٠٤', '٠٥', '٠٦', '٠٧', '٠٨'])
        ->and($page->querySelector('#works .pair img')->getAttribute('style'))->toBe('aspect-ratio:1536/1024')
        ->and($page->querySelector('#viewer'))->not->toBeNull();

    $page = landingDom('/en');
    expect(landingTexts($page, '#works [data-idea] .name'))->toBe($ideas->map(fn (array $idea) => $idea['cap']['en'])->all())
        ->and(landingTexts($page, '#works [data-idea] .cap i'))->toBe(['01', '02', '03', '04', '05', '06', '07', '08']);

    // with two photos or fewer there is no strip
    WebsiteContent::row('ideas')->update(['content' => ['items' => array_slice(WebsiteContent::row('ideas')->content['items'], 0, 1)]]);
    $page = landingDom();
    expect($page->querySelector('#works .pair')->getAttribute('class'))->toBe('pair solo')->and($page->querySelector('#strip'))->toBeNull();
});

test('LANDING AC-4 the packages are the catalogue\'s: only those that show on the website, with their price, photos and contents', function () {
    $gold = Website::item('package', ['name' => 'البكج الذهبي', 'name_en' => 'Gold package', 'description_ar' => "كوشة ذهبية\nمرآة ترحيب\nسطر ثالث", 'price_display' => 'from', 'display_price_fils' => 450_000]);
    $rose = Website::item('package', ['name' => 'باقة الورد', 'price_display' => 'hide']);
    Website::item('package', ['name' => 'باقة مخفية', 'show_on_website' => false]);
    Website::item('package', ['name' => 'باقة معطّلة', 'is_active' => false]);
    Website::item('package', ['name' => 'باقة محذوفة'])->delete();
    [$first, $second] = [Website::photo($gold), Website::photo($gold)];
    $zaffa = Website::item('service', ['name' => 'زفة شعبية', 'name_en' => 'Folk zaffa']);
    $disabled = Service::factory()->create(['name' => 'خدمة معطّلة', 'is_active' => false]);
    $chairs = InventoryItem::factory()->create(['name' => 'كرسي ذهبي']);
    $gold->saveItems([['inventory_item', $chairs->id, 100], ['service', $disabled->id, 1], ['service', $zaffa->id, 1]]);
    Website::content('home', ['featured' => ['package:'.$rose->id]]);   // «عناصر مميزة»: the package the page opens on
    landingOn();

    $page = landingDom();
    expect(landingAttributes($page, '.plan', 'data-item'))->toBe(['package:'.$gold->id, 'package:'.$rose->id])
        ->and(landingTexts($page, '.plan h3'))->toBe(['البكج الذهبي', 'باقة الورد'])
        ->and(landingTexts($page, '.plan [data-price]'))->toBe(['ابتداءً من 450 د.أ', 'اسألنا عن السعر'])
        ->and(landingTexts($page, '.plan[data-p="0"] .plan-body p'))->toBe(['كوشة ذهبية مرآة ترحيب'])   // the first two lines of its description
        ->and($page->querySelector('.plan[data-p="0"] img.colorpic')->getAttribute('src'))->toBe(WebsitePhotos::url($first->id, 960))
        ->and($page->querySelector('.plan[data-p="1"] .cover .noimg'))->not->toBeNull()   // no photo: the rose of the brand
        // it opens on the featured package
        ->and(landingAttributes($page, '.plan.chosen', 'data-p'))->toBe(['1'])
        ->and(landingAttributes($page, '.board:not([hidden])', 'data-board'))->toBe(['1'])
        // their names stand above their cards, not above the details (asked by Zeina on 02-01-2027)
        ->and(landingTexts($page, '#packages .tabs [data-plan]'))->toBe(['البكج الذهبي', 'باقة الورد'])
        ->and(landingTexts($page, '#packages .tabs [aria-pressed="true"]'))->toBe(['باقة الورد'])
        ->and($page->querySelector('#details .tabs'))->toBeNull()
        ->and($page->querySelector('#packages .tabs + .plan-row'))->not->toBeNull()
        // «ماذا تشمل الباقة؟» as WEB-06: what a booking would take, the quantity when there is more than one, no prices
        ->and(landingTexts($page, '[data-board="0"] [data-contents] li'))->toBe(['كرسي ذهبي × 100', 'زفة شعبية'])
        ->and($page->querySelector('[data-board="1"] [data-contents]'))->toBeNull()
        ->and(landingTexts($page, '.board .total'))->toBe(['سعر الباقة: ابتداءً من 450 د.أ', 'اسألنا عن السعر'])
        ->and(landingAttributes($page, '[data-board="0"] [data-shot-pick] img', 'src'))->toBe([WebsitePhotos::url($first->id, 960), WebsitePhotos::url($second->id, 960)])
        ->and($page->querySelector('[data-board="1"] [data-expand]'))->toBeNull()
        // the request: the packages to choose from, and the visible services as «إضافات»
        ->and(landingTexts($page, '#bookPackage option'))->toBe(['البكج الذهبي (ابتداءً من 450 د.أ)', 'باقة الورد (اسألنا عن السعر)'])
        ->and(landingAttributes($page, '#bookPackage option[selected]', 'value'))->toBe(['1'])
        ->and(landingAttributes($page, '#extraBox input[type="checkbox"]', 'value'))->toBe(['زفة شعبية'])
        ->and($page->querySelector('[data-all]'))->toBeNull();
    // nothing of what the website does not show (each on its own: «not toContain» of several passes when one is missing)
    $html = $this->get('/ar')->getContent();
    foreach (['باقة مخفية', 'باقة معطّلة', 'باقة محذوفة', 'خدمة معطّلة'] as $hidden) {
        expect($html)->not->toContain($hidden);
    }
    // the card keeps to the first two lines of the description (above); its board gives it whole
    expect(landingTexts($page, '[data-board="0"] .desc'))->toBe(['كوشة ذهبية مرآة ترحيب سطر ثالث']);

    // what the script works with: the name, the shown price (none: «اسألنا عن السعر») and the photos in two sizes
    $data = landingData($page);
    expect($data['chosen'])->toBe(1)
        ->and($data['packages'])->toBe([
            ['name' => 'البكج الذهبي', 'price' => 'ابتداءً من 450 د.أ', 'shots' => [
                ['src' => WebsitePhotos::url($first->id, 960), 'full' => WebsitePhotos::url($first->id)],
                ['src' => WebsitePhotos::url($second->id, 960), 'full' => WebsitePhotos::url($second->id)],
            ]],
            ['name' => 'باقة الورد', 'price' => null, 'shots' => []],
        ]);

    // in English, with the Arabic name where there is no English one
    $page = landingDom('/en');
    expect(landingTexts($page, '.plan h3'))->toBe(['Gold package', 'باقة الورد'])
        ->and(landingTexts($page, '.plan [data-price]'))->toBe(['From 450 JOD', 'Ask us about the price'])
        ->and(landingTexts($page, '[data-board="0"] [data-contents] li'))->toBe(['كرسي ذهبي × 100', 'Folk zaffa']);

    // more than six: six cards, and «عرض الكل» opens WEB-03
    foreach (range(1, 5) as $i) {
        Website::item('package', ['name' => 'باقة رقم '.$i]);
    }
    $page = landingDom();
    expect($page->querySelectorAll('.plan')->length)->toBe(6)->and($page->querySelectorAll('.board')->length)->toBe(6)
        ->and($page->querySelector('[data-all]')->getAttribute('href'))->toBe(route('web03', ['lang' => 'ar']));

    // the six are the first of the catalogue (by name), drawn from the lightest shown price: 350, then «ابتداءً من 450», then the hidden one.
    // A featured package the six would leave out is drawn all the same, in place of the last of them that is not featured;
    // and the page opens on the first of «عناصر مميزة» in the manager's order, not in the catalogue's
    expect(landingTexts($page, '.plan h3'))->toBe(['باقة رقم 1', 'باقة رقم 2', 'باقة رقم 3', 'باقة رقم 4', 'البكج الذهبي', 'باقة الورد']);
    $fifth = Package::where('name', 'باقة رقم 5')->sole();
    Website::content('home', ['featured' => ['package:'.$fifth->id, 'package:'.$gold->id]]);
    $page = landingDom();
    expect(landingTexts($page, '.plan h3'))->toBe(['باقة رقم 1', 'باقة رقم 2', 'باقة رقم 3', 'باقة رقم 5', 'البكج الذهبي', 'باقة الورد'])
        ->and(landingTexts($page, '.plan.chosen h3'))->toBe(['باقة رقم 5'])
        ->and(landingData($page)['chosen'])->toBe(3)
        ->and($page->querySelector('[data-all]'))->not->toBeNull();
});

test('LANDING AC-4 the packages are drawn from the lightest shown price to the heaviest: a hidden price comes after, and one price keeps the order of the names', function () {
    // as Zeina's page shows them: «الفضي», «الذهبي», «الماسي» (asked by her on 02-01-2027). Made here in another order
    Website::item('package', ['name' => 'البكج الماسي', 'display_price_fils' => 790_000]);
    $gold = Website::item('package', ['name' => 'البكج الذهبي', 'display_price_fils' => 380_000]);
    Website::item('package', ['name' => 'البكج الفضي', 'price_display' => 'from', 'display_price_fils' => 199_000]);
    Website::item('package', ['name' => 'البكج الأول', 'price_display' => 'hide', 'display_price_fils' => 50_000]);   // its number is not shown, so it does not count
    Website::item('package', ['name' => 'البكج البرونزي', 'display_price_fils' => 380_000]);   // the price of «الذهبي»: the name decides
    landingOn();
    $order = ['البكج الفضي', 'البكج البرونزي', 'البكج الذهبي', 'البكج الماسي', 'البكج الأول'];

    $page = landingDom();
    expect(landingTexts($page, '.plan h3'))->toBe($order)
        ->and(landingTexts($page, '#packages .tabs [data-plan]'))->toBe($order)
        ->and(landingTexts($page, '.board .dtitle'))->toBe($order)
        ->and(landingTexts($page, '.plan [data-price]'))->toBe(['ابتداءً من 199 د.أ', '380 د.أ', '380 د.أ', '790 د.أ', 'اسألنا عن السعر'])
        ->and(landingTexts($page, '.plan.chosen h3'))->toBe(['البكج الفضي']);   // with nothing featured it opens on the first

    Website::content('home', ['featured' => ['package:'.$gold->id]]);   // «عناصر مميزة»: it opens on that one, where it stands
    $page = landingDom();
    expect(landingTexts($page, '.plan h3'))->toBe($order)->and(landingTexts($page, '.plan.chosen h3'))->toBe(['البكج الذهبي']);
});

test('LANDING AC-4 «لون الديكور» is offered on the photos of the packages while SET-12 keeps it on', function () {
    $package = Website::item('package', ['name' => 'باقة الورد']);
    Website::photo($package);
    landingOn();

    $page = landingDom();
    expect(landingTexts($page, '#packages .palette [data-tone]'))->toBe(['عنابي', 'أخضر', 'وردي', 'ذهبي', 'أبيض', 'أزرق ملكي'])
        ->and(landingAttributes($page, '#packages .palette [data-tone]', 'style'))->toBe(array_map(fn (string $colour) => '--tone:'.$colour, WebsiteLanding::TONES))
        ->and(landingTexts($page, '#defaultTones'))->toBe(['كما في الصور'])
        ->and($page->querySelectorAll('.board .palette')->length)->toBe(1)
        ->and(landingTexts($page, '#bookColor option'))->toBe(['كما في الصور', 'عنابي', 'أخضر', 'وردي', 'ذهبي', 'أبيض', 'أزرق ملكي'])
        ->and(landingData($page)['tones'])->toHaveCount(6)->and(landingData($page)['tones'][1])->toBe(['name' => 'أخضر', 'color' => '#19654a']);
    expect(landingTexts(landingDom('/en'), '#packages .palette [data-tone]'))->toBe(['Burgundy', 'Green', 'Pink', 'Gold', 'White', 'Royal blue']);

    Website::content('landing', ['tones' => false]);
    $page = landingDom();
    expect($page->querySelector('.palette'))->toBeNull()->and($page->querySelector('#defaultTones'))->toBeNull()
        ->and($page->querySelector('#bookColor'))->toBeNull()->and(landingData($page)['tones'])->toBe([]);
});

test('LANDING AC-5 the request is written in the browser for the chosen branch and sent nowhere: no address, no names, no number field', function () {
    $this->mall->update(['name_en' => 'Mall branch', 'whatsapp' => '962790000004']);
    $third = Branch::create(['name' => 'فرع الجامعة', 'sort' => 3]);   // no number of its own
    Website::content('contact', ['wa_branch_id' => $this->mall->id]);   // the public WhatsApp branch of SET-12
    Website::item('package', ['name' => 'باقة الورد']);
    landingOn();

    $page = landingDom();
    $form = $page->querySelector('form#request');
    expect($form->hasAttribute('action'))->toBeFalse()->and($form->hasAttribute('method'))->toBeFalse()
        ->and($page->querySelectorAll('#request [name]')->length)->toBe(0)   // nothing a browser would send
        ->and($page->querySelectorAll('input[type="number"]')->length)->toBe(0)
        ->and($page->querySelector('#guests')->getAttribute('inputmode'))->toBe('numeric')
        ->and($page->querySelector('#date')->getAttribute('min'))->toBe(now()->toDateString())
        ->and(landingTexts($page, '#branch option'))->toBe(['فرع السوق', 'فرع المول', 'فرع الجامعة'])
        ->and(landingAttributes($page, '#branch option[selected]', 'value'))->toBe([(string) $this->mall->id])
        ->and(landingTexts($page, '#request button[type="submit"]'))->toBe(['أرسلي الطلب عبر واتساب'])
        ->and(landingTexts($page, '#requestStatus'))->toBe([__('website.landing.js.status_wa', [], 'ar')])
        ->and($page->querySelector('#message')->hasAttribute('hidden'))->toBeTrue()->and($page->querySelector('#copy')->hasAttribute('hidden'))->toBeTrue();

    // each branch opens its own chat; one with no number, the chat of the public WhatsApp branch (BR-172)
    $data = landingData($page);
    expect($data['lang'])->toBe('ar')->and($data['chat'])->toBe('https://wa.me/962790000004')
        ->and($data['branches'])->toBe([
            ['id' => $this->souq->id, 'name' => 'فرع السوق', 'chat' => 'https://wa.me/962790000002'],
            ['id' => $this->mall->id, 'name' => 'فرع المول', 'chat' => 'https://wa.me/962790000004'],
            ['id' => $third->id, 'name' => 'فرع الجامعة', 'chat' => 'https://wa.me/962790000004'],
        ])
        ->and($data['t']['msg_package'])->toBe('الباقة: :name');
    $english = landingData(landingDom('/en'));
    expect(array_column($english['branches'], 'name'))->toBe(['Souq branch', 'Mall branch', 'فرع الجامعة'])->and($english['t']['msg_package'])->toBe('Package: :name');
    $this->post('/ar')->assertMethodNotAllowed();

    // the branches under it are the cards of WEB-08
    expect(landingAttributes($page, '#contact [data-branch]', 'data-branch'))->toBe([(string) $this->souq->id, (string) $this->mall->id, (string) $third->id])
        ->and($page->querySelector('#contact [data-branch="'.$this->souq->id.'"] [data-call]')->getAttribute('href'))->toBe('tel:+962790000001');

    // no branch has a number: the request is only made ready to copy
    Branch::query()->update(['whatsapp' => null]);
    $page = landingDom();
    expect(landingData($page)['chat'])->toBeNull()->and(array_column(landingData($page)['branches'], 'chat'))->toBe([null, null, null])
        ->and(landingTexts($page, '#request button[type="submit"]'))->toBe(['تجهيز الطلب للنسخ'])
        ->and(landingTexts($page, '#requestStatus'))->toBe([__('website.landing.js.status_copy', [], 'ar')]);
});

test('LANDING AC-9 the game is shown inside the page only while its page is there and its part is on, in the page\'s language; it is not loaded with the page', function () {
    landingOn();
    $page = landingDom();   // the game is not there
    expect($page->querySelector('#studio'))->toBeNull()->and($page->querySelector('#studioFrame'))->toBeNull()
        ->and($page->querySelector('#nav a[href="#studio"]'))->toBeNull()->and($page->querySelector('a.try'))->toBeNull();

    WebsiteLanding::$studioFile = __FILE__;
    foreach (['ar', 'en'] as $lang) {
        $page = landingDom('/'.$lang);
        $game = asset('game/index.html').'?v='.filemtime(__FILE__).'&lang='.$lang;   // public/game; the address changes with the file, so a new game shows at once
        expect($page->querySelector('#studio .studio-stage #studioFrame')->getAttribute('data-src'))->toBe($game)   // the game is in the page itself
            ->and($page->querySelector('#studioFrame')->hasAttribute('src'))->toBeFalse()   // the script loads it when the visitor presses the button
            ->and($page->querySelector('dialog #studioFrame'))->toBeNull()   // not in a window over the page
            ->and($page->querySelector('#studio .studio-stage #studioStart')->hasAttribute('hidden'))->toBeTrue()   // the script shows the button that offers the game
            ->and($page->querySelector('#studio noscript a')->getAttribute('href'))->toBe($game)   // without the script, a link to it
            ->and($page->querySelector('#nav a[href="#studio"]'))->not->toBeNull()
            ->and($page->querySelector('#home a.try')->getAttribute('href'))->toBe('#studio');
    }
    expect(landingTexts(landingDom(), '#studio h2'))->toBe(['جرّبي نقشتكِ بنفسك']);

    Website::content('landing', ['show' => ['studio' => false]]);
    $page = landingDom();
    expect($page->querySelector('#studio'))->toBeNull()->and($page->querySelector('#studioFrame'))->toBeNull()->and($page->querySelector('a.try'))->toBeNull();
});

test('LANDING AC-10 it opens for everyone, sets no cookie, starts no session, and asks the database no more for more packages', function () {
    config(['session.driver' => 'database']);
    $fill = function () {
        $package = Website::item('package');
        Website::photo($package);
        $package->saveItems([['service', Website::item('service')->id, 1], ['inventory_item', InventoryItem::factory()->create()->id, 2]]);
    };
    $fill();
    landingOn();

    foreach (['/ar', '/en'] as $address) {
        expect($this->get($address)->assertOk()->assertSeeHtml('data-front="landing"')->headers->getCookies())->toBe([]);
    }
    expect(DB::table('sessions')->count())->toBe(0);

    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/ar')->assertOk();

        return count(DB::getQueryLog());
    };
    $few = $queries();
    foreach (range(1, 4) as $i) {
        $fill();
    }
    expect($queries())->toBe($few);
});

test('LANDING AC-12 the page opens light: the film is not loaded with it (its first picture is, at once), and a delivered photo offers its lighter copies', function () {
    landingOn();
    $page = landingDom();

    // the film: nothing of it is asked for until the script starts it, and its first picture is asked for before anything else
    $film = $page->querySelector('#home .dania-film video');
    $poster = asset(WebsiteLanding::FILM_POSTER).'?v='.filemtime(public_path(WebsiteLanding::FILM_POSTER));
    expect($film->getAttribute('preload'))->toBe('none')
        ->and($film->hasAttribute('autoplay'))->toBeFalse()
        ->and($film->hasAttribute('data-autoplay'))->toBeTrue()   // the script starts it: after the page, and only on the screen
        ->and($film->hasAttribute('muted'))->toBeTrue()
        ->and($film->hasAttribute('playsinline'))->toBeTrue()
        ->and($film->hasAttribute('controls'))->toBeTrue()   // without the script, or with less motion, the visitor starts it
        ->and($film->getAttribute('poster'))->toBe($poster)
        ->and(landingAttributes($page, 'head link[rel="preload"][as="image"]', 'href'))->toBe([$poster])
        ->and(landingAttributes($page, 'head link[rel="preload"][as="image"]', 'fetchpriority'))->toBe(['high']);

    // the delivered photos: the browser chooses a lighter copy, and the enlarged view keeps the photo itself
    $copy = fn (int $width, string $name) => asset("landing/$width/$name.webp").' '.$width.'w';
    expect(landingAttributes($page, '#story [data-shot] img', 'srcset'))->toBe(array_map(fn (int $n) => $copy(480, "story-$n").', '.asset("landing/story-$n.jpg").' 720w', [1, 2, 3, 4]))
        ->and(landingAttributes($page, '#works [data-idea] img', 'srcset'))->toBe(array_map(fn (int $n) => $copy(480, "idea-$n").', '.$copy(960, "idea-$n"), range(1, 8)))
        ->and(landingAttributes($page, '#works [data-idea] img', 'loading'))->toBe(array_fill(0, 8, 'lazy'))
        ->and(landingAttributes($page, '#works [data-idea]', 'data-full'))->toBe(array_map(fn (int $n) => asset("landing/idea-$n.webp"), range(1, 8)));

    // each copy is there, as wide as its folder says, and lighter than its photo
    $photos = glob(public_path(WebsiteContent::STARTER.'/{story,idea}-*.{jpg,webp}'), GLOB_BRACE);
    expect($photos)->toHaveCount(12);
    foreach ($photos as $photo) {
        foreach (WebsiteContent::STARTER_WIDTHS as $width) {
            $file = dirname($photo).'/'.$width.'/'.pathinfo($photo, PATHINFO_FILENAME).'.webp';
            if (getimagesize($photo)[0] <= $width) {
                expect(is_file($file))->toBeFalse();   // never a copy wider than the photo

                continue;
            }
            expect(is_file($file))->toBeTrue(basename($photo).' has no copy of '.$width)
                ->and(getimagesize($file)[0])->toBe($width)
                ->and(getimagesize($file)['mime'])->toBe('image/webp')
                ->and(filesize($file))->toBeLessThan(filesize($photo));
        }
    }

    // a photo she stored is the website's own: its copies come from the website, as on every page
    $row = WebsiteContent::row('story');
    $stored = Website::photo($row, 'story');
    $row->update(['content' => ['items' => [WebsiteContent::item(['cap' => ['ar' => 'مشهد', 'en' => 'A scene'], 'w' => 1600, 'h' => 900])]]]);
    expect(landingAttributes(landingDom(), '#story [data-shot] img', 'srcset'))->toBe([WebsitePhotos::srcset($stored->url())]);
});

test('LANDING the film of the front has a switch of its own: off, its frame, the line under it and its first picture go, and the title stands alone', function () {
    landingOn();
    $page = landingDom();   // on, as it starts
    expect($page->querySelector('#home .dania-film video'))->not->toBeNull()
        ->and(landingTexts($page, '#home .dania-film figcaption'))->toBe(['دانيا بيبرس | لحظات من عالم المناسبات'])
        ->and($page->querySelector('#home')->getAttribute('class'))->toBe('landing')
        ->and(landingAttributes($page, 'head link[rel="preload"][as="image"]', 'href'))->toHaveCount(1);
    $parts = landingAttributes($page, 'main > [data-section]', 'data-section');

    landingOn(['film' => false]);   // «إظهار الفيديو» off (asked by Zeina on 02-01-2027)
    foreach (['/ar', '/en'] as $address) {
        $page = landingDom($address);
        expect($page->querySelector('#home .dania-film'))->toBeNull()->and($page->querySelector('#home video'))->toBeNull()
            ->and($page->querySelector('#home figcaption'))->toBeNull()   // the line under the film belongs to it
            ->and(landingAttributes($page, 'head link[rel="preload"][as="image"]', 'href'))->toBe([])   // nothing of the film is asked for
            ->and($page->querySelector('#home')->getAttribute('class'))->toBe('landing solo')   // the front of the design that has no frame: no gap is left
            ->and($page->querySelector('#home h1'))->not->toBeNull()
            ->and(landingAttributes($page, '#home .actions a', 'href'))->toBe(['#works', '#booking'])   // the title and its buttons stay
            ->and(landingAttributes($page, 'main > [data-section]', 'data-section'))->toBe($parts);   // and every part of the page
    }
});

test('LANDING AC-11 search engines and shared links read what they read on the classic front, and the language link opens the other language', function () {
    Website::content('seo', ['WEB-01' => ['title' => ['ar' => 'دانيا بيبرس للحفلات في إربد', 'en' => 'Dania Baibars parties'], 'desc' => ['ar' => 'تنظيم ليالي الحناء والأعراس', 'en' => '']]]);
    $head = fn (string $address) => Str::betweenFirst($this->get($address)->assertOk()->getContent(), '<head>', '<link rel="stylesheet"');
    $classic = [$head('/ar'), $head('/en')];

    landingOn();
    expect([$head('/ar'), $head('/en')])->toBe(array_map(fn (string $lines) => $lines.'<meta name="theme-color" content="#771d36">'."\n    ", $classic));
    $this->get('/ar')->assertSeeHtml('<title>دانيا بيبرس للحفلات في إربد</title>')->assertSeeHtml('<meta name="description" content="تنظيم ليالي الحناء والأعراس">')
        ->assertSeeHtml('<link rel="canonical" href="'.url('/ar').'">')->assertSeeHtml('<link rel="alternate" hreflang="en" href="'.url('/en').'">')
        ->assertDontSeeHtml('noindex')->assertDontSee('معاينة غير منشورة');
    expect(substr_count($this->get('/sitemap.xml')->getContent(), '<loc>'.url('/ar').'</loc>'))->toBe(1);

    $page = landingDom('/ar');
    expect($page->querySelector('#nav [data-language]')->getAttribute('href'))->toBe(url('/en'))->and(landingTexts($page, '#nav [data-language]'))->toBe(['English']);
    $page = landingDom('/en');
    expect($page->querySelector('#nav [data-language]')->getAttribute('href'))->toBe(url('/ar'))->and(landingTexts($page, '#nav [data-language]'))->toBe(['عربي']);
});

test('LANDING AC-11 the foot links every other page of the website, also those whose name in the menu is a part of this page', function () {
    landingOn();
    $others = ['web02', 'web03', 'web04', 'web05', 'web07', 'web08'];

    $page = landingDom('/ar');
    expect(landingAttributes($page, 'footer [data-go]', 'href'))->toBe(array_map(fn (string $route) => route($route, ['lang' => 'ar']), $others))
        ->and(landingTexts($page, 'footer [data-go]'))->toBe(['الخدمات', 'الباقات', 'الكوشات والديكور', 'المنتجات', 'المعرض', 'الفروع وتواصل معنا']);
    expect(landingAttributes(landingDom('/en'), 'footer [data-go]', 'href'))->toBe(array_map(fn (string $route) => route($route, ['lang' => 'en']), $others));
    // each of them opens, and its own menu comes back to this front
    $this->get(route('web07', ['lang' => 'ar']))->assertOk()->assertSeeHtml('href="'.route('web01', ['lang' => 'ar']).'"');
});

test('LANDING the fixed texts of the page have the same keys in both languages', function () {
    $keys = fn (string $lang) => array_keys(Arr::dot(trans('website.landing', [], $lang)));

    expect($keys('en'))->toBe($keys('ar'))->and(trans('website.landing.tones', [], 'ar'))->toHaveCount(count(WebsiteLanding::TONES));
});
