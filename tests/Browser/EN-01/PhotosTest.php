<?php

/*
 * EN-01c browser tests: what the photo field does on the device (FSD CMP-06): compression to 1600 px,
 * E-010 before any upload, the zoomed view and «×» with C-003.
 *
 * The upload itself is tested on the server (tests/Feature/EN-01/PhotosTest.php): the Pest browser
 * plugin's built-in server does not accept file uploads yet («@TODO files» in its LaravelHttpServer),
 * so a real upload from these tests would never finish. Upload progress on a phone is manual QA.
 */

use App\Models\User;
use App\Support\Photos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    Storage::fake('media');
    $this->owner = User::factory()->create();
});

it('EN-01c a large photo is compressed on the device to 1600 px on its longest side', function () {
    $page = visit('/_demo/photos');

    $page->assertScript(<<<'JS'
        (async () => {
            const c = document.createElement('canvas'); c.width = 2400; c.height = 1200;
            c.getContext('2d').fillRect(0, 0, 2400, 1200);
            const blob = await new Promise(r => c.toBlob(r, 'image/png'));
            const small = await Dania.compressPhoto(new File([blob], 'wedding.png', { type: 'image/png' }));
            const img = await createImageBitmap(small);
            return [small.type, small.name, img.width, img.height].join(' ');
        })()
        JS, 'image/jpeg wedding.jpg 1600 800');
});

it('EN-01c a small photo keeps its size and a HEIC photo is sent as it is', function () {
    $page = visit('/_demo/photos');

    $page->assertScript(<<<'JS'
        (async () => {
            const c = document.createElement('canvas'); c.width = 800; c.height = 600;
            const blob = await new Promise(r => c.toBlob(r, 'image/png'));
            const small = await createImageBitmap(await Dania.compressPhoto(new File([blob], 'a.png', { type: 'image/png' })));
            const heic = new File(['heic bytes'], 'IMG_1.HEIC', { type: 'image/heic' });
            return small.width + 'x' + small.height + ' ' + ((await Dania.compressPhoto(heic)) === heic);
        })()
        JS, '800x600 true');
});

it('EN-01c a file that is not a photo shows E-010 and is not uploaded', function () {
    $page = visit('/_demo/photos');

    $page->script(<<<'JS'
        (() => {
            const dt = new DataTransfer(); dt.items.add(new File(['not a photo'], 'notes.txt', { type: 'text/plain' }));
            const input = document.getElementById('photos-gallery'); input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        })()
        JS);

    $page->assertSee('صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP.')
        ->assertMissing('[data-uploading]')
        ->assertMissing('[data-photo]');
});

it('EN-01c a tap on a photo opens it large, and «×» deletes it after C-003', function () {
    Photos::store(UploadedFile::fake()->image('a.jpg', 600, 400), $this->owner, 'demo', 0, $this->owner->id);

    $page = visit('/_demo/photos');

    $page->assertVisible('[data-photo] img')
        ->click('[data-photo] img')
        ->assertSee('معاينة الصورة')
        ->assertVisible('[data-zoom-window] img')
        ->keys('[data-zoom-window] [data-x]', 'Escape')
        ->assertMissing('[data-zoom-window]')
        ->click('[data-photo] [data-del]')
        ->assertSee('حذف هذه الصورة؟')
        ->assertScript("getComputedStyle(document.querySelector('[data-ok]')).backgroundColor", 'rgb(160, 38, 47)')
        ->click('[data-ok]')
        ->assertMissing('[data-photo]')
        ->assertNoJavaScriptErrors();
});

it('EN-01c the camera and gallery choices fit a 360 px phone', function () {
    $page = visit('/_demo/photos');

    $page->resize(360, 740)
        ->assertSee('الكاميرا')
        ->assertSee('المعرض')
        ->assertAttribute('#photos-camera', 'capture', 'environment')
        ->assertScript('document.documentElement.scrollWidth <= 360', true);
});
