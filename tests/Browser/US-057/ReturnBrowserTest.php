<?php

/*
 * US-057 in a browser: WH-03 at 360 px. As in US-056, the photos are already saved with the task (the built-in test server
 * takes no file uploads); uploading is tested in tests/Feature/US-057 and by hand on a phone.
 */

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\AmmanTime;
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

/** The return task of an event $days days from today, 7:00 م to 11:00 م, with three items and $photos photos. */
function wh3bTask(int $days = 0, int $photos = 0): WarehouseTask
{
    $start = now()->addDays($days)->setTime(19, 0);
    $b = Booking::factory()->create(['event_date' => $start->toDateString(), 'starts_at' => $start, 'ends_at' => $start->copy()->setTime(23, 0)]);
    $task = WarehouseTask::create(['booking_id' => $b->id, 'type' => WarehouseTaskType::Return, 'status' => WarehouseTaskStatus::Awaiting, 'due_at' => $b->ends_at]);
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
function wh3bOnline(bool $on): string
{
    return "Object.defineProperty(navigator, 'onLine', { configurable: true, get: () => ".($on ? 'true' : 'false').' }); window.dispatchEvent(new Event(\''.($on ? 'online' : 'offline')."')); true";
}

const WH3B_OFF = "['[data-confirm-job]', '[data-del]', '#photos-camera', '#photos-gallery'].map(s => [...document.querySelectorAll(s)].every(e => e.disabled)).join()";

it('US-057 AC-1 on a phone, an event tomorrow: the start date shows and «تأكيد الإرجاع» stays disabled; everything fits and is big enough for a finger', function () {
    $task = wh3bTask(1, 1);
    $wait = 'يبدأ الإرجاع من '.AmmanTime::date(now()->addDay()).'.';

    $page = visit(route('wh03', $task, false))->resize(360, 740);
    $page->assertSeeIn('[data-wait]', $wait)->assertSeeIn('[data-hint]', $wait)
        ->assertDisabled('[data-confirm-job]')
        ->assertScript(WH3B_OFF, 'true,false,false,false')   // he can already photograph
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("[...document.querySelectorAll('[data-tasks], .ph6 .add, #note, [data-confirm-job]')].map(e => e.getBoundingClientRect()).every(r => r.height >= 44 && r.width >= 44)", true)
        ->assertScript("document.querySelectorAll('.ph6 .add').length", 2)
        ->assertScript("document.querySelectorAll('[data-tick], [type=checkbox]').length", 0)
        // nothing leaves its row, whatever the length of a name
        ->assertScript("[...document.querySelectorAll('.wlist > .row')].every(c => [...c.querySelectorAll('*')].every(e => { const r = e.getBoundingClientRect(), k = c.getBoundingClientRect(); return r.left >= k.left - 1 && r.right <= k.right + 1; }))", true)
        // the bar stands above the menu, and the end of the page can be read over it
        ->assertScript("(() => { window.scrollTo(0, 1e6); const note = document.querySelector('#note-hint').getBoundingClientRect(), bar = document.querySelector('.fbar').getBoundingClientRect(); return note.bottom <= bar.top || note.top >= bar.bottom; })()", true);

    // a connection that went and came back does not open the button before its day
    $page->script(wh3bOnline(false));
    $page->assertScript(WH3B_OFF, 'true,true,true,true');
    $page->script(wh3bOnline(true));
    $page->assertSee('عاد الاتصال بالإنترنت.')->assertScript(WH3B_OFF, 'true,false,false,false')->assertNoJavaScriptErrors();
});

it('US-057 on a phone, «تأكيد الإرجاع» asks first; «تراجع» changes nothing, and «تأكيد» goes back to «مهامي» with the message', function () {
    $task = wh3bTask(0, 2);

    $page = visit(route('wh03', $task, false))->resize(360, 740);
    $page->assertMissing('[data-wait]')->assertScript("document.querySelectorAll('[data-photo] img').length", 2)
        ->click('[data-confirm-job]')->assertSee('تأكيد إرجاع الأغراض؟')
        ->click('تراجع')->assertDontSee('تأكيد إرجاع الأغراض؟')->assertPathIs(route('wh03', $task, false));
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Awaiting);

    $page->type('#note', 'كرسي مكسور')->click('[data-confirm-job]')->click('[data-ok]')
        ->assertPathIs(route('wh01', absolute: false))
        ->assertSeeIn('[data-toast]', 'تم تأكيد الإرجاع.')
        ->click('[data-tab="done"]')->assertVisible('.only-mob [data-task="'.$task->id.'"]')
        ->click('.only-mob [data-task="'.$task->id.'"]')
        ->assertSee('تم الإرجاع — أكّدها محمود الزعبي في')->assertSeeIn('[data-note]', 'كرسي مكسور')
        ->assertMissing('.fbar')->assertScript("document.querySelectorAll('[data-strip-photo]').length", 2)
        ->assertNoJavaScriptErrors();
    expect($task->fresh())->status->toBe(WarehouseTaskStatus::Returned)->note->toBe('كرسي مكسور');
});

it('US-057 with no connection W-901 shows and the photos and the confirmation stop, until it comes back', function () {
    $task = wh3bTask(0, 1);

    $page = visit(route('wh03', $task, false))->resize(360, 740);
    $page->assertScript(WH3B_OFF, 'false,false,false,false');
    $page->script(wh3bOnline(false));
    $page->assertSee('لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.')->assertScript(WH3B_OFF, 'true,true,true,true');

    $page->script(wh3bOnline(true));
    $page->assertScript(WH3B_OFF, 'false,false,false,false')
        ->click('[data-confirm-job]')->click('[data-ok]')->assertPathIs(route('wh01', absolute: false))
        ->assertNoJavaScriptErrors();
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Returned);
});
