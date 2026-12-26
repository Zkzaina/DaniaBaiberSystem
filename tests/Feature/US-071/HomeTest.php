<?php

/*
 * US-071 · WEB-01 الرئيسية: the parts of the page in their order, each only when it has something to show, with the
 * content of SET-12, the visible items of the catalogue and the active branches. The photos changing by themselves, the
 * phone menu and the width of 360 px are in tests/Browser/US-071.
 */

use App\Enums\Role;
use App\Livewire\Settings\WebsiteContentPage;
use App\Models\User;
use App\Support\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
});

test('US-071 AC-1 six visible services: the services section of the home page shows four cards and «عرض الكل»', function () {
    Website::branches();
    foreach (['أ', 'ب', 'ج', 'د', 'هـ', 'و'] as $letter) {
        Website::item('service', ['name' => 'خدمة '.$letter]);
    }

    $services = Website::section($this->get('/ar')->assertOk()->getContent(), 'service');

    expect(substr_count($services, 'data-item="service:'))->toBe(4)
        ->and($services)->toContain('خدمة أ', 'خدمة ب', 'خدمة ج', 'خدمة د')->not->toContain('خدمة هـ', 'خدمة و')
        ->and($services)->toContain('href="'.route('web02', ['lang' => 'ar']).'"', 'عرض الكل');
});

test('US-071 AC-2 with no visible package the packages section is not shown', function () {
    Website::branches();
    Website::item('service');
    Website::item('package', ['name' => 'باقة مخفية', 'show_on_website' => false]);
    Website::item('package', ['name' => 'باقة معطّلة', 'is_active' => false]);
    Website::item('package', ['name' => 'باقة محذوفة'])->delete();

    $page = $this->get('/ar')->assertOk()->assertDontSeeHtml('data-section="package"')->assertDontSee('باقة')
        ->assertSeeHtml('data-section="service"');
    // the same for every other part with nothing in it
    foreach (['featured', 'kosha', 'product', 'gallery'] as $empty) {
        $page->assertDontSeeHtml('data-section="'.$empty.'"');
    }

    Website::item('package', ['name' => 'البكج الذهبي']);
    $this->get('/ar')->assertSeeHtml('data-section="package"')->assertSee('البكج الذهبي');
});

test('US-071 WEB-01 the parts of the page are in the order of the prototype', function () {
    Website::branches();
    foreach (['product', 'kosha', 'package', 'service'] as $kind) {
        $items[$kind] = Website::item($kind);
    }
    Website::content('home', ['featured' => ['kosha:'.$items['kosha']->id]]);
    Website::galleryPhoto();

    $this->get('/ar')->assertOk()->assertSeeHtmlInOrder(array_map(
        fn ($s) => 'data-section="'.$s.'"', ['featured', 'service', 'package', 'kosha', 'product', 'gallery', 'about', 'branches'],
    ));
});

test('US-071 WEB-01 «عناصر مميزة» follows the order of SET-12; a package there is framed among the packages', function () {
    Website::branches();
    $service = Website::item('service', ['name' => 'زفة شعبية']);
    $gold = Website::item('package', ['name' => 'البكج الذهبي']);
    $silver = Website::item('package', ['name' => 'البكج الفضي']);
    Website::content('home', ['featured' => ['service:'.$service->id, 'package:'.$gold->id]]);

    $html = $this->get('/ar')->assertOk()->getContent();
    $featured = Website::section($html, 'featured');
    expect(strpos($featured, 'زفة شعبية'))->toBeLessThan(strpos($featured, 'البكج الذهبي'))
        ->and($featured)->not->toContain('البكج الفضي', 'class="plan')   // the same arch card as the others
        ->and($featured)->toContain('تشمل 0 عناصر');

    $packages = Website::section($html, 'package');
    expect($packages)->toMatch('~class="plan chosen" data-item="package:'.$gold->id.'"~')
        ->toMatch('~class="plan" data-item="package:'.$silver->id.'"~');
});

test('US-071 (US-018 AC-1) an item hidden from the website leaves «عناصر مميزة» with no change in SET-12', function () {
    Website::branches();
    $a = Website::item('service', ['name' => 'زفة شعبية']);
    $b = Website::item('kosha', ['name' => 'كوشة الورد']);
    Website::content('home', ['featured' => ['service:'.$a->id, 'kosha:'.$b->id]]);
    expect(Website::section($this->get('/ar')->getContent(), 'featured'))->toContain('زفة شعبية', 'كوشة الورد');

    $a->update(['show_on_website' => false]);
    expect(Website::section($this->get('/ar')->getContent(), 'featured'))->toContain('كوشة الورد')->not->toContain('زفة شعبية');

    $b->update(['is_active' => false]);
    $this->get('/ar')->assertDontSeeHtml('data-section="featured"');
});

test('US-071 WEB-01 the front: texts of SET-12, its photos, arrows and dots only with more than one photo', function () {
    Website::branches();
    Website::content('home', ['title' => ['ar' => 'عنوان من الإعدادات'], 'sub' => ['ar' => 'جملة تعريفية'], 'cta' => ['ar' => 'احجزي الآن']]);
    $this->get('/ar')->assertOk()->assertSeeInOrder(['عنوان من الإعدادات', 'جملة تعريفية', 'احجزي الآن'])
        ->assertDontSeeHtml('data-hero=')->assertDontSeeHtml('data-next');

    $first = Website::photo(WebsiteContent::row('home'), 'hero');
    $this->get('/ar')->assertSeeHtml('data-hero="0"')->assertDontSeeHtml('data-next')->assertDontSeeHtml('data-dot=');

    $second = Website::photo(WebsiteContent::row('home'), 'hero');
    $page = $this->get('/ar')->assertSeeHtmlInOrder([route('website.photo', $first), route('website.photo', $second), 'data-previous', 'data-dot="0"', 'data-dot="1"', 'data-next'])
        ->assertDontSeeHtml('data-dot="2"')->assertSeeHtml('aria-label="السابق"')->assertSeeHtml('aria-label="التالي"')->assertSeeHtml('alt="صورة 2"');
    // the first photo shows at once, before any script runs
    expect(preg_match_all('~<img class="on"[^>]* data-hero="(\d)"~', $page->getContent(), $shown))->toBe(1)->and($shown[1])->toBe(['0']);
});

