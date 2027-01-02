<?php

/*
 * The landing front of WEB-01 in SET-12 (asked by Zeina on 30-12-2026): «صفحة الهبوط» with its switch (AC-1), its parts and
 * their texts (AC-8), the two lists of photos «مشاهد الحكاية» and «أفكار الديكور», which open with the photos delivered with
 * the page and keep them as her own on the first «حفظ ونشر» (AC-6), and «معاينة الموقع», which draws the landing page from one
 * of its tabs also while it is switched off (AC-7). The page a visitor gets is in LandingPageTest.php. Dragging a row with a
 * finger and the new tab «معاينة الموقع» opens are manual QA.
 */

use App\Enums\Role;
use App\Livewire\Settings\WebsiteContentPage;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\User;
use App\Models\WebsiteContent as Row;
use App\Support\WebsiteContent;
use App\Support\WebsiteDefaults;
use App\Support\WebsiteLanding;
use App\Support\WebsitePhotos;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    $this->manager = User::factory()->role(Role::AD)->create();
    Website::branches();
    WebsiteLanding::$studioFile = __DIR__.'/no-game.html';   // the game is not there
});

afterEach(function () {
    WebsiteLanding::$studioFile = null;
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

/** A tab of SET-12, opened by the manager. */
function landingTab(string $tab = 'landing', ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->withQueryParams(['tab' => $tab])->test(WebsiteContentPage::class);
}

/** One photo uploaded to a list, as the browser does it. */
function landingUpload($page, string $field, string $name = 'p.jpg', int $width = 40, int $height = 30)
{
    return $page->set('photoUpload', UploadedFile::fake()->image($name, $width, $height))->call('addPhoto', $field, 60);
}

/** The photos of «مشاهد الحكاية» on the page, in their order: [address, caption]. @return list<array{0: string, 1: string}> */
function landingScenes(string $html): array
{
    $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    return array_map(fn (Element $shot) => [$shot->querySelector('img')->getAttribute('src'), Str::squish((string) $shot->querySelector('bdi')?->textContent)],
        iterator_to_array($page->querySelectorAll('#story [data-shot]')));
}

test('LANDING AC-1 «صفحة الهبوط» is a tab of SET-12: switched on with «حفظ ونشر» (S-811, an audit line), it takes the place of the classic front', function () use ($toast) {
    expect(array_keys(WebsiteContentPage::TABS))->toBe(['home', 'about', 'gallery', 'landing', 'story', 'ideas', 'contact', 'seo']);
    $page = landingTab()->assertSee('صفحة الهبوط')->assertSee('مشاهد الحكاية')->assertSee('أفكار الديكور')
        ->assertSeeHtml('data-landing-switch')->assertSet('form.enabled', false)->assertSeeHtml('data-save disabled')
        ->assertDontSeeHtml('type="number"')->assertDontSeeHtml('data-photos=');
    // each part that can be hidden has its switch, the packages the switch of «لون الديكور», and the front the switch of its film
    foreach (WebsiteLanding::PARTS as $part) {
        $page->assertSeeHtml('data-landing-part="'.$part.'"')->assertSeeHtml('data-show="'.$part.'"')->assertSet('form.show.'.$part, true);
    }
    $page->assertSeeHtml('data-tones')->assertSeeHtml('data-film')->assertSee('إظهار الفيديو')->assertSet('form.film', true)->assertSeeHtml('id="form.story.heading.ar"')->assertSeeHtml('id="form.tiles.3.en"');
    $this->get('/ar')->assertOk()->assertDontSeeHtml('data-front="landing"');

    $page->set('form.enabled', true)->assertSeeHtml('data-dirty="1"')->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-811'));
    expect(WebsiteContent::section('landing')['enabled'])->toBeTrue()
        ->and(AuditLog::where('entity_type', Row::class)->where('action', 'update')->sole()->changes[0]['field'])->toBe('صفحة الهبوط');
    $this->get('/ar')->assertOk()->assertSeeHtml('data-front="landing"');
    $this->get('/en')->assertOk()->assertSeeHtml('data-front="landing"');

    // and off again: the classic front is back
    landingTab()->assertSet('form.enabled', true)->set('form.enabled', false)->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    $this->get('/ar')->assertOk()->assertDontSeeHtml('data-front="landing"');
});

test('LANDING AC-6 «مشاهد الحكاية» opens with the photos delivered with the page; the first «حفظ ونشر» stores the ones she kept as her own', function () use ($toast) {
    Website::content('landing', ['enabled' => true]);
    $captions = array_column(array_column(WebsiteDefaults::sections()['story']['items'], 'cap'), 'ar');
    $page = landingTab('story')->assertSeeHtml('data-photos="story"')->assertSeeHtml('data-max="8"')->assertSeeHtml('data-taken="4"')
        ->assertSee('صور مشاهد الحكاية')->assertSeeHtml('src="'.asset('landing/story-1.jpg').'"')
        ->assertSeeHtml("code: 'C-003'")->assertDontSeeHtml('data-gallery-row')->assertDontSeeHtml('aria-label="التصنيف"')->assertSeeHtml('data-save disabled');
    expect(array_column($page->get('photos')['story'], 'file'))->toBe(['story-1.jpg', 'story-2.jpg', 'story-3.jpg', 'story-4.jpg'])
        ->and(array_column(array_column($page->get('form.items'), 'cap'), 'ar'))->toBe($captions)
        ->and(substr_count($page->html(), 'data-list-row'))->toBe(4)
        ->and(Media::where('collection', 'story')->count())->toBe(0);   // nothing of hers yet
    // the website shows them from the files of the page
    expect(landingScenes($this->get('/ar')->getContent()))->toBe(array_map(fn (int $i) => [asset('landing/story-'.($i + 1).'.jpg'), $captions[$i]], range(0, 3)));

    // a new photo with its caption, the second one deleted, and the new one dragged to the top
    landingUpload($page, 'story', 'new.jpg', 90, 160);
    expect($page->get('form.items'))->toHaveCount(5)->and($page->get('form.items.4'))->toBe(['cap' => ['ar' => '', 'en' => '']]);
    $page->set('form.items.4.cap.ar', ' صينية الحناء ')->set('form.items.4.cap.en', 'The henna tray')
        ->call('removePhoto', 'story', 1)
        ->call('reorderList', [3, 0, 1, 2])
        ->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-811'));

    // her own photos now, on the public «website» disk and never on the internal one, with the size of each picture
    $media = Media::where('collection', 'story')->orderBy('sort')->get();
    $saved = WebsiteContent::row('story')->content['items'];
    expect($media)->toHaveCount(4)
        ->and($media->every(fn (Media $m) => Storage::disk('website')->exists($m->path)))->toBeTrue()
        ->and(Storage::disk('media')->allFiles())->toBe([])
        ->and($saved)->toEqual([
            ['cap' => ['ar' => 'صينية الحناء', 'en' => 'The henna tray'], 'w' => 90, 'h' => 160],
            ['cap' => WebsiteDefaults::sections()['story']['items'][0]['cap'], 'w' => 720, 'h' => 1280],
            ['cap' => WebsiteDefaults::sections()['story']['items'][2]['cap'], 'w' => 720, 'h' => 1280],
            ['cap' => WebsiteDefaults::sections()['story']['items'][3]['cap'], 'w' => 720, 'h' => 1280],
        ])
        ->and(WebsiteContent::starter(WebsiteContent::row('story')))->toBe([])
        ->and(is_file(public_path('landing/story-2.jpg')))->toBeTrue();   // the files of the page are never touched
    expect(landingScenes($this->get('/ar')->getContent()))->toBe([
        [WebsitePhotos::url($media[0]->id, 480), 'صينية الحناء'], [WebsitePhotos::url($media[1]->id, 480), $captions[0]],
        [WebsitePhotos::url($media[2]->id, 480), $captions[2]], [WebsitePhotos::url($media[3]->id, 480), $captions[3]],
    ]);
    expect(landingScenes($this->get('/en')->getContent())[0][1])->toBe('The henna tray');

    // reopened as saved; a broken order from the browser changes nothing
    $page = landingTab('story')->assertSet('form.items.0.cap.ar', 'صينية الحناء')->assertSeeHtml('data-save disabled');
    expect($page->get('photos')['story'])->toBe($media->map(fn (Media $m) => ['id' => $m->id, 'tmp' => null])->all());
    $page->call('reorderList', [0, 0, 1, 2]);
    expect($page->instance()->dirty())->toBeFalse();

    // the photos open without signing in; with every photo deleted the list stays empty, and the part leaves the page
    foreach ($media as $i => $photo) {
        $page->call('removePhoto', 'story', 0);
    }
    $page->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    expect(Media::where('collection', 'story')->count())->toBe(0)->and(Storage::disk('website')->allFiles())->toBe([])
        ->and(WebsiteContent::items('story'))->toHaveCount(0)->and(landingTab('story')->get('photos')['story'])->toBe([]);
    $this->get('/ar')->assertOk()->assertSeeHtml('data-front="landing"')->assertDontSeeHtml('data-section="story"');
});

test('LANDING AC-6 the photos she stored open for everyone, as every photo of SET-12', function () use ($toast) {
    landingTab('ideas')->assertSeeHtml('data-photos="ideas"')->assertSeeHtml('data-max="20"')->assertSeeHtml('data-taken="8"')->assertSee('صور أفكار الديكور')
        ->set('form.items.0.cap.ar', 'مدخل الحفل')->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-811'));

    $media = Media::where('collection', 'ideas')->orderBy('sort')->get();
    $saved = WebsiteContent::items('ideas');
    expect($media)->toHaveCount(8)
        ->and($saved->pluck('url')->all())->toBe($media->map->url()->all())
        ->and($saved[0])->toMatchArray(['cap' => ['ar' => 'مدخل الحفل', 'en' => WebsiteDefaults::sections()['ideas']['items'][0]['cap']['en']], 'w' => 1536, 'h' => 1024])
        ->and([$saved[1]['w'], $saved[1]['h']])->toBe([1024, 1536]);

    auth()->logout();
    $this->get($media[0]->url())->assertOk()->assertHeader('Cache-Control', 'max-age=604800, public');
    $this->get('/ar')->assertOk();
});

test('LANDING AC-6 a list stops at its limit (E-012), a caption over 100 characters shows E-009, and a photo for another tab is ignored', function () use ($toast) {
    $page = landingTab('story');   // the four delivered photos, of up to 8
    foreach (range(5, 8) as $i) {
        landingUpload($page, 'story', "s$i.jpg");
    }
    landingUpload($page, 'story', 's9.jpg')->assertDispatched('dania-toast', $toast('E-012', ['الحد' => 8]));
    expect($page->get('photos')['story'])->toHaveCount(8)->and($page->get('form.items'))->toHaveCount(8);
    $page->assertSeeHtml('data-taken="8"')->assertDontSeeHtml('for="story-gallery"');   // nothing more to add

    $page->set('form.items.0.cap.en', str_repeat('a', 101))->call('save')
        ->assertHasErrors(['form.items.0.cap.en'])->assertSee(msg('E-009', ['الحد' => 100]))->assertNotDispatched('dania-toast', $toast('S-811'));
    expect(Media::where('collection', 'story')->count())->toBe(0)->and(Storage::disk('website')->allFiles())->toBe([]);   // nothing was stored

    $page = landingTab('story');
    landingUpload($page, 'ideas');
    landingUpload($page, 'gallery');
    expect(array_keys($page->get('photos')))->toBe(['story'])->and($page->get('photos')['story'])->toHaveCount(4);
    $page->call('removePhoto', 'ideas', 0)->call('removePhoto', 'story', 9);
    expect($page->get('photos')['story'])->toHaveCount(4)->and($page->instance()->dirty())->toBeFalse();
});

test('LANDING AC-7 «معاينة الموقع» from a tab of the landing page draws it with the unsaved content, also while it is switched off', function () {
    $form = landingTab()->set('form.eyebrow.ar', 'سطر لم يُحفظ بعد')->set('form.eyebrow.en', 'Not saved yet')->set('form.show.services', false);
    expect($form->instance()->previewPage())->toBe('WEB-01');
    $url = $form->instance()->preview();

    $this->actingAs($this->manager)->get($url)->assertOk()->assertSeeHtml('data-front="landing"')->assertSeeHtml('content="noindex"')
        ->assertSee('معاينة غير منشورة')->assertSee('العودة إلى محتوى الموقع')->assertSee('سطر لم يُحفظ بعد')->assertDontSeeHtml('data-section="services"')
        ->assertSeeHtml('data-section="story"');   // the lists come as they are saved
    // its language link stays in the preview
    $token = basename(parse_url($url, PHP_URL_PATH));
    $english = route('set12preview', ['token' => $token, 'page' => 'WEB-01', 'lang' => 'en']);
    $this->get($url)->assertSee($english);
    $this->get($english)->assertOk()->assertSeeHtml('data-front="landing"')->assertSee('Not saved yet')->assertSee('Unpublished preview');
    // and so do the website's other pages in its menu: here «خدماتنا» is switched off and no package shows, so both are pages
    $menu = iterator_to_array(HTMLDocument::createFromString($this->get($url)->getContent(), LIBXML_NOERROR)->querySelectorAll('#morePages a'));
    expect(array_map(fn (Element $a) => $a->getAttribute('href'), $menu))
        ->toBe(array_map(fn (string $screen) => route('set12preview', ['token' => $token, 'page' => $screen, 'lang' => 'ar']), ['WEB-02', 'WEB-03', 'WEB-04', 'WEB-05', 'WEB-07']));

    // the website itself keeps its classic front, with nothing of it
    $this->get('/ar')->assertOk()->assertDontSeeHtml('data-front="landing"')->assertDontSee('سطر لم يُحفظ بعد')->assertDontSee('معاينة غير منشورة');

    // from a list: its unsaved photo and caption, each photo with its size
    $form = landingTab('story')->set('form.items.0.cap.ar', 'مشهد لم يُحفظ بعد');
    landingUpload($form, 'story', 'new.jpg', 90, 160);
    $url = $form->instance()->preview();
    $kept = WebsiteContent::preview(basename(parse_url($url, PHP_URL_PATH)))['story']['items'];
    expect($kept)->toHaveCount(5)->and($kept[0])->toMatchArray(['url' => asset('landing/story-1.jpg'), 'w' => 720, 'h' => 1280])
        ->and($kept[4])->toMatchArray(['cap' => ['ar' => '', 'en' => ''], 'w' => 90, 'h' => 160])->and($kept[4]['url'])->not->toBeEmpty();
    $scenes = landingScenes($this->get($url)->assertOk()->assertSeeHtml('data-front="landing"')->getContent());
    expect($scenes)->toHaveCount(5)->and($scenes[0])->toBe([asset('landing/story-1.jpg'), 'مشهد لم يُحفظ بعد'])->and($scenes[4])->toBe([$kept[4]['url'], '']);
    expect(Media::where('collection', 'story')->count())->toBe(0);   // nothing stored

    // while it is on: the website keeps the published scenes, with neither the unsaved caption nor the unsaved photo
    Website::content('landing', ['enabled' => true]);
    $published = landingScenes($this->get('/ar')->assertOk()->assertSeeHtml('data-front="landing"')->getContent());
    expect($published)->toHaveCount(4)->and($published[0])->toBe([asset('landing/story-1.jpg'), WebsiteDefaults::sections()['story']['items'][0]['cap']['ar']]);

    // and the preview of another tab draws it too: the unsaved title of «الرئيسية»
    Website::photo(WebsiteContent::row('home'), 'hero');
    $form = landingTab('home')->set('form.title.ar', 'عنوان جديد لم يُحفظ بعد');
    $this->get($form->instance()->preview())->assertOk()->assertSeeHtml('data-front="landing"')->assertSee('عنوان جديد')->assertSee('لم يُحفظ بعد')->assertSee('معاينة غير منشورة');
    $this->get('/ar')->assertOk()->assertSeeHtml('data-front="landing"')->assertDontSee('عنوان جديد');
});

test('LANDING AC-8 the texts of «صفحة الهبوط»: a heading is required in Arabic (E-001), each has its length (E-009), and English may stay empty', function () use ($toast) {
    landingTab()->set('form.story.heading.ar', '')->set('form.booking_heading.ar', '   ')->call('save')
        ->assertHasErrors(['form.story.heading.ar', 'form.booking_heading.ar'])->assertSee(msg('E-001'))->assertNotDispatched('dania-toast', $toast('S-811'));
    landingTab()->set('form.eyebrow.ar', str_repeat('ا', 81))->call('save')->assertHasErrors(['form.eyebrow.ar'])->assertSee(msg('E-009', ['الحد' => 80]));
    landingTab()->set('form.tiles.0.en', str_repeat('a', 31))->call('save')->assertHasErrors(['form.tiles.0.en'])->assertSee(msg('E-009', ['الحد' => 30]));
    landingTab()->set('form.studio.text.ar', str_repeat('ا', 201))->call('save')->assertHasErrors(['form.studio.text.ar'])->assertSee(msg('E-009', ['الحد' => 200]));
    expect(WebsiteContent::section('landing'))->toEqual(WebsiteDefaults::sections()['landing'])   // nothing was published
        ->and(AuditLog::where('entity_type', Row::class)->count())->toBe(0);

    landingTab()->set('form.story.heading.en', '')->set('form.studio.text.ar', '')->set('form.packages.note.ar', ' الألوان تقريبية ')
        ->set('form.show.studio', false)->set('form.tones', false)->set('form.film', false)
        ->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-811'));
    $saved = WebsiteContent::section('landing');
    expect($saved['story']['heading'])->toBe(['ar' => WebsiteDefaults::sections()['landing']['story']['heading']['ar'], 'en' => ''])
        ->and($saved['studio']['text']['ar'])->toBe('')->and($saved['packages']['note']['ar'])->toBe('الألوان تقريبية')
        ->and($saved['show'])->toEqual(['story' => true, 'services' => true, 'ideas' => true, 'studio' => false, 'packages' => true, 'booking' => true])
        ->and($saved['tones'])->toBeFalse()->and($saved['film'])->toBeFalse()->and($saved['enabled'])->toBeFalse();
    // reopened as saved, with nothing to save
    landingTab()->assertSet('form.show.studio', false)->assertSet('form.tones', false)->assertSet('form.film', false)->assertSet('form.story.heading.en', '')->assertSeeHtml('data-save disabled');
});

test('LANDING AC-8 a tab saved by someone else meanwhile shows E-905; the tabs are for SA and AD only', function () use ($toast) {
    $page = landingTab()->set('form.enabled', true);
    landingTab('landing', User::factory()->role(Role::SA)->create())->set('form.tones', false)->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    $page->call('save')->assertDispatched('dania-toast', $toast('E-905'));
    expect(WebsiteContent::section('landing')['enabled'])->toBeFalse();

    $list = landingTab('story')->set('form.items.0.cap.ar', 'تعليق لن يُحفظ');
    landingTab('story')->set('form.items.1.cap.ar', 'تعليق آخر')->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    $list->call('save')->assertDispatched('dania-toast', $toast('E-905'));
    expect(Media::where('collection', 'story')->count())->toBe(4)   // stored once, by the one who saved first
        ->and(WebsiteContent::items('story')->pluck('cap.ar')->all())->not->toContain('تعليق لن يُحفظ');

    foreach ([Role::EM, Role::WH] as $role) {
        $user = User::factory()->role($role)->create();
        foreach (WebsiteLanding::TABS as $tab) {
            Livewire::actingAs($user)->withQueryParams(['tab' => $tab])->test(WebsiteContentPage::class)->assertForbidden();
        }
    }
});
