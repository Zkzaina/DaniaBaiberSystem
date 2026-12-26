<?php

/*
 * US-073 · WEB-07 المعرض: the photos of SET-12 under «الكل» and a tab for every category that has one, with the caption in the
 * page's language, «عرض المزيد» every 24, and W-880 with no photos at all. The enlarged view (AC-3), the width of 360 px and
 * the keyboard are in tests/Browser/US-073; a swipe with a real finger is manual QA.
 */

use App\Enums\Role;
use App\Livewire\Settings\WebsiteContentPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    Website::branches();
});

/** WEB-07 without the header and the foot. */
function galleryAt(string $address = '/ar/gallery'): string
{
    return Str::betweenFirst(test()->get($address)->assertOk()->assertSeeHtml('data-screen="WEB-07"')->getContent(), '<main', '</main>');
}

/** The names of the photos in the grid, in their order. @return list<string> */
function galleryNames(string $html): array
{
    preg_match_all('~<button type="button" class="arch"[^>]* aria-label="([^"]*)"~', $html, $m);

    return array_map(html_entity_decode(...), $m[1]);
}

/** The captions of the enlarged view, in their order. @return list<string> */
function galleryCaptions(string $html): array
{
    preg_match_all('~<figcaption><bdi>(.*?)</bdi></figcaption>~s', $html, $m);

    return array_map(html_entity_decode(...), $m[1]);
}

/** The tabs in their order: what each one says, with «*» after the chosen one => its address. @return array<string, string> */
function galleryTabs(string $html): array
{
    preg_match_all('~<a href="([^"]*)" class="chip2( on)?" data-cat="\w+"( +aria-current="page")? *>([^<]*)</a>~', $html, $m, PREG_SET_ORDER);

    return collect($m)->mapWithKeys(function (array $tab) {
        expect($tab[2] !== '')->toBe($tab[3] !== '');   // chosen for the eye and for a screen reader alike

        return [$tab[4].($tab[2] ? '*' : '') => html_entity_decode($tab[1])];
    })->all();
}

/** Where «عرض المزيد» goes, or null when it is not there. */
function galleryMore(string $html): ?string
{
    return preg_match('~<a href="([^"]*)" class="wbtn o" data-more~', $html, $m) ? html_entity_decode($m[1]) : null;
}

/* ---------- acceptance criteria ---------- */

test('US-073 AC-1 of 10 photos, 3 of them «كوشات», the tab «كوشات» shows only those 3', function () {
    foreach (['weddings', 'kosha', 'henna', 'other', 'kosha', 'weddings', 'henna', 'kosha', 'weddings', 'other'] as $i => $category) {
        Website::galleryPhoto('صورة '.$category.' '.$i, category: $category);
    }
    $koshas = ['صورة kosha 1', 'صورة kosha 4', 'صورة kosha 7'];

    $all = galleryAt();
    expect(galleryNames($all))->toHaveCount(10)->and(galleryCaptions($all))->toBe(galleryNames($all))
        ->and(array_keys(galleryTabs($all)))->toBe(['الكل*', 'أعراس', 'حنة', 'كوشات', 'أخرى']);

    $kosha = galleryAt(galleryTabs($all)['كوشات']);   // the tab itself, as a visitor who chooses it
    expect(galleryNames($kosha))->toBe($koshas)
        ->and(galleryCaptions($kosha))->toBe($koshas)   // the arrows of the enlarged view stay among them
        ->and($kosha)->not->toContain('صورة weddings', 'صورة henna', 'صورة other')
        ->and(array_keys(galleryTabs($kosha)))->toBe(['الكل', 'أعراس', 'حنة', 'كوشات*', 'أخرى']);

    expect(galleryNames(galleryAt(galleryTabs($kosha)['الكل'])))->toHaveCount(10);   // and back
});

