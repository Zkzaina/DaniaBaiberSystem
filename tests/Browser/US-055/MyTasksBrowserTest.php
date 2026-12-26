<?php

/*
 * US-055 in a browser: WH-01 at 360 px shows its three tabs and large cards that open the task, and pulling the page down
 * reads the tasks again; on a computer «تحديث» does. The touches are made by the test: a real finger is manual QA.
 */

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\User;
use App\Models\WarehouseTask;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->actingAs(User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي']));
    $this->booking = Booking::factory()->create();
});

function wh1bTask(WarehouseTaskType $type, WarehouseTaskStatus $status, $due, array $attrs = []): WarehouseTask
{
    $task = WarehouseTask::create($attrs + ['booking_id' => test()->booking->id, 'type' => $type, 'status' => $status, 'due_at' => $due]);
    $task->update(['number' => 'T-'.(8800 + $task->id)]);
    foreach (range(1, 3) as $i) {
        $task->items()->create(['item_type' => InventoryItem::class, 'item_id' => InventoryItem::factory()->create()->id, 'qty' => 10 * $i]);
    }

    return $task;
}

/** One finger put down at $from and lifted at $to on an element of the page. */
function wh1bPull(array $from, array $to, string $on = 'main'): string
{
    [$x, $y] = $from;
    [$x2, $y2] = $to;

    return "(() => {
        const target = document.querySelector('{$on}');
        const at = (x, y) => new Touch({ identifier: 1, target, clientX: x, clientY: y });
        const send = (type, t, down) => target.dispatchEvent(new TouchEvent(type, { bubbles: true, touches: down ? [t] : [], changedTouches: [t] }));
        send('touchstart', at({$x}, {$y}), true);
        send('touchend', at({$x2}, {$y2}), false);
        return true;
    })()";
}

it('US-055 on a phone: the tabs and the cards fit, a tap opens the task, and coming back finds the same tab', function () {
    // the widest card, on every day of the week: a late return, changed since
    foreach (range(7, 1) as $i) {
        $late = wh1bTask(WarehouseTaskType::Return, WarehouseTaskStatus::Awaiting, now()->subDays($i)->setTime(23, 45), ['is_modified' => true]);
    }
    wh1bTask(WarehouseTaskType::Prep, WarehouseTaskStatus::New, now()->setTime(19, 0));
    $next = wh1bTask(WarehouseTaskType::Prep, WarehouseTaskStatus::New, now()->addDays(3)->setTime(19, 0));
    $held = wh1bTask(WarehouseTaskType::Return, WarehouseTaskStatus::Suspended, null);
    $card = fn (WarehouseTask $t) => '.only-mob [data-task="'.$t->id.'"]';

    $page = visit(route('wh01', absolute: false))->resize(360, 740);
    $page->assertVisible($card($late))->assertSeeIn($card($late), 'بانتظار الإرجاع')->assertSeeIn($card($late), 'معدّلة')->assertSeeIn($card($late), 'متأخرة')
        ->assertMissing('.only-desk [data-task="'.$late->id.'"]')->assertMissing('[data-refresh]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        // the three tabs show without moving them, and everything to tap is 44 px high or more
        ->assertScript("(() => { const t = document.querySelector('.tabs'); return t.scrollWidth <= t.clientWidth; })()", true)
        ->assertScript("[...document.querySelectorAll('.only-mob [data-task], .tabs button')].every(e => e.getBoundingClientRect().height >= 44)", true)
        // nothing leaves its card, and the date never lies under the status
        ->assertScript("[...document.querySelectorAll('.only-mob [data-task]')].every(c => [...c.querySelectorAll('*')].every(e => { const r = e.getBoundingClientRect(), k = c.getBoundingClientRect(); return r.left >= k.left && r.right <= k.right; }))", true)
        ->assertScript("[...document.querySelectorAll('.only-mob [data-task]')].every(c => { const r = document.createRange(); r.selectNodeContents(c.querySelector('.grow')); return Math.min(...[...r.getClientRects()].map(t => t.left)) - c.querySelector('.col').getBoundingClientRect().right >= 4; })", true)
        ->click('[data-tab="next"]')
        ->assertVisible($card($next))->assertSeeIn($card($held), 'بلا موعد')->assertSeeIn($card($held), 'معلّقة')
        ->assertScript("document.querySelector('[role=tab][aria-selected=true]').dataset.tab", 'next')
        ->click($card($next))
        ->assertPathIs(route('wh02', $next, false))->assertSee('صور التجهيز')
        ->click('[data-back]')
        ->assertPathIs(route('wh01', absolute: false))->assertVisible($card($next))
        ->click($card($held))
        ->assertPathIs(route('wh03', $held, false))->assertSee('المهمة معلّقة حتى يتحدد موعد جديد.')
        ->assertNoJavaScriptErrors();
});

it('US-055 #4 pulling the page down from its top reads the tasks again; a short pull, a swipe, or a pull lower on the page does not', function () {
    foreach (range(1, 12) as $i) {   // more than one screen of a phone
        wh1bTask(WarehouseTaskType::Return, WarehouseTaskStatus::Awaiting, now()->subDays($i));
    }
    $toasts = "document.querySelectorAll('[data-toast]').length";

    $page = visit(route('wh01', absolute: false))->resize(360, 740);
    $page->assertSee('اليوم (12)');
    $new = wh1bTask(WarehouseTaskType::Prep, WarehouseTaskStatus::New, now()->subDays(20));

    $page->assertScript(wh1bPull([180, 200], [180, 260]), true)            // 60 px only
        ->assertScript(wh1bPull([60, 200], [300, 290]), true)             // to the side
        ->assertScript('(() => { window.scrollTo(0, 300); return window.scrollY > 0; })()', true)
        ->assertScript(wh1bPull([180, 200], [180, 400]), true)            // the page is not at its top
        ->assertScript('new Promise(done => setTimeout(() => done('.$toasts.'), 600))', 0)
        ->assertSee('اليوم (12)')
        ->assertScript('(() => { window.scrollTo(0, 0); return window.scrollY; })()', 0)
        ->assertScript(wh1bPull([180, 200], [190, 300]), true)
        ->assertSee('تم التحديث.')->assertSee('اليوم (13)')
        ->assertVisible('.only-mob [data-task="'.$new->id.'"]')
        ->assertNoJavaScriptErrors();
});

it('US-055 #4 on a computer the cards stand side by side, and «تحديث» reads the tasks again', function () {
    $tasks = [wh1bTask(WarehouseTaskType::Return, WarehouseTaskStatus::Awaiting, now()->subDays(2)), wh1bTask(WarehouseTaskType::Return, WarehouseTaskStatus::Awaiting, now()->subDay())];
    $card = fn (WarehouseTask $t) => '.only-desk [data-task="'.$t->id.'"]';

    $page = visit(route('wh01', absolute: false))->resize(1280, 800);
    $page->assertVisible($card($tasks[0]))->assertVisible('[data-refresh]')
        ->assertScript('document.documentElement.scrollWidth <= innerWidth', true)
        ->assertScript("document.querySelector('{$card($tasks[0])}').getBoundingClientRect().top === document.querySelector('{$card($tasks[1])}').getBoundingClientRect().top", true);
    $new = wh1bTask(WarehouseTaskType::Prep, WarehouseTaskStatus::New, now()->setTime(12, 0));

    $page->click('[data-refresh]')->assertSee('تم التحديث.')->assertVisible($card($new))->assertSee('اليوم (3)')
        ->assertNoJavaScriptErrors();
});
