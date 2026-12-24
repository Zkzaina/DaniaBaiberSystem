<?php

/*
 * US-018 · SET-12 photos, second PR (review change): the hero (up to 5, one required), the «من نحن» photo (one,
 * optional) and the «المعرض» gallery (up to 60, category, short caption, drag order), stored as public images
 * through CMP-06 on the «website» disk, never on the internal «media» disk (§7.2, NFR-10). Deleting a photo asks
 * C-003 in the page (SET-12 #3). Drag with a finger is manual QA; the new order is tested.
 */

use App\Enums\Role;
use App\Livewire\Settings\WebsiteContentPage;
use App\Models\GalleryImage;
use App\Models\Media;
use App\Models\User;
use App\Models\WebsiteContent as Row;
use App\Support\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    $this->manager = User::factory()->role(Role::AD)->create();
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

function photoTab(string $tab)
{
    return Livewire::actingAs(test()->manager)->withQueryParams(['tab' => $tab])->test(WebsiteContentPage::class);
}

function upload($page, string $field, string $name = 'p.jpg')
{
    return $page->set('photoUpload', UploadedFile::fake()->image($name, 40, 30))->call('addPhoto', $field, 60);
}

test('US-018 hero photos: at least one (E-001), up to 5 (E-012), saved on the public website disk and open without signing in', function () use ($toast) {
    $page = photoTab('home')->call('save');
    expect($page->instance()->dirty())->toBeFalse();   // nothing changed: «حفظ ونشر» stays off

    $page->set('form.title.en', 'Hello')->call('save')->assertHasErrors(['hero'])->assertSee(msg('E-001'))
        ->assertNotDispatched('dania-toast', $toast('S-811'));

    foreach (range(1, 5) as $i) {
        upload($page, 'hero', "h$i.jpg");
    }
    upload($page, 'hero', 'h6.jpg')->assertDispatched('dania-toast', $toast('E-012', ['الحد' => 5]));
    expect($page->get('photos')['hero'])->toHaveCount(5);

    $page->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-811'));
    $media = Media::where('collection', 'hero')->orderBy('sort')->get();
    expect($media)->toHaveCount(5)
        ->and($media->every(fn ($m) => Storage::disk('website')->exists($m->path)))->toBeTrue()
        ->and(Storage::disk('media')->allFiles())->toBe([])   // never the internal disk
        ->and(WebsiteContent::photos('home'))->toBe($media->map->url()->all());

    auth()->logout();
    $this->get($media[0]->url())->assertOk()->assertHeader('Cache-Control', 'max-age=604800, public');
});

test('US-018 a website photo address never opens an internal photo, and internal photos stay behind sign-in', function () {
    Storage::disk('media')->put('booking/1/a.jpg', 'x');
    $internal = Media::create(['owner_type' => 'booking', 'owner_id' => 1, 'collection' => 'photos', 'path' => 'booking/1/a.jpg', 'uploaded_by' => $this->manager->id]);

    expect($internal->url())->toBe(route('media.show', $internal));
    $this->get(route('website.photo', $internal))->assertNotFound();
    $this->get($internal->url())->assertRedirect();   // to sign in
});

