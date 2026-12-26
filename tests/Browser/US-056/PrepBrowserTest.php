<?php

/*
 * US-056 in a browser: WH-02 at 360 px. The built-in test server takes no file uploads (see tests/Browser/EN-01/PhotosTest.php),
 * so the photos here are already saved with the task; uploading is tested in tests/Feature/US-056 and by hand on a phone.
 */

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\Photos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    Storage::fake('media');
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي']);
    $this->actingAs($this->wh);
});

/** A prep task for this evening with three items, one of them with a long name, and $photos photos. */
function wh2bTask(int $photos = 0, array $attrs = []): WarehouseTask
{
    $task = WarehouseTask::create($attrs + ['booking_id' => Booking::factory()->create()->id, 'type' => WarehouseTaskType::Prep, 'status' => WarehouseTaskStatus::New, 'due_at' => now()->setTime(23, 45)]);
    $task->update(['number' => 'T-'.(8800 + $task->id)]);
    foreach (['كرسي ذهبي للضيوف' => 120, 'ستاند ورد طويل مع قاعدة خشبية ومفرش أبيض مطرّز بالخيط الذهبي' => 3, 'شموع' => 30] as $name => $qty) {
        $task->items()->create(['item_type' => InventoryItem::class, 'item_id' => InventoryItem::factory()->create(['name' => $name])->id, 'qty' => $qty]);
    }
    for ($i = 0; $i < $photos; $i++) {
        Photos::store(UploadedFile::fake()->image("p{$i}.jpg", 60, 45), $task, WarehouseTask::PHOTOS, $i, test()->wh->id);
    }

    return $task;
}

/** The connection goes, or comes back, as dania.js hears it. */
function wh2bOnline(bool $on): string
{
    return "Object.defineProperty(navigator, 'onLine', { configurable: true, get: () => ".($on ? 'true' : 'false').' }); window.dispatchEvent(new Event(\''.($on ? 'online' : 'offline')."')); true";
}

const WH2B_OFF = "['[data-confirm-job]', '[data-del]', '[data-tick]', '#photos-camera', '#photos-gallery'].map(s => [...document.querySelectorAll(s)].every(e => e.disabled)).join()";

it('US-056 AC-1 on a phone, with no photo «تأكيد الجاهزية» is disabled and says why; everything fits and is big enough for a finger', function () {
    $task = wh2bTask(attrs: ['is_modified' => true, 'change_summary' => 'أُضيف: كرسي ذهبي للضيوف ×120 · تغيّر: شموع من 20 إلى 30 · الموعد تغيّر']);

    visit(route('wh02', $task, false))->resize(360, 740)
        ->assertDisabled('[data-confirm-job]')
        ->assertSeeIn('[data-hint]', 'ارفع صورة واحدة على الأقل قبل التأكيد.')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("[...document.querySelectorAll('[data-tasks], .wlist label.check, .ph6 .add, #note, [data-confirm-job]')].map(e => e.getBoundingClientRect()).every(r => r.height >= 44 && r.width >= 44)", true)
        ->assertScript("document.querySelectorAll('.ph6 .add').length", 2)
        // nothing leaves its row, whatever the length of a name
        ->assertScript("[...document.querySelectorAll('.wlist > .row')].every(c => [...c.querySelectorAll('*')].every(e => { const r = e.getBoundingClientRect(), k = c.getBoundingClientRect(); return r.left >= k.left - 1 && r.right <= k.right + 1; }))", true)
        // the bar stands above the menu, and the end of the page can be read over it
        ->assertScript("(() => { window.scrollTo(0, 1e6); const note = document.querySelector('#note-hint').getBoundingClientRect(), bar = document.querySelector('.fbar').getBoundingClientRect(); return note.bottom <= bar.top || note.top >= bar.bottom; })()", true)
        ->assertNoJavaScriptErrors();
});

it('US-056 AC-2 on a phone, «تأكيد الجاهزية» asks first; «تراجع» changes nothing, and «تأكيد» goes back to «مهامي» with the message', function () {
    $task = wh2bTask(2);

    $page = visit(route('wh02', $task, false))->resize(360, 740);
    $page->assertScript("document.querySelectorAll('[data-photo] img').length", 2)
        ->click('[data-confirm-job]')->assertSee('تأكيد جاهزية التجهيز؟ ستصل الموظفة المسؤولة والمديرة إشعاراً.')
        ->click('تراجع')->assertDontSee('تأكيد جاهزية التجهيز؟')->assertPathIs(route('wh02', $task, false));
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::New);

    $page->click('[data-confirm-job]')->click('[data-ok]')
        ->assertPathIs(route('wh01', absolute: false))
        ->assertSeeIn('[data-toast]', 'تم تأكيد الجاهزية وإبلاغ الموظفة المسؤولة.')
        ->click('[data-tab="done"]')->assertVisible('.only-mob [data-task="'.$task->id.'"]')
        ->click('.only-mob [data-task="'.$task->id.'"]')
        ->assertSee('جاهزة — أكّدها محمود الزعبي في')->assertMissing('.fbar')->assertScript("document.querySelectorAll('[data-strip-photo]').length", 2)
        ->assertNoJavaScriptErrors();
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Ready);
});

