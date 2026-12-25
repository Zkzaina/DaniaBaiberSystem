<?php

/*
 * US-018 · SET-12 محتوى الموقع, first PR (texts, featured items, contact, search engines). Review changes: the public
 * pages WEB-01 to WEB-08 come later (US-071, US-073, US-074), so AC-1 to AC-3 test the content service they will use;
 * the catalogue is not built yet, so featured items are tested with a stand-in catalogue source (services, US-023,
 * will be the first real one). «معاينة الموقع» opening a new tab is manual QA; its address and content are tested.
 * The photos (hero up to 5, about photo, gallery up to 60) are tested in PhotosTest.php.
 */

use App\Enums\Role;
use App\Livewire\Settings\WebsiteContentPage;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Media;
use App\Models\User;
use App\Models\WebsiteContent as Row;
use App\Support\Navigation;
use App\Support\WebsiteContent;
use App\Support\WebsiteDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\FakeCatalogueItem;

uses(RefreshDatabase::class);

beforeEach(function () {
    FakeCatalogueItem::install();
    $this->manager = User::factory()->role(Role::AD)->create();
    heroPhoto();   // «صور الواجهة» needs one photo before the home tab saves (part 2)
});

afterEach(fn () => FakeCatalogueItem::uninstall());

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

/** A saved hero photo on the «website» disk (faked). */
function heroPhoto(): Media
{
    Storage::fake('website');
    Storage::disk('website')->put('hero/1.jpg', 'x');

    return Media::create(['owner_type' => (new Row)->getMorphClass(), 'owner_id' => WebsiteContent::row('home')->id, 'collection' => 'hero', 'path' => 'hero/1.jpg', 'sort' => 0, 'uploaded_by' => test()->manager->id]);
}

function sitePage(string $tab = 'home', ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->withQueryParams(['tab' => $tab])->test(WebsiteContentPage::class);
}

test('US-018 AC-1 a featured item hidden from the website in the catalogue leaves «العناصر المميزة» with no change in SET-12', function () use ($toast) {
    $a = FakeCatalogueItem::create(['name' => 'زفة شعبية']);
    $b = FakeCatalogueItem::create(['name' => 'تصوير']);

    sitePage()->call('addFeatured', 'service:'.$a->id)->call('addFeatured', 'service:'.$b->id)
        ->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    expect(WebsiteContent::featured()->pluck('name')->all())->toBe(['زفة شعبية', 'تصوير']);
    $version = Row::where('section', 'home')->value('version');

    $a->update(['show_on_website' => false]);   // hidden in its catalogue screen

    expect(WebsiteContent::featured()->pluck('name')->all())->toBe(['تصوير'])
        ->and(Row::where('section', 'home')->value('version'))->toBe($version);
    sitePage()->assertDontSeeHtml('data-feat="service:'.$a->id.'"')->assertSeeHtml('data-feat="service:'.$b->id.'"');
});

test('US-018 AC-2 an empty English text shows the Arabic text on the English site', function () {
    sitePage()->set('form.title.ar', 'عنوان عربي')->set('form.title.en', '')->set('form.sub.en', 'English subtitle')->call('save');

    $home = WebsiteContent::section('home');
    expect(WebsiteContent::text($home['title'], 'en'))->toBe('عنوان عربي')
        ->and(WebsiteContent::text($home['title'], 'ar'))->toBe('عنوان عربي')
        ->and(WebsiteContent::text($home['sub'], 'en'))->toBe('English subtitle')
        ->and(WebsiteContent::text(['ar' => 'نص', 'en' => '   '], 'en'))->toBe('نص');
});

test('US-018 AC-3 «معاينة الموقع» keeps the unsaved content for the preview; «حفظ ونشر» publishes it with S-811', function () use ($toast) {
    $before = WebsiteContent::section('home')['title']['ar'];
    $page = sitePage()->set('form.title.ar', 'عنوان لم يُحفظ بعد');

    $url = $page->instance()->preview();
    preg_match('#/settings/website/preview/([A-Za-z0-9]{32})#', $url, $m);
    expect($m)->not->toBeEmpty()
        ->and(WebsiteContent::preview($m[1])['home']['title']['ar'])->toBe('عنوان لم يُحفظ بعد')
        ->and(WebsiteContent::section('home')['title']['ar'])->toBe($before);   // nothing published yet
    $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('عنوان لم يُحفظ بعد')->assertSee('معاينة غير منشورة');   // WEB-01 itself (US-071)
    $this->actingAs($this->manager)->get('/settings/website/preview/'.str_repeat('a', 32))->assertNotFound();

    $page->assertSeeHtml('data-dirty="1"')->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    expect(WebsiteContent::section('home')['title']['ar'])->toBe('عنوان لم يُحفظ بعد')
        ->and(AuditLog::where('entity_type', Row::class)->where('action', 'update')->count())->toBe(1);
});

