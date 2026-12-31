<?php

/*
 * EN-01c: photo upload (CMP-06), the media table and private storage (FSD §7.2), on the server.
 * The browser side (compression, progress, zoom, «×») is in tests/Browser/EN-01/PhotosTest.php.
 */

use App\Models\Media;
use App\Models\User;
use App\Support\Photos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Browser\Fixtures\DemoPhotos;
use Tests\Support\Samples;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    Storage::fake('media');
    $this->owner = User::factory()->create();
});

it('EN-01c the media table has the ERD columns', function () {
    expect(Schema::getColumnListing('media'))->toEqualCanonicalizing([
        'id', 'owner_type', 'owner_id', 'collection', 'path', 'sort', 'uploaded_by', 'created_at', 'updated_at',
    ]);
});

it('EN-01c a photo is added to the field and stored for its owner only when the form is saved', function () {
    $lw = Livewire::test(DemoPhotos::class)
        ->set('photoUpload', UploadedFile::fake()->image('wedding.jpg', 800, 600))
        ->call('addPhoto', 'photos');

    expect($lw->get('photos')['photos'])->toHaveCount(1)
        ->and(Media::count())->toBe(0);

    $lw->call('save');

    $media = Media::sole();
    expect($media->owner_type)->toBe($this->owner->getMorphClass())
        ->and($media->owner_id)->toBe($this->owner->id)
        ->and($media->collection)->toBe('demo')
        ->and($media->uploaded_by)->toBe($this->owner->id)
        ->and($media->sort)->toBe(0);
    Storage::disk('media')->assertExists($media->path);
});

it('EN-01c photos keep the order they were added in', function () {
    $lw = Livewire::test(DemoPhotos::class);
    foreach (['a.jpg', 'b.png', 'c.webp'] as $name) {
        $lw->set('photoUpload', UploadedFile::fake()->image($name))->call('addPhoto', 'photos');
    }
    $lw->call('save');

    expect(Media::orderBy('sort')->pluck('path')->map(fn ($p) => pathinfo($p, PATHINFO_EXTENSION))->all())
        ->toBe(['jpg', 'png', 'webp']);
});

