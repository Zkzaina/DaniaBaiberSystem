<?php

/*
 * US-054 in a browser: INV-06 on a phone (360 px) shows cards, the details as a sheet and the photo large, where Escape
 * closes one window at a time; on a computer the table, with the details at the side, opened from the keyboard.
 */

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\User;
use App\Models\WarehouseTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    Storage::fake('media');
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي']);
    $this->actingAs(User::factory()->role(Role::EM)->create());
    $this->booking = Booking::factory()->create([
        'customer_id' => Customer::factory()->create(['name' => 'ليان عبد الرحمن أبو الهيجاء'])->id,
        'event_type_id' => EventType::factory()->create(['name' => 'حفل خطوبة'])->id,
    ]);
});

/** A prep task confirmed ready with a photo, and a return task late since yesterday. */
function tkbBoard(): array
{
    $ready = WarehouseTask::create(['number' => 'T-8801', 'booking_id' => test()->booking->id, 'type' => WarehouseTaskType::Prep, 'due_at' => now()->addDay()->setTime(19, 0),
        'status' => WarehouseTaskStatus::Ready, 'confirmed_by' => test()->wh->id, 'confirmed_at' => now(), 'note' => 'كل الأغراض جاهزة عند الباب الخلفي']);
    foreach (['كراسي ذهبية', 'طاولات دائرية', 'ستاند ورد أبيض طويل مع قاعدة خشبية', 'شموع', 'إضاءة', 'مفارش', 'سجاد أحمر', 'مرايا', 'أعمدة'] as $name) {   // more than one screen of a phone
        $ready->items()->create(['item_type' => InventoryItem::class, 'item_id' => InventoryItem::factory()->create(['name' => $name])->id, 'qty' => 120]);
    }
    Storage::disk('media')->put('task/a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    Media::create(['owner_type' => $ready->getMorphClass(), 'owner_id' => $ready->id, 'collection' => WarehouseTask::PHOTOS, 'path' => 'task/a.png', 'sort' => 0, 'uploaded_by' => test()->wh->id]);
    $late = WarehouseTask::create(['number' => 'T-8802', 'booking_id' => test()->booking->id, 'type' => WarehouseTaskType::Return, 'due_at' => now()->subDay()->setTime(23, 0),
        'status' => WarehouseTaskStatus::Awaiting, 'is_modified' => true, 'change_summary' => 'تغيّر الموعد']);

    return [$ready, $late];
}

it('US-054 on a phone: the cards fit, a tap opens the details, the photo opens large, and Escape closes one window at a time', function () {
    [$ready, $late] = tkbBoard();
    $card = '.only-mob [data-card="'.$ready->id.'"]';

    $page = visit(route('inv06', absolute: false))->resize(360, 740);
    $page->assertVisible($card)->assertMissing('[data-row="'.$ready->id.'"]')
        ->assertSeeIn('[data-card="'.$late->id.'"]', 'متأخرة')->assertSeeIn('[data-card="'.$late->id.'"]', 'معدّلة')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click($card)
        ->assertSeeIn('[data-task-panel]', 'كراسي ذهبية')->assertSeeIn('[data-task-panel] [data-items] .row:first-child', '× 120')->assertSeeIn('[data-task-panel]', 'أكّدها محمود الزعبي')
        ->assertScript("(() => { const m = document.querySelector('[data-task-panel] .mdl'); return m.scrollHeight > m.clientHeight && m.scrollTop === 0; })()", true)   // opens at its top
        ->assertScript("(() => { const r = document.querySelector('[data-task-panel] .mdl').getBoundingClientRect(); return r.left >= 0 && r.right <= 360; })()", true)
        ->click('[data-task-panel] [data-strip-photo]')
        ->assertSee('معاينة الصورة')
        ->keys('[data-zoom-window] [data-x]', 'Escape')
        ->assertDontSee('معاينة الصورة')->assertVisible('[data-task-panel]')
        ->keys('[data-task-panel] [data-close]', 'Escape')
        ->assertMissing('[data-task-panel]')
        ->assertScript('document.activeElement.dataset.card', (string) $ready->id)
        ->assertNoJavaScriptErrors();
});

it('US-054 on a computer: the table, Enter on a row opens the details at the side, and «فتح الحجز» opens its «المستودع» with the photos (AC-3)', function () {
    [$ready] = tkbBoard();
    $row = '[data-row="'.$ready->id.'"]';

    $page = visit(route('inv06', absolute: false))->resize(1280, 800);
    $page->assertVisible($row)->assertMissing('[data-card="'.$ready->id.'"]')
        ->assertScript('document.documentElement.scrollWidth <= innerWidth', true)
        ->keys($row, 'Enter')
        ->assertSeeIn('[data-task-panel]', 'مهمة تجهيز')
        ->assertScript("document.querySelector('[data-task-panel] .mdl').getBoundingClientRect().width <= 440", true)
        ->click('[data-task-panel] [data-close]')
        ->assertMissing('[data-task-panel]')
        ->assertScript('document.activeElement.dataset.row', (string) $ready->id)
        ->click($row)
        ->click('[data-task-panel] [data-open-bk]')
        ->assertPathIs(route('bkg07', $this->booking->id, false))
        ->assertSeeIn('[data-warehouse] [data-task="'.$ready->id.'"] [data-task-status="ready"]', 'جاهزة')
        ->assertVisible('[data-warehouse] [data-task="'.$ready->id.'"] [data-strip-photo] img')
        ->assertNoJavaScriptErrors();
});
