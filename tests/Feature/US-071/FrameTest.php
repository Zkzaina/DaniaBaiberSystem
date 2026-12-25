<?php

/*
 * US-071 · the frame every page of the website shares (FSD 6.16): the two languages (A-94), the menu, the foot, WhatsApp
 * (BR-172), the server error in the page's language (E-900), and what search engines and shared links read (NFR-17).
 * The Lighthouse score and the 2.5 seconds of NFR-03 are manual QA.
 */

use App\Models\Setting;
use App\Support\Settings;
use App\Support\WebsitePage;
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
});

afterEach(fn () => Settings::forget());   // the business name changed here is kept in memory

/** The ready message inside the page's WhatsApp links to a number. @return list<string> */
function waMessages(string $html, string $number): array
{
    preg_match_all('~https://wa\.me/'.$number.'\?text=([^"]+)"~', $html, $m);

    return array_values(array_unique(array_map(rawurldecode(...), $m[1])));
}

test('US-071 AC-5 the language button opens the same page in English; a text with no English shows in Arabic', function () {
    $item = Website::item('service', ['name' => 'زفة شعبية', 'name_en' => 'Folk zaffa']);
    Website::item('service', ['name' => 'فرقة دبكة', 'name_en' => null]);
    Website::content('home', ['title' => ['ar' => 'كل مناسبة حكاية', 'en' => 'Every occasion is a story'], 'sub' => ['ar' => 'جملة بالعربي فقط', 'en' => '']]);

    foreach ([...array_map(fn ($r) => route($r, ['lang' => 'ar']), WebsitePage::MENU), route('web06', ['lang' => 'ar', 'section' => 'services', 'item' => $item->id])] as $arabic) {
        $english = str_replace('/ar', '/en', $arabic);
        $this->get($arabic)->assertOk()->assertSeeHtml('<html lang="ar" dir="rtl">')->assertSeeHtml('<a href="'.$english.'" class="wlang"');
        $this->get($english)->assertOk()->assertSeeHtml('<html lang="en" dir="ltr">')->assertSeeHtml('<a href="'.$arabic.'" class="wlang"')->assertSee('عربي');
    }

    $this->get('/en')->assertSee('Every occasion is a story')->assertDontSee('كل مناسبة حكاية')
        ->assertSee('جملة بالعربي فقط');   // A-94
    $this->get('/en/services')->assertSee('Folk zaffa')->assertDontSee('زفة شعبية')->assertSee('فرقة دبكة');
    $this->get('/fr')->assertNotFound();
});

test('US-071 the header: the logo opens WEB-01, the menu is in its order and marks the open page', function () {
    Setting::updateOrCreate(['key' => 'business_name'], ['value' => 'دانيا بيبرس للحفلات']);
    Settings::forget();
    $item = Website::item('product');

    $menu = fn (string $address) => Str::betweenFirst($this->get($address)->assertOk()->getContent(), '<nav class="wnav"', '</nav>');
    preg_match_all('~data-go="(WEB-\d\d)"[^>]*>([^<]+)<~', $menu('/ar'), $m);
    expect($m[2])->toBe(['الرئيسية', 'الخدمات', 'الباقات', 'الكوشات والديكور', 'المنتجات', 'المعرض', 'الفروع وتواصل معنا'])
        ->and($menu('/ar/packages'))->toMatch('~data-go="WEB-03" class="on"\s+aria-current="page"~')
        ->and(substr_count($menu('/ar/packages'), 'aria-current'))->toBe(1)
        ->and($menu('/ar/products/'.$item->id))->toMatch('~data-go="WEB-05" class="on"~');   // an item belongs to its list

    $this->get('/ar/services')->assertSeeHtml('<a href="'.route('web01', ['lang' => 'ar']).'" class="wlogo"')->assertSee('دانيا بيبرس للحفلات')->assertSeeHtml(asset('img/logo.jpg'));
    $this->get('/en/services')->assertSee('Dania Baibars')->assertDontSee('دانيا بيبرس للحفلات');
});

test('US-071 the foot: the active branches with their numbers, the social accounts filled in SET-12, and the year', function () {
    $this->mall->update(['whatsapp' => '962790000009']);
    Website::content('contact', ['facebook' => 'https://facebook.com/dania', 'instagram' => 'https://instagram.com/dania']);

    $foot = Str::after($this->get('/ar/services')->assertOk()->getContent(), '<footer');
    expect($foot)->toContain('فروعنا في إربد', 'فرع السوق', 'href="tel:+962790000001"', '079 000 0001', 'https://wa.me/962790000002?text=')
        ->toContain('فرع المول', '079 000 0009')   // with no phone: its WhatsApp number
        ->toContain('© دانيا بيبرس '.now()->year)
        ->toMatch('~href="https://instagram\.com/dania" target="_blank".*إنستغرام.*href="https://facebook\.com/dania" target="_blank".*فيسبوك~s')
        ->not->toContain('تيك توك');
});