test('US-073 AC-2 a category with no photos has no tab; the others keep the order الكل، أعراس، حنة، كوشات، أخرى', function () {
    Website::galleryPhoto(category: 'other');
    expect(array_keys(galleryTabs(galleryAt())))->toBe(['الكل*', 'أخرى']);
    Website::galleryPhoto(category: 'kosha');
    Website::galleryPhoto(category: 'weddings');
    expect(array_keys(galleryTabs(galleryAt())))->toBe(['الكل*', 'أعراس', 'كوشات', 'أخرى']);
    Website::galleryPhoto(category: 'henna');
    expect(array_keys(galleryTabs(galleryAt())))->toBe(['الكل*', 'أعراس', 'حنة', 'كوشات', 'أخرى'])
        ->and(array_keys(galleryTabs(galleryAt('/en/gallery'))))->toBe(['All*', 'Weddings', 'Henna', 'Kosha', 'Other']);

    // SET-12 deletes the only photo of «حنة»: its tab goes, and an old link to it opens «الكل»
    Livewire::actingAs(User::factory()->role(Role::AD)->create())->test(WebsiteContentPage::class)
        ->call('show', 'gallery')->call('removePhoto', 'gallery', 3)->call('save')->assertHasNoErrors();
    $old = galleryAt('/ar/gallery?cat=henna');
    expect(array_keys(galleryTabs($old)))->toBe(['الكل*', 'أعراس', 'كوشات', 'أخرى'])->and(galleryNames($old))->toHaveCount(3);
});

/* ---------- the photos and their captions ---------- */

test('US-073 the photos keep the order of SET-12, and the captions follow the language, in Arabic when there is no English (A-94)', function () {
    Website::galleryPhoto('كوشة <ذهبية> & "ورد"', 'Golden & "roses" kosha', 'kosha');
    $tray = Website::galleryPhoto('صينية البخور', '', 'henna');
    Website::galleryPhoto('', '', 'other');   // the caption is optional: such a photo is called by its number

    expect(galleryNames(galleryAt()))->toBe(['كوشة <ذهبية> & "ورد"', 'صينية البخور', 'صورة 3'])
        ->and(galleryCaptions(galleryAt()))->toBe(['كوشة <ذهبية> & "ورد"', 'صينية البخور', ''])
        ->and(galleryNames(galleryAt('/en/gallery')))->toBe(['Golden & "roses" kosha', 'صينية البخور', 'Photo 3'])
        ->and(galleryCaptions(galleryAt('/en/gallery')))->toBe(['Golden & "roses" kosha', 'صينية البخور', '']);
    // what the manager types is text, never a part of the page
    expect(galleryAt())->toContain('aria-label="كوشة &lt;ذهبية&gt; &amp; &quot;ورد&quot;"', '<bdi>كوشة &lt;ذهبية&gt; &amp; &quot;ورد&quot;</bdi>')->not->toContain('<ذهبية>');
    // a photo with no caption still says something when it is open
    expect(Str::after(galleryAt(), 'data-enlarged'))->toContain('alt="صورة 3"')->not->toContain('alt="صورة 1"');

    // the manager drags «صينية البخور» to the top
    Livewire::actingAs(User::factory()->role(Role::AD)->create())->test(WebsiteContentPage::class)
        ->call('show', 'gallery')->call('reorderGallery', [1, 0, 2])->call('save')->assertHasNoErrors();
    expect(galleryNames(galleryAt())[0])->toBe('صينية البخور')
        ->and(galleryAt())->toContain('src="'.route('website.photo', [$tray->id, 480]).'"', 'src="'.route('website.photo', [$tray->id, 960]).'"');
});

/* ---------- «عرض المزيد» (#4) ---------- */