test('US-071 WEB-01 a strip of six gallery photos with «المعرض الكامل» to WEB-07', function () {
    Website::branches();
    foreach (range(1, 7) as $i) {
        Website::galleryPhoto('صورة مناسبة '.$i, $i === 1 ? 'Event photo' : '');
    }

    $strip = Website::section($this->get('/ar')->assertOk()->getContent(), 'gallery');
    expect(substr_count($strip, '<img'))->toBe(6)
        ->and($strip)->toContain('alt="صورة مناسبة 6"', 'href="'.route('web07', ['lang' => 'ar']).'"', 'المعرض الكامل')->not->toContain('صورة مناسبة 7');

    expect(Website::section($this->get('/en')->getContent(), 'gallery'))->toContain('alt="Event photo"', 'alt="صورة مناسبة 2"', 'Full gallery');
});

test('US-071 WEB-01 «من نحن» shows the text and the photo of SET-12, and hides when both are empty', function () {
    Website::branches();
    Website::content('about', ['text' => ['ar' => "سطر أول\nسطر ثانٍ", 'en' => 'About Dania']]);
    $this->get('/ar')->assertSeeHtml('data-section="about"')->assertSee('سطر أول');
    $this->get('/en')->assertSee('About us')->assertSee('About Dania')->assertDontSee('سطر أول');

    Website::content('about', ['text' => ['ar' => '', 'en' => '']]);
    $this->get('/ar')->assertDontSeeHtml('data-section="about"');

    $photo = Website::photo(WebsiteContent::row('about'), 'photo');
    expect(Website::section($this->get('/ar')->getContent(), 'about'))->toContain(route('website.photo', $photo));
});

test('US-071 WEB-01 a branch shows «اتصال», «واتساب» and «الموقع على الخريطة» only when it has the value', function () {
    [$souq, $mall] = Website::branches();

    $branches = Website::section($this->get('/ar')->assertOk()->getContent(), 'branches');
    [$first, $second] = explode('data-branch="'.$mall->id.'"', $branches);
    expect($first)->toContain('فرع السوق', 'شارع الهاشمي', 'يومياً 10 إلى 9', 'href="tel:+962790000001"', 'https://wa.me/962790000002?text=')
        // WhatsApp and the map open in a new window
        ->toMatch('~href="https://wa\.me/[^"]+" target="_blank"~')->toMatch('~href="https://maps\.example\.com/souq" target="_blank"~')
        ->and($second)->toContain('فرع المول')->not->toContain('data-call', 'wa.me', 'data-map');

    $souq->update(['is_active' => false]);
    $this->get('/ar')->assertDontSeeHtml('data-branch="'.$souq->id.'"')->assertDontSeeHtml('data-foot-branch="'.$souq->id.'"');
});

test('US-071 (US-018 AC-3) «معاينة الموقع» shows the unsaved content with its bar; «حفظ ونشر» puts it on the website', function () {
    Website::branches();
    $manager = User::factory()->role(Role::AD)->create();
    $service = Website::item('service', ['name' => 'زفة شعبية']);
    Website::photo(WebsiteContent::row('home'), 'hero');
    $form = Livewire::actingAs($manager)->test(WebsiteContentPage::class)
        ->set('form.title.ar', 'عنوان لم يُحفظ بعد')->set('form.title.en', 'Not saved yet')->call('addFeatured', 'service:'.$service->id);
    $url = $form->instance()->preview();

    $preview = $this->actingAs($manager)->get($url)->assertOk()->assertSee('معاينة غير منشورة')->assertSee('العودة إلى محتوى الموقع')
        ->assertSee('عنوان لم يُحفظ بعد')->assertSeeHtml('data-section="featured"')->assertSeeHtml('content="noindex"');
    // its menu and its language button stay in the preview; an item opens its public page
    $token = basename(parse_url($url, PHP_URL_PATH));
    $preview->assertSee(route('set12preview', ['token' => $token, 'page' => 'WEB-02', 'lang' => 'ar']))
        ->assertSee(route('web06', ['lang' => 'ar', 'section' => 'services', 'item' => $service->id]));
    $this->get(route('set12preview', ['token' => $token, 'page' => 'WEB-01', 'lang' => 'en']))->assertOk()->assertSee('Not saved yet')->assertSee('Unpublished preview');
    $this->get(route('set12preview', ['token' => $token, 'page' => 'WEB-02']))->assertOk()->assertSee('زفة شعبية')->assertSee('معاينة غير منشورة');
    $this->get(route('set12preview', ['token' => $token, 'page' => 'WEB-07']))->assertOk()->assertSee('المعرض')->assertSee('معاينة غير منشورة')->assertDontSee('قيد البناء');   // US-073

    // the website itself has nothing of it until «حفظ ونشر»
    $this->get('/ar')->assertDontSee('عنوان لم يُحفظ بعد')->assertDontSee('معاينة غير منشورة')->assertDontSeeHtml('data-section="featured"');
    $form->call('save')->assertHasNoErrors();
    $this->get('/ar')->assertSee('عنوان لم يُحفظ بعد')->assertSeeHtml('data-section="featured"');
});