it('US-056 the tick and the note stay when he goes back without confirming', function () {
    $task = wh2bTask(1);
    $item = $task->items()->first();

    visit(route('wh02', $task, false))->resize(360, 740)
        ->click('[data-tick="'.$item->id.'"]')
        ->type('#note', 'كرسيان بدون غطاء')
        ->click('[data-tasks]')->assertPathIs(route('wh01', absolute: false))
        ->click('.only-mob [data-task="'.$task->id.'"]')->assertPathIs(route('wh02', $task, false))
        ->assertChecked('[data-tick="'.$item->id.'"]')
        ->assertValue('#note', 'كرسيان بدون غطاء')
        ->assertNoJavaScriptErrors();
    expect($task->fresh()->note)->toBe('كرسيان بدون غطاء')->and($item->fresh()->checked)->toBeTrue();
});

it('US-056 «×» deletes a photo after C-003, and with the last one gone the confirmation stops again', function () {
    $task = wh2bTask(1);

    visit(route('wh02', $task, false))->resize(360, 740)
        ->assertEnabled('[data-confirm-job]')
        ->click('[data-del]')->assertSee('حذف هذه الصورة؟')->click('[data-ok]')
        ->assertMissing('[data-photo]')
        ->assertDisabled('[data-confirm-job]')->assertSeeIn('[data-hint]', 'ارفع صورة واحدة على الأقل قبل التأكيد.')
        ->assertNoJavaScriptErrors();
    expect(Media::count())->toBe(0);
});

it('US-056 with no connection W-901 shows, the photos, the ticks and the confirmation stop, and what he wrote stays', function () {
    $task = wh2bTask(1);

    $page = visit(route('wh02', $task, false))->resize(360, 740);
    $page->assertScript(WH2B_OFF, 'false,false,false,false,false');

    $page->script(wh2bOnline(false));
    $page->assertSee('لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.')
        ->assertScript(WH2B_OFF, 'true,true,true,true,true')
        ->assertScript("getComputedStyle(document.querySelector('.ph6 .add')).opacity", '0.5')
        ->assertEnabled('#note');
    $page->script("document.querySelector('#note').value = 'كتبتها بلا اتصال'; document.querySelector('#note').dispatchEvent(new Event('input', { bubbles: true })); true");

    $page->script(wh2bOnline(true));
    $page->assertSee('عاد الاتصال بالإنترنت.')
        ->assertScript(WH2B_OFF, 'false,false,false,false,false')
        ->assertValue('#note', 'كتبتها بلا اتصال')
        ->click('[data-confirm-job]')->click('[data-ok]')->assertPathIs(route('wh01', absolute: false))
        ->assertNoJavaScriptErrors();
    expect($task->fresh())->status->toBe(WarehouseTaskStatus::Ready)->note->toBe('كتبتها بلا اتصال');
});

it('US-056 a photo still on its way holds the confirmation until it is saved', function () {
    $task = wh2bTask(1);

    $page = visit(route('wh02', $task, false))->resize(360, 740);
    $page->script("document.querySelector('.ph-pending').innerHTML = '<div class=\"t\" data-uploading></div>'; true");   // as dania-photos.js shows it
    $page->assertScript("getComputedStyle(document.querySelector('[data-confirm-job]')).opacity", '0.5')
        ->click('[data-confirm-job]')->assertDontSee('تأكيد جاهزية التجهيز؟');

    $page->script("document.querySelector('[data-uploading]').remove(); true");
    $page->click('[data-confirm-job]')->assertSee('تأكيد جاهزية التجهيز؟')->assertNoJavaScriptErrors();
});

it('US-056 a task in the day panel of the calendar (CAL-02) opens WH-02', function () {
    $task = wh2bTask();
    Booking::whereKey($task->booking_id)->update(['status' => 'confirmed', 'event_date' => now()->toDateString(), 'starts_at' => now()->setTime(23, 45)]);

    visit(route('cal01', absolute: false))->resize(360, 740)
        ->click('.cal-cell.today')->assertVisible('.cal-task')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("document.querySelector('.cal-task').getBoundingClientRect().height >= 44", true)
        // the whole card is under the finger, not under the menu at the bottom
        ->assertScript("(() => { const r = document.querySelector('.cal-task').getBoundingClientRect(); return [[r.left + 8, r.top + 8], [r.right - 8, r.bottom - 8]].every(([x, y]) => document.elementFromPoint(x, y)?.closest('.cal-task')); })()", true)
        ->click('.cal-task')->assertPathIs(route('wh02', $task, false))->assertSee('صور التجهيز')
        ->assertNoJavaScriptErrors();
});

it('US-056 the day panel stands over the bottom menu for the staff too: «+ حجز في هذا اليوم» is under the finger', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());

    visit(route('cal01', absolute: false))->resize(360, 740)
        ->click('.cal-cell.today')->assertVisible('[data-add]')
        ->assertScript("(() => { const r = document.querySelector('[data-add]').getBoundingClientRect(); return !!document.elementFromPoint(r.left + r.width / 2, r.bottom - 4)?.closest('[data-add]'); })()", true)
        ->click('[data-close]')->assertMissing('[data-sheet]')
        ->assertNoJavaScriptErrors();
});