test('US-073 #4 «عرض المزيد» is there only with more than 24 photos, adds 24, and goes on from the first new one in the same tab', function () {
    foreach (['weddings' => 26, 'henna' => 24] as $category => $count) {
        foreach (range(1, $count) as $i) {
            Website::galleryPhoto("$category $i", category: $category);
        }
    }

    $first = galleryAt();
    expect(galleryNames($first))->toHaveCount(24)->and(galleryMore($first))->toBe(url('/ar/gallery?show=48').'#item-25')
        ->and($first)->toContain('عرض المزيد')->not->toContain('id="item-')
        ->and(galleryCaptions($first))->toHaveCount(50);   // the arrows of the enlarged view go on past the 24, as the prototype

    $second = galleryAt('/ar/gallery?show=48');
    expect(galleryNames($second))->toHaveCount(48)->and(galleryMore($second))->toBe(url('/ar/gallery?show=72').'#item-49')
        ->and($second)->toMatch('~aria-label="weddings 25"\s+id="item-25"~');
    $last = galleryAt('/ar/gallery?show=72');
    expect(galleryNames($last))->toHaveCount(50)->and(galleryMore($last))->toBeNull()->and($last)->toMatch('~aria-label="henna 23"\s+id="item-49"~');

    // the 24 of «حنة» are all there; those of «أعراس» go on in their own tab
    expect(galleryMore(galleryAt('/ar/gallery?cat=henna')))->toBeNull()->and(galleryNames(galleryAt('/ar/gallery?cat=henna')))->toHaveCount(24);
    $weddings = galleryAt('/ar/gallery?cat=weddings');
    expect(galleryMore($weddings))->toBe(url('/ar/gallery?cat=weddings&show=48').'#item-25');
    expect(galleryNames(galleryAt(Str::before(galleryMore($weddings), '#'))))->toBe(array_map(fn ($i) => "weddings $i", range(1, 26)));

    // the language button keeps the tab and the photos already added; a new tab starts from its beginning
    $this->get('/ar/gallery?cat=weddings&show=48')->assertSee('<a href="'.e(url('/en/gallery?cat=weddings&show=48')).'" class="wlang"', false);
    expect(galleryTabs(galleryAt('/ar/gallery?cat=weddings&show=48')))->toBe([
        'الكل' => url('/ar/gallery'), 'أعراس*' => url('/ar/gallery?cat=weddings'), 'حنة' => url('/ar/gallery?cat=henna'),
    ])->and(galleryMore(galleryAt('/en/gallery')))->toBe(url('/en/gallery?show=48').'#item-25')->and(galleryAt('/en/gallery'))->toContain('Show more');
});

test('US-073 anything else in the address opens «الكل»', function (string $query) {
    foreach (range(1, 3) as $i) {
        Website::galleryPhoto(category: 'kosha');
    }

    $page = $this->get('/ar/gallery?'.$query)->assertOk()->assertSeeHtml('<a href="'.url('/en/gallery').'" class="wlang"');   // and is not carried on
    expect(array_keys(galleryTabs($page->getContent())))->toBe(['الكل*', 'كوشات'])->and(galleryNames($page->getContent()))->toHaveCount(3);
})->with(['cat=', 'cat=xyz', 'cat=all', 'cat=KOSHA', 'cat[]=kosha', 'cat[kosha]=1', 'show=abc', 'show[]=48', 'show=-5']);

test('US-073 #4 when the next photos cannot be read: E-900 with «إعادة المحاولة», which asks for the same photos again', function () {
    config(['app.debug' => false]);
    foreach (range(1, 25) as $i) {
        Website::galleryPhoto(category: 'kosha');
    }
    $more = Str::before(galleryMore(galleryAt('/en/gallery?cat=kosha')), '#');
    DB::connection()->beforeExecuting(fn (string $sql) => str_contains($sql, 'gallery_images') && throw new RuntimeException('test'));

    $this->get($more)->assertStatus(500)->assertSeeHtml('<html lang="en" dir="ltr">')->assertSee('Something went wrong. Please try again.')
        ->assertSee('<a class="wbtn" href="'.e($more).'" data-retry>Try again</a>', false);
    $this->get('/ar/gallery?show=48')->assertStatus(500)->assertSee(msg('E-900'))->assertSee('إعادة المحاولة');
});

/* ---------- no photos ---------- */

test('US-073 with no photos at all: W-880 with the WhatsApp button, in the page\'s language, and no tabs', function () {
    foreach (['/ar/gallery' => msg('W-880'), '/en/gallery?cat=kosha' => 'Nothing to show right now. Contact us on WhatsApp.'] as $address => $text) {
        $html = galleryAt($address);
        expect($html)->toContain($text)->not->toContain('wtabs', 'ggrid', 'data-enlarged', 'data-more')
            ->and(Str::after($html, 'data-empty'))->toMatch('~<a class="wbtn" href="https://wa\.me/962790000002\?text=~');
    }
});

/* ---------- «معاينة الموقع» (SET-12) ---------- */