test('US-071 WhatsApp opens the chosen branch with the ready message in the page\'s language', function () {
    $this->mall->update(['whatsapp' => '962790000009']);
    Website::content('contact', ['wa_branch_id' => $this->mall->id]);

    // the front of WEB-01, and the floating button of a list on a phone
    foreach (['/ar' => 'data-order', '/ar/services' => 'data-float'] as $address => $button) {
        expect($this->get($address)->assertOk()->getContent())->toMatch('~'.$button.'[^>]* href="https://wa\.me/962790000009\?text=[^"]+" target="_blank"~');
    }
    expect(waMessages($this->get('/ar/services')->getContent(), '962790000009'))->toBe(['مرحباً، أود الاستفسار عن خدماتكم.'])
        ->and(waMessages($this->get('/en/services')->getContent(), '962790000009'))->toBe(['Hello, I would like to ask about your services.']);
    $this->get('/ar')->assertDontSeeHtml('data-float');

    // the chosen branch lost its number: the first branch that has one; no number at all: no button
    $this->mall->update(['whatsapp' => null]);
    expect($this->get('/ar/services')->getContent())->toMatch('~data-float[^>]* href="https://wa\.me/962790000002~');
    $this->souq->update(['whatsapp' => null]);
    Website::item('service', ['price_display' => 'hide']);
    $this->get('/ar/services')->assertOk()->assertDontSee('wa.me')->assertDontSeeHtml('data-float')->assertSee('اسألنا عن السعر');
    $this->get('/ar')->assertOk()->assertDontSeeHtml('data-order');
});

test('US-071 a server error shows E-900 with «إعادة المحاولة», in the page\'s language', function () {
    config(['app.debug' => false]);
    Route::get('/{lang}/broken', fn () => throw new RuntimeException('test'));

    $this->get('/ar/broken?x=1')->assertStatus(500)->assertSeeHtml('<html lang="ar" dir="rtl">')->assertSee(msg('E-900'))
        ->assertSee('إعادة المحاولة')->assertSeeHtml('href="'.url('/ar/broken?x=1').'"');
    $this->get('/en/broken')->assertStatus(500)->assertSeeHtml('<html lang="en" dir="ltr">')->assertSee('Something went wrong. Please try again.')->assertSee('Try again');
});

test('US-071 a visit needs no sign-in, sets no cookie and starts no session', function () {
    config(['session.driver' => 'database']);

    foreach (['/ar', '/en/packages', '/sitemap.xml'] as $address) {
        expect($this->get($address)->assertOk()->headers->getCookies())->toBe([]);
    }
    expect(DB::table('sessions')->count())->toBe(0);
});

test('US-071 NFR-17 title and description per page from SET-12, in each language, with Open Graph and hreflang', function () {
    Website::content('seo', ['WEB-02' => ['title' => ['ar' => 'خدمات دانيا', 'en' => 'Services by Dania'], 'desc' => ['ar' => 'زفة وتصوير في إربد', 'en' => '']]]);
    Website::content('home', ['sub' => ['ar' => 'الجملة التعريفية', 'en' => 'The home sentence']]);

    $this->get('/ar/services?show=48')->assertSeeHtml('<title>خدمات دانيا</title>')->assertSeeHtml('<meta name="description" content="زفة وتصوير في إربد">')
        ->assertSeeHtml('<p class="lead" dir="auto">زفة وتصوير في إربد</p>')   // and under the title of the list, as the prototype
        ->assertSeeHtml('<meta property="og:title" content="خدمات دانيا">')->assertSeeHtml('<meta property="og:description" content="زفة وتصوير في إربد">')
        ->assertSeeHtml('<meta property="og:url" content="'.url('/ar/services').'">')->assertSeeHtml('<meta property="og:image" content="'.asset('img/logo.jpg').'">')
        ->assertSeeHtml('<link rel="canonical" href="'.url('/ar/services').'">')
        ->assertSeeHtml('<link rel="alternate" hreflang="ar" href="'.url('/ar/services').'">')->assertSeeHtml('<link rel="alternate" hreflang="en" href="'.url('/en/services').'">')
        ->assertSeeHtml('<link rel="alternate" hreflang="x-default" href="'.url('/ar/services').'">')->assertDontSeeHtml('noindex');
    $this->get('/en/services')->assertSeeHtml('<title>Services by Dania</title>')->assertSeeHtml('content="زفة وتصوير في إربد"');   // A-94

    // no description written for the page: the sentence of WEB-01 for search engines, and no line under the title
    $this->get('/en/products')->assertSeeHtml('<title>Dania Baibars | Products</title>')->assertSeeHtml('<meta name="description" content="The home sentence">')->assertDontSeeHtml('class="lead"');

    // an item's page takes its name, its description and its photo
    $package = Website::item('package', ['name' => 'البكج الذهبي', 'description_ar' => 'كوشة وفرقة']);
    $photo = Website::photo($package);
    $this->get('/ar/packages/'.$package->id)->assertSeeHtml('<title>البكج الذهبي | دانيا بيبرس</title>')->assertSeeHtml('<meta name="description" content="كوشة وفرقة">')
        ->assertSeeHtml('<meta property="og:image" content="'.route('website.photo', $photo).'">');
});

test('US-071 NFR-17 sitemap.xml has every page and every visible item in both languages', function () {
    $service = Website::item('service');
    $hidden = Website::item('service', ['show_on_website' => false]);
    $kosha = Website::item('kosha');

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $map = simplexml_load_string($response->getContent());
    $addresses = array_map(fn ($u) => (string) $u->loc, iterator_to_array($map->url, false));

    expect($addresses)->toHaveCount(2 * 7 + 2 * 2)
        ->toContain(url('/ar'), url('/en'), url('/ar/services'), url('/en/packages'), url('/ar/kosha'), url('/en/products'), url('/ar/gallery'), url('/en/branches'))
        ->toContain(url('/ar/services/'.$service->id), url('/en/kosha/'.$kosha->id))
        ->not->toContain(url('/ar/services/'.$hidden->id));
    $links = $map->url[0]->children('http://www.w3.org/1999/xhtml')->link;
    expect((string) $links[1]->attributes()->hreflang)->toBe('en')->and((string) $links[1]->attributes()->href)->toBe(url('/en'));
});