it('EN-01c a file that is not JPG, PNG, HEIC or WEBP shows E-010', function () {
    Livewire::test(DemoPhotos::class)
        ->set('photoUpload', UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf'))
        ->call('addPhoto', 'photos')
        ->assertDispatched('dania-toast', text: 'صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP.', kind: 'e')
        ->assertSet('photos.photos', []);
});

it('EN-01c a file that only carries the name of a picture shows E-010 and is not added', function (string $name, string $content) {
    Livewire::test(DemoPhotos::class)
        ->set('photoUpload', UploadedFile::fake()->createWithContent($name, $content))
        ->call('addPhoto', 'photos')
        ->assertDispatched('dania-toast', text: 'صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP.', kind: 'e')
        ->assertSet('photos.photos', []);
})->with([
    'a page' => ['a.jpg', Samples::PAGE],
    'a drawing with script' => ['a.png', Samples::DRAWING],
    'a text' => ['a.webp', 'not a picture'],
    'a PDF' => ['a.heic', "%PDF-1.7\n"],
    'an empty file' => ['a.jpeg', ''],
]);

it('EN-01c a HEIC photo is accepted and shown as «HEIC» until it is saved', function (string $brand) {
    $lw = Livewire::test(DemoPhotos::class)
        ->set('photoUpload', UploadedFile::fake()->createWithContent('IMG_0001.HEIC', Samples::heic($brand)))
        ->call('addPhoto', 'photos');

    expect($lw->get('photos')['photos'])->toHaveCount(1)
        ->and($lw->instance()->photoItems('photos')[0])->toBe(['url' => null, 'label' => 'HEIC']);
})->with(['heic', 'heix', 'mif1']);

it('EN-01c a photo larger than 10 MB shows E-011', function () {
    Livewire::test(DemoPhotos::class)
        ->set('photoUpload', UploadedFile::fake()->create('big.jpg', 10 * 1024 + 1, 'image/jpeg'))
        ->call('addPhoto', 'photos')
        ->assertDispatched('dania-toast', text: 'حجم الصورة أكبر من 10 ميغابايت.', kind: 'e')
        ->assertSet('photos.photos', []);
});

it('EN-01c an eleventh photo shows E-012 with the limit', function () {
    $lw = Livewire::test(DemoPhotos::class);
    for ($i = 0; $i < 10; $i++) {
        $lw->set('photoUpload', UploadedFile::fake()->image("p{$i}.jpg"))->call('addPhoto', 'photos');
    }

    $lw->set('photoUpload', UploadedFile::fake()->image('p10.jpg'))->call('addPhoto', 'photos')
        ->assertDispatched('dania-toast', text: 'الحد الأقصى 10 صور.', kind: 'e');

    expect($lw->get('photos')['photos'])->toHaveCount(10);
});

it('EN-01c a saved photo deleted with «×» is removed from storage when the form is saved', function () {
    $lw = Livewire::test(DemoPhotos::class)
        ->set('photoUpload', UploadedFile::fake()->image('a.jpg'))->call('addPhoto', 'photos')
        ->set('photoUpload', UploadedFile::fake()->image('b.jpg'))->call('addPhoto', 'photos')
        ->call('save');

    [$first, $second] = Media::orderBy('sort')->get()->all();

    $lw->call('removePhoto', 'photos', 0);
    expect(Media::count())->toBe(2); // nothing changes before saving

    $lw->call('save');

    expect(Media::pluck('id')->all())->toBe([$second->id])
        ->and($second->fresh()->sort)->toBe(0);
    Storage::disk('media')->assertMissing($first->path);
    Storage::disk('media')->assertExists($second->path);
});

it('EN-01c the browser cannot change the list of photos directly', function () {
    $other = Photos::store(UploadedFile::fake()->image('x.jpg'), User::factory()->create(), 'demo', 0, $this->owner->id);

    expect(fn () => Livewire::test(DemoPhotos::class)->set('photos', ['photos' => [['id' => $other->id, 'tmp' => null]]]))
        ->toThrow(Exception::class);
});

it('EN-01c photos are stored on the private disk, not in public/', function () {
    $media = Photos::store(UploadedFile::fake()->image('a.jpg'), $this->owner, 'demo', 0, $this->owner->id);

    expect(config('filesystems.disks.media.root'))->toBe(storage_path('app/private/media'))
        ->and(config('filesystems.disks.media.visibility'))->toBe('private')
        ->and($media->path)->toStartWith('user/'.$this->owner->id.'/');
});

it('EN-01c a photo opens only with a valid session (§7.2)', function () {
    $media = Photos::store(UploadedFile::fake()->image('a.jpg'), $this->owner, 'demo', 0, $this->owner->id);

    $this->get($media->url())
        ->assertRedirect(route('login'))
        ->assertHeaderMissing('Content-Disposition');

    $this->actingAs($this->owner)->get($media->url())
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('EN-01c a stored file that is not a picture is never shown as a page: it can only be saved as a file (§7.2)', function (string $content) {
    $media = Photos::store(UploadedFile::fake()->image('a.jpg'), $this->owner, 'demo', 0, $this->owner->id);
    Storage::disk('media')->put($media->path, $content);

    $response = $this->actingAs($this->owner)->get($media->url())->assertOk()
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment')
        ->and($response->streamedContent())->toBe($content);
})->with(['a page' => [Samples::PAGE], 'a drawing with script' => [Samples::DRAWING], 'a text' => ['not a picture']]);

it('EN-01c a stored picture is sent as the picture it is, whatever its name says (§7.2)', function (string $content, string $type) {
    $media = Photos::store(UploadedFile::fake()->image('a.jpg'), $this->owner, 'demo', 0, $this->owner->id);
    Storage::disk('media')->put($media->path, $content);

    $response = $this->actingAs($this->owner)->get($media->url())->assertOk()
        ->assertHeader('Content-Type', $type)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");

    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
})->with([
    'PNG' => [fn () => UploadedFile::fake()->image('a.png')->get(), 'image/png'],
    'WEBP' => [fn () => UploadedFile::fake()->image('a.webp')->get(), 'image/webp'],
    'HEIC' => [fn () => Samples::heic(), 'image/heic'],
    'HEIF' => [fn () => Samples::heic('mif1'), 'image/heif'],
]);

it('EN-01c the photo field shows camera and gallery, thumbnails and «×»', function () {
    $lw = Livewire::test(DemoPhotos::class)
        ->set('photoUpload', UploadedFile::fake()->image('a.jpg'))->call('addPhoto', 'photos');

    $lw->assertSeeHtml('data-photos="photos"')
        ->assertSee('الكاميرا')
        ->assertSee('المعرض')
        ->assertSeeHtml('capture="environment"')
        ->assertSeeHtml('aria-label="حذف"')
        ->assertSeeHtml('alt="صورة 1"');
});