test('US-073 «معاينة الموقع» of the gallery tab opens this page with the photos and captions not saved yet', function () {
    $manager = User::factory()->role(Role::AD)->create();
    Website::galleryPhoto('كوشة منشورة', category: 'kosha');
    $form = Livewire::actingAs($manager)->test(WebsiteContentPage::class)->call('show', 'gallery')
        ->set('photoUpload', UploadedFile::fake()->image('new.jpg', 40, 30))->call('addPhoto', 'gallery', 60)
        ->set('form.items.1.cat', 'henna')->set('form.items.1.cap.ar', 'لم تُحفظ بعد');

    $preview = $this->actingAs($manager)->get($form->instance()->preview())->assertOk()->assertSeeHtml('data-screen="WEB-07"')
        ->assertSee('معاينة غير منشورة')->assertSeeHtml('content="noindex"')->getContent();
    expect(galleryNames($preview))->toBe(['كوشة منشورة', 'لم تُحفظ بعد']);

    // its tabs and its language button stay in the preview
    $henna = $this->get(galleryTabs($preview)['حنة'])->assertOk()->assertSee('معاينة غير منشورة');
    expect(galleryNames($henna->getContent()))->toBe(['لم تُحفظ بعد'])->and(array_keys(galleryTabs($henna->getContent())))->toBe(['الكل', 'حنة*', 'كوشات']);
    preg_match('~<a href="([^"]+)" class="wlang"~', $henna->getContent(), $m);
    expect(array_keys(galleryTabs($this->get(html_entity_decode($m[1]))->assertOk()->assertSee('Unpublished preview')->getContent())))->toBe(['All', 'Henna*', 'Kosha']);

    // the website itself has them after «حفظ ونشر»
    expect(galleryNames(galleryAt()))->toBe(['كوشة منشورة']);
    $form->call('save')->assertHasNoErrors();
    expect(galleryNames(galleryAt()))->toBe(['كوشة منشورة', 'لم تُحفظ بعد']);
});

/* ---------- the page in the website ---------- */

test('US-073 the menu and «المعرض الكامل» open the real page in both languages, and search engines may keep it', function () {
    Website::galleryPhoto('كوشة ذهبية', category: 'kosha');
    Website::content('seo', ['WEB-07' => ['title' => ['ar' => 'صور من حفلات دانيا', 'en' => 'Photos of our events'], 'desc' => ['ar' => 'أعراس وحنة وكوشات', 'en' => '']]]);
    $home = $this->get('/ar')->assertOk()->getContent();
    $menu = fn (string $html) => Str::betweenFirst($html, '<nav class="wnav"', '</nav>');

    expect($menu($home))->toContain('href="'.url('/ar/gallery').'" data-go="WEB-07"')
        ->and(Website::section($home, 'gallery'))->toContain('<a href="'.url('/ar/gallery').'" class="wbtn o">المعرض الكامل</a>');
    $page = $this->get('/ar/gallery')->assertOk()->assertSeeHtml('<h1 class="heading">المعرض</h1>')->assertDontSee('قيد البناء')
        ->assertSeeHtml('<title>صور من حفلات دانيا</title>')->assertSeeHtml('<meta name="description" content="أعراس وحنة وكوشات">')->assertDontSeeHtml('noindex');
    expect($menu($page->getContent()))->toMatch('~data-go="WEB-07" class="on"\s+aria-current="page"~');
    $this->get('/en/gallery')->assertSeeHtml('<h1 class="heading">Gallery</h1>')->assertSeeHtml('<title>Photos of our events</title>')->assertDontSee('Under construction');

    // a tab is a part of the page, not a page of its own
    $this->get('/ar/gallery?cat=kosha')->assertSeeHtml('<link rel="canonical" href="'.url('/ar/gallery').'">')->assertSeeHtml('hreflang="en" href="'.url('/en/gallery').'"');
    expect(substr_count($this->get('/sitemap.xml')->getContent(), '<loc>'.url('/ar/gallery')))->toBe(1);
});

test('US-073 it opens for everyone, sets no cookie, starts no session, and asks the database no more for more photos', function () {
    config(['session.driver' => 'database']);
    Website::galleryPhoto(category: 'kosha');
    expect($this->get('/ar/gallery?cat=kosha')->assertOk()->headers->getCookies())->toBe([])->and(DB::table('sessions')->count())->toBe(0);

    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        galleryAt('/ar/gallery?show=48');

        return count(DB::getQueryLog());
    };
    $few = $queries();
    foreach (range(1, 30) as $i) {
        Website::galleryPhoto("صورة $i", category: ['weddings', 'henna', 'kosha', 'other'][$i % 4]);
    }
    expect($queries())->toBe($few);

    foreach (Role::cases() as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get('/ar/gallery')->assertOk()->assertSee('صورة 1');
    }
});