test('US-018 AC-4 more than 8 featured items shows E-815 and nothing is published', function () use ($toast) {
    $items = collect(range(1, 9))->map(fn ($i) => FakeCatalogueItem::create(['name' => "عنصر $i"]));
    $page = sitePage();
    foreach ($items->take(8) as $item) {
        $page->call('addFeatured', 'service:'.$item->id);
    }
    $page->assertSeeHtml('data-add-featured disabled')
        ->call('addFeatured', 'service:'.$items[8]->id)->assertHasErrors(['form.featured'])->assertSee(msg('E-815'));
    expect($page->get('form.featured'))->toHaveCount(8);

    // nine sent to «حفظ ونشر» (the browser can send anything)
    sitePage()->set('form.featured', $items->map(fn ($i) => 'service:'.$i->id)->all())->call('save')
        ->assertHasErrors(['form.featured'])->assertSee(msg('E-815'))->assertNotDispatched('dania-toast', $toast('S-811'));
    expect(WebsiteContent::section('home')['featured'])->toBe([]);
});

test('US-018 AC-5 a social link that does not start with https:// shows E-017 under its own field', function () use ($toast) {
    Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    sitePage('contact')->set('form.instagram', 'http://instagram.com/dania')->set('form.facebook', 'facebook.com/dania')
        ->set('form.tiktok', 'www.tiktok.com/@dania')->call('save')
        ->assertHasErrors(['form.instagram', 'form.facebook', 'form.tiktok'])->assertSee(msg('E-017'));
    expect(WebsiteContent::section('contact')['instagram'])->toBe('');

    sitePage('contact')->set('form.instagram', 'https://instagram.com/dania')->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    expect(WebsiteContent::section('contact')['instagram'])->toBe('https://instagram.com/dania');
});

test('US-018 SET-12 is for SA and AD; EM and WH are refused', function () {
    $url = url(Navigation::SCREENS['SET-12'][1]);
    $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('محتوى الموقع')->assertSee('حفظ ونشر');
    $this->actingAs(User::factory()->role(Role::SA)->create())->get($url)->assertOk();
    foreach ([Role::EM, Role::WH] as $role) {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get($url)->assertForbidden();
        Livewire::actingAs($user)->test(WebsiteContentPage::class)->assertForbidden();
        $this->actingAs($user)->get(route('set12preview', ['token' => str_repeat('a', 32)]))->assertForbidden();
    }
});

test('US-018 the fields: required main title (E-001), lengths (E-009), save only with a change, audit line', function () {
    sitePage()->assertSeeHtml('data-save disabled')->assertSet('form.title.ar', WebsiteDefaults::sections()['home']['title']['ar']);

    sitePage()->set('form.title.ar', '')->call('save')->assertHasErrors(['form.title.ar'])->assertSee(msg('E-001'));
    sitePage()->set('form.cta.en', str_repeat('a', 31))->call('save')->assertSee(msg('E-009', ['الحد' => 30]));
    sitePage('about')->set('form.text.ar', str_repeat('ا', 2001))->call('save')->assertSee(msg('E-009', ['الحد' => 2000]));
    sitePage('seo')->set('form.WEB-01.title.ar', str_repeat('ا', 61))->call('save')->assertSee(msg('E-009', ['الحد' => 60]));
    sitePage('seo')->set('form.WEB-07.desc.en', str_repeat('a', 161))->call('save')->assertSee(msg('E-009', ['الحد' => 160]));

    expect(AuditLog::where('entity_type', Row::class)->count())->toBe(0);
    sitePage('seo')->set('form.WEB-02.desc.ar', 'خدمات المناسبات في إربد')->call('save');
    expect(WebsiteContent::section('seo')['WEB-02']['desc']['ar'])->toBe('خدمات المناسبات في إربد')
        ->and(AuditLog::where('entity_type', Row::class)->sole()->changes[0]['field'])->toBe('محركات البحث');
});

test('US-018 the public WhatsApp branch lists active branches only; a tab saved by someone else meanwhile shows E-905', function () use ($toast) {
    $souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $closed = Branch::create(['name' => 'فرع مغلق', 'sort' => 3, 'is_active' => false]);

    sitePage('contact')->assertSee('فرع المول')->assertDontSee('فرع مغلق')
        ->set('form.wa_branch_id', $closed->id)->call('save')->assertHasErrors(['form.wa_branch_id']);
    sitePage('contact')->set('form.wa_branch_id', $mall->id)->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    expect(WebsiteContent::whatsappBranch()->id)->toBe($mall->id);

    $mall->update(['is_active' => false]);
    expect(WebsiteContent::whatsappBranch()->id)->toBe($souq->id);   // an inactive branch is never used

    $page = sitePage('about')->set('form.text.en', 'About us');
    sitePage('about', User::factory()->role(Role::SA)->create())->set('form.text.ar', 'نص آخر')->call('save');
    $page->call('save')->assertDispatched('dania-toast', $toast('E-905'));
    expect(WebsiteContent::section('about')['text']['en'])->not->toBe('About us');
});

test('US-018 switching tabs with changes asks C-001 in the page; «عربي» / «English» switch the fields shown', function () {
    sitePage()->assertSeeHtml("code: 'C-001'")->assertSeeHtml('data-lang="en"')
        ->assertSeeHtml('id="form.title.en"')->call('show', 'seo')->assertSet('tab', 'seo')->assertSeeHtml('data-seo="WEB-08"');
});
