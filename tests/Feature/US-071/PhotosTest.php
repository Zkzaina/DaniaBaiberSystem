<?php

/*
 * US-071 · the photos of the website (FSD §7.2, 6.16, NFR-03): a photo opens without signing in only when it belongs to the
 * website (SET-12, the logo, an item while it is shown there), and in a size that suits a phone.
 */

use App\Models\Media;
use App\Models\Setting;
use App\Models\WarehouseTask;
use App\Support\Photos;
use App\Support\Settings;
use App\Support\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Samples;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
});

test('US-071 §7.2 an item\'s photo is open to everyone only while the item shows on the website', function () {
    $kosha = Website::item('kosha');
    $photo = Website::photo($kosha);
    $address = route('website.photo', $photo);

    $this->get('/ar/kosha')->assertSee($address, false);
    $this->get($address)->assertOk()->assertHeader('Cache-Control', 'max-age=604800, public');
    $this->get($photo->url())->assertRedirect();   // its address inside the system still needs a sign-in

    $kosha->update(['show_on_website' => false]);
    $this->get($address)->assertNotFound();
    $this->get($address.'/480')->assertNotFound();

    $kosha->update(['show_on_website' => true, 'is_active' => false]);
    $this->get($address)->assertNotFound();
});

test('US-071 §7.2 the photos of the internal system never open here: a warehouse task, another collection, an unknown owner', function () {
    $item = Website::item('kosha');
    $row = fn (string $owner, int $id, string $collection) => tap(Website::photo($item), fn (Media $m) => $m->update(['owner_type' => $owner, 'owner_id' => $id, 'collection' => $collection]));
    $internal = [
        $row((new WarehouseTask)->getMorphClass(), $item->id, WarehouseTask::PHOTOS),   // the same number as the kosha
        $row($item->getMorphClass(), $item->id, 'receipt'),
        $row('booking', $item->id, 'photos'),
        $row((new Setting)->getMorphClass(), Settings::row('business_name')->id, 'other'),
    ];

    foreach ($internal as $photo) {
        $this->get(route('website.photo', $photo))->assertNotFound();
        $this->get(route('website.photo', ['media' => $photo->id, 'width' => 480]))->assertNotFound();
    }
});

test('US-071 §7.2 a website photo that is not a picture is never shown as a page, in any size: it can only be saved as a file', function (string $content) {
    $photo = Website::photo(WebsiteContent::row('home'), 'hero');
    Storage::disk('website')->put($photo->path, $content);

    foreach ([route('website.photo', $photo), route('website.photo', ['media' => $photo->id, 'width' => 480])] as $address) {
        $response = $this->get($address)->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        expect($response->headers->get('Content-Disposition'))->toStartWith('attachment');
    }
})->with(['a page' => [Samples::PAGE], 'a drawing with script' => [Samples::DRAWING]]);

test('US-071 a phone gets a smaller copy as WEBP, made once and kept beside the photo; no photo is made larger', function () {
    $photo = Website::photo(Website::item('service'), width: 1600, height: 1200);

    $small = $this->get(route('website.photo', ['media' => $photo->id, 'width' => 480]))->assertOk()->assertHeader('Content-Type', 'image/webp');
    [$w, $h, $type] = getimagesizefromstring($small->streamedContent());
    expect([$w, $h, $type])->toBe([480, 360, IMAGETYPE_WEBP]);
    $copy = str_replace('.jpeg', '_480.webp', $photo->path);
    Storage::disk('media')->assertExists($copy);

    Storage::disk('media')->put($copy, 'kept');   // the second visitor gets the kept copy
    expect($this->get(route('website.photo', ['media' => $photo->id, 'width' => 480]))->streamedContent())->toBe('kept');

    // not wider than asked, or not a picture that can be made smaller here (HEIC): the photo itself
    $narrow = Website::photo(Website::item('service'), width: 300, height: 400);
    expect($this->get(route('website.photo', ['media' => $narrow->id, 'width' => 480]))->assertOk()->streamedContent())->toBe(Storage::disk('media')->get($narrow->path));
    Storage::disk('media')->put($narrow->path, 'heic bytes');
    expect($this->get(route('website.photo', ['media' => $narrow->id, 'width' => 480]))->assertOk()->streamedContent())->toBe('heic bytes');

    // only the widths the pages use
    $this->get('/site-photos/'.$photo->id.'/481')->assertNotFound();

    Photos::delete($photo);   // the copies go with the photo
    Storage::disk('media')->assertMissing([$photo->path, $copy]);
});

test('US-071 a photo with a note to turn it is sent as it is, so that a copy never lies on its side', function () {
    $photo = Website::photo(Website::item('service'), width: 1600, height: 1200);
    $jpeg = Storage::disk('media')->get($photo->path);
    // the note a camera writes: Exif with Orientation = 6
    $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
    Storage::disk('media')->put($photo->path, $turned = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

    expect($this->get(route('website.photo', ['media' => $photo->id, 'width' => 480]))->assertOk()->streamedContent())->toBe($turned);
});

test('US-071 the pages ask for photos in sizes and load them when they come near, except the first at the top', function () {
    $photo = Website::photo(Website::item('service'));
    $hero = [Website::photo(WebsiteContent::row('home'), 'hero'), Website::photo(WebsiteContent::row('home'), 'hero')];
    $address = fn (Media $m, int $w) => route('website.photo', ['media' => $m->id, 'width' => $w]);

    $html = $this->get('/ar')->assertOk()->getContent();
    preg_match_all('~<img [^>]+>~', $html, $m);
    $tag = fn (Media $media) => collect($m[0])->first(fn ($img) => str_contains($img, $address($media, 480)));
    expect($tag($photo))->toContain('srcset="'.$address($photo, 480).' 480w, '.$address($photo, 960).' 960w"', 'sizes="', 'loading="lazy"')
        ->and($tag($hero[0]))->toContain('fetchpriority="high"')->not->toContain('loading="lazy"')
        ->and($tag($hero[1]))->toContain('loading="lazy"');

    // an item with no photo shows the rose of the brand
    Website::item('kosha');
    $this->get('/ar/kosha')->assertSeeHtml('class="noimg"');
});

test('US-071 the logo of SET-07 is the logo of the website, open to everyone', function () {
    $logo = Website::photo(Settings::row(Setting::LOGO), Setting::LOGO, 400, 400, 'png');

    $this->get('/ar')->assertSeeHtml('<img src="'.route('website.photo', ['media' => $logo->id, 'width' => 160]).'" alt=""')
        ->assertSeeHtml('<meta property="og:image" content="'.route('website.photo', $logo).'">');
    $this->get(route('website.photo', ['media' => $logo->id, 'width' => 160]))->assertOk()->assertHeader('Content-Type', 'image/webp');
});