test('US-018 photo type and size: E-010 for a file that is not a photo, E-011 over 10 MB', function () use ($toast) {
    $page = photoTab('home');
    $page->set('photoUpload', UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'))->call('addPhoto', 'hero')
        ->assertDispatched('dania-toast', $toast('E-010'));
    $page->set('photoUpload', UploadedFile::fake()->image('big.jpg')->size(11 * 1024))->call('addPhoto', 'hero')
        ->assertDispatched('dania-toast', $toast('E-011'));
    expect($page->get('photos')['hero'] ?? [])->toBe([]);

    // a photo for another tab's field is ignored
    upload($page, 'gallery');
    expect($page->get('photos'))->not->toHaveKey('gallery');
});

test('US-018 the «من نحن» photo is optional and holds one; deleting it (after C-003) removes the file on save', function () use ($toast) {
    $page = photoTab('about')->assertSeeHtml('data-photos="photo"')->assertSeeHtml('data-max="1"');
    upload($page, 'photo');
    upload($page, 'photo', 'second.jpg')->assertDispatched('dania-toast', $toast('E-012', ['الحد' => 1]));
    $page->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    $photo = Media::where('collection', 'photo')->sole();
    expect(WebsiteContent::photos('about'))->toBe([$photo->url()]);

    $page->call('removePhoto', 'photo', 0)->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-811'));
    expect(Media::where('collection', 'photo')->exists())->toBeFalse()
        ->and(Storage::disk('website')->exists($photo->path))->toBeFalse();
});

test('US-018 the gallery: up to 60, category and caption per photo, drag order, delete; read in order by the public page', function () use ($toast) {
    $page = photoTab('gallery')->assertSeeHtml('data-max="60"');
    foreach (['a.jpg', 'b.jpg', 'c.jpg'] as $name) {
        upload($page, 'gallery', $name);
    }
    expect($page->get('form.items'))->toHaveCount(3)->and($page->get('form.items.0.cat'))->toBe('other');

    $page->set('form.items.0.cat', 'kosha')->set('form.items.0.cap.ar', 'كوشة ذهبية')->set('form.items.0.cap.en', 'Golden kosha')
        ->set('form.items.2.cat', 'henna')
        ->call('reorderGallery', [2, 0, 1])   // the third photo moved to the top
        ->assertSeeHtml('data-gallery-row')->assertSeeHtml("code: 'C-003'")
        ->call('save')->assertDispatched('dania-toast', $toast('S-811'));

    $gallery = WebsiteContent::gallery();
    expect($gallery->pluck('cat')->all())->toBe(['henna', 'kosha', 'other'])
        ->and($gallery[1]['cap'])->toBe(['ar' => 'كوشة ذهبية', 'en' => 'Golden kosha'])
        ->and(WebsiteContent::text($gallery[1]['cap'], 'en'))->toBe('Golden kosha')
        ->and(GalleryImage::count())->toBe(3)
        ->and(Media::where('collection', 'gallery')->get()->every(fn ($m) => Storage::disk('website')->exists($m->path)))->toBeTrue();

    // reopened as saved; deleting the middle photo removes its row and file
    $page = photoTab('gallery')->assertSet('form.items.1.cap.ar', 'كوشة ذهبية');
    $kosha = Media::where('collection', 'gallery')->orderBy('sort')->get()[1];
    $page->call('removePhoto', 'gallery', 1)->call('save')->assertDispatched('dania-toast', $toast('S-811'));
    expect(WebsiteContent::gallery()->pluck('cat')->all())->toBe(['henna', 'other'])
        ->and(GalleryImage::where('media_id', $kosha->id)->exists())->toBeFalse()
        ->and(Storage::disk('website')->exists($kosha->path))->toBeFalse();

    // a broken order from the browser changes nothing
    $page->call('reorderGallery', [0, 0]);
    expect($page->instance()->dirty())->toBeFalse();
});

test('US-018 the gallery stops at 60 (E-012) and a caption over 100 characters shows E-009', function () use ($toast) {
    $row = WebsiteContent::row('gallery');
    foreach (range(1, 60) as $i) {
        Storage::disk('website')->put("g/$i.jpg", 'x');
        Media::create(['owner_type' => (new Row)->getMorphClass(), 'owner_id' => $row->id, 'collection' => 'gallery', 'path' => "g/$i.jpg", 'sort' => $i, 'uploaded_by' => $this->manager->id]);
    }

    $page = photoTab('gallery')->assertSeeHtml('data-taken="60"')->assertDontSeeHtml('for="gallery-gallery"');
    upload($page, 'gallery')->assertDispatched('dania-toast', $toast('E-012', ['الحد' => 60]));
    expect($page->get('photos')['gallery'])->toHaveCount(60);

    $page->set('form.items.0.cap.en', str_repeat('a', 101))->call('save')
        ->assertHasErrors(['form.items.0.cap.en'])->assertSee(msg('E-009', ['الحد' => 100]));
});

test('US-018 «معاينة الموقع» shows unsaved photos too; the gallery preview opens WEB-07', function () {
    $page = upload(photoTab('gallery'), 'gallery')->set('form.items.0.cap.ar', 'لم يُحفظ');
    $url = $page->instance()->preview();
    preg_match('#/preview/([A-Za-z0-9]{32})#', $url, $m);

    expect($url)->toContain('page=WEB-07')
        ->and(WebsiteContent::gallery(WebsiteContent::preview($m[1]))[0]['cap']['ar'])->toBe('لم يُحفظ')
        ->and(WebsiteContent::gallery())->toHaveCount(0);   // nothing published
});
