<?php

/*
 * US-055 · WH-01 مهامي: the warehouse keeper's prep and return tasks, with nothing about the customer or money (BR-004).
 * AC-1: a prep task is due the day before the event (team decision 6), so the task of a booking tomorrow is due today and
 * shows under «اليوم», and that of a booking in two days under «القادمة» (Leen, 25-12-2026).
 * Manual QA: pulling the page down on a real phone (WH-01 #4). The gesture is tested in a browser with made touches.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Auth\SignInPage;
use App\Livewire\Warehouse\MyTasksPage;
use App\Livewire\Warehouse\PrepPage;
use App\Livewire\Warehouse\ReturnPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\Message;
use App\Models\Notification;
use App\Models\StockLocation;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\PaymentRecorder;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', 'Asia/Amman'));   // a Friday
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي']);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
});

/* ---------- helpers ---------- */

function wh1Task(WarehouseTaskType $type, ?string $due, ?WarehouseTaskStatus $status = null, array $attrs = []): WarehouseTask
{
    static $booking = [];
    $booking = [test()->souq->id => $booking[test()->souq->id] ?? Booking::factory()->create()->id];   // one booking per test is enough
    $task = WarehouseTask::create($attrs + [
        'booking_id' => current($booking), 'type' => $type, 'due_at' => $due,
        'status' => $status ?? ($type === WarehouseTaskType::Prep ? WarehouseTaskStatus::New : WarehouseTaskStatus::Awaiting),
    ]);
    $task->update(['number' => 'T-'.$task->id]);

    return $task;
}

function wh1Prep(?string $due, ?WarehouseTaskStatus $status = null, array $attrs = []): WarehouseTask
{
    return wh1Task(WarehouseTaskType::Prep, $due, $status, $attrs);
}

function wh1Return(?string $due, ?WarehouseTaskStatus $status = null, array $attrs = []): WarehouseTask
{
    return wh1Task(WarehouseTaskType::Return, $due, $status, $attrs);
}

function wh1Page(string $tab = 'today', ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->wh)->test(MyTasksPage::class)->call('show', $tab);
}

/** The ids of the cards, in order: the computer's page of cards, or the phone's. */
function wh1Cards($page, string $where = '.only-desk'): array
{
    $cards = HTMLDocument::createFromString($page->html(), LIBXML_NOERROR)->querySelectorAll($where.' [data-task]');

    return array_map(fn ($card) => (int) $card->getAttribute('data-task'), iterator_to_array($cards));
}

/** The words of one card, as they are read. */
function wh1Card($page, WarehouseTask $task): string
{
    $card = HTMLDocument::createFromString($page->html(), LIBXML_NOERROR)->querySelector('.only-desk [data-task="'.$task->id.'"]');

    return trim(preg_replace('/\s+/u', ' ', $card?->textContent ?? ''));
}

/** The numbers beside the tabs, as they show. */
function wh1Counts($page): array
{
    $tabs = HTMLDocument::createFromString($page->html(), LIBXML_NOERROR)->querySelectorAll('[role="tab"]');

    return array_map(fn ($tab) => trim($tab->textContent), iterator_to_array($tabs));
}

/** A booking confirmed by its first payment, with three items of the warehouse and one of the Souq branch. */
function wh1Confirmed(string $day): Booking
{
    $customer = Customer::firstWhere('phone', '962795554433') ?? Customer::factory()->create(['name' => 'سارة العمري', 'phone' => '962795554433', 'whatsapp' => '962796665544']);
    $b = Booking::factory()->create([
        'number' => 'DB-2026-9'.fake()->unique()->numberBetween(100, 999), 'status' => BookingStatus::Draft, 'branch_id' => test()->souq->id,
        'customer_id' => $customer->id, 'event_type_id' => (EventType::firstWhere('name', 'حفل حناء') ?? EventType::factory()->create(['name' => 'حفل حناء']))->id,
        'event_date' => $day, 'starts_at' => $day.' 19:00', 'ends_at' => $day.' 23:00', 'venue' => 'قاعة الياسمين',
        'final_price_fils' => 713_459, 'paid_fils' => 0, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    $line = fn (array $item, int $qty) => BookingItem::factory()->ofType(LineType::InventoryItem)->create([
        'booking_id' => $b->id, 'ref_id' => InventoryItem::factory()->create($item)->id, 'name_snapshot' => $item['name'], 'qty' => $qty, 'unit_price_fils' => 27_815,
    ]);
    $line(['name' => 'كراسي ذهبية'], 80);
    $line(['name' => 'ستاند ورد'], 2);
    $line(['name' => 'شموع'], 30);
    $line(['name' => 'سجاد أحمر', 'location_id' => StockLocation::query()->where('branch_id', test()->souq->id)->sole()->id], 1);
    PaymentRecorder::record($b->id, [
        'amount' => 152_361, 'method' => PaymentMethod::Cash, 'branch_id' => $b->branch_id, 'paid_at' => CarbonImmutable::now('Asia/Amman'),
        'received_by' => test()->em->id, 'reference_no' => null, 'note' => null,
    ], test()->em);

    return $b->refresh();
}

/* ---------- acceptance criteria ---------- */

it('US-055 AC-1 the prep task of a confirmed booking shows its 3 warehouse items only, under «القادمة» until the day it is due', function () {
    $later = WarehouseTask::where('booking_id', wh1Confirmed('2026-12-27')->id)->where('type', WarehouseTaskType::Prep)->sole();
    $tomorrow = WarehouseTask::where('booking_id', wh1Confirmed('2026-12-26')->id)->where('type', WarehouseTaskType::Prep)->sole();

    $next = wh1Page('next');
    expect(wh1Cards($next))->toContain($later->id)->not->toContain($tomorrow->id)
        ->and(wh1Card($next, $later))->toBe("تجهيز {$later->number} السبت 26/12/2026 · 7:00 م 3 أغراض جديدة");

    // due the day before the event (team decision 6): today, for a booking tomorrow
    $today = wh1Page('today');
    expect(wh1Cards($today))->toBe([$tomorrow->id])
        ->and(wh1Card($today, $tomorrow))->toBe("تجهيز {$tomorrow->number} الجمعة 25/12/2026 · 7:00 م 3 أغراض جديدة متأخرة");
});

it('US-055 AC-2 nothing the server sends to WH holds the customer, a phone, the booking number, the venue or a price', function () {
    $b = wh1Confirmed('2026-12-26');
    $secrets = [
        'سارة', 'العمري', '962795554433', '079 555 4433', '0795554433', '962796665544', $b->number, 'قاعة الياسمين', 'حفل حناء', 'ريم',
        '713459', '713.459', '27815', '27.815', '152361', '152.361', '561098', '561.098',
    ];
    $tasks = WarehouseTask::where('booking_id', $b->id)->pluck('id', 'type');
    $clean = function (string $sent) use ($secrets) {
        expect(mb_strlen($sent))->toBeGreaterThan(500);
        foreach ($secrets as $secret) {
            expect($sent)->not->toContain($secret);
        }
    };

    $this->actingAs($this->wh);
    foreach (array_keys(MyTasksPage::TABS) as $tab) {
        // the whole page: the header with its notices, the Livewire snapshot and the cards
        session()->put('wh01', ['tab' => $tab, 'day' => '2026-12-25']);
        $clean($this->get(route('wh01'))->assertOk()->assertSee('مهامي')->getContent());
    }
    $clean($this->get(route('wh02', $tasks[WarehouseTaskType::Prep->value]))->assertOk()->getContent());
    $clean($this->get(route('wh03', $tasks[WarehouseTaskType::Return->value]))->assertOk()->getContent());

    // every answer to a Livewire request: the snapshot, the effects and the new HTML
    $answer = fn ($page) => $clean(json_encode([$page->snapshot, $page->effects], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).$page->html());
    $page = wh1Page();
    foreach ([['show', 'next'], ['show', 'done'], ['show', 'today'], ['refresh'], ['loadMore'], ['gotoPage', 2]] as $call) {
        $answer($page->call(...$call));
    }

    // WH-02 (US-056) and WH-03 (US-057): opened, then every write of them, up to the confirmation that reads the booking
    foreach ([[WarehouseTaskType::Prep, PrepPage::class, 'wh02', 'جاهزة — أكّدها'], [WarehouseTaskType::Return, ReturnPage::class, 'wh03', 'تم الإرجاع — أكّدها']] as [$type, $screen, $route, $done]) {
        $task = WarehouseTask::find($tasks[$type->value]);
        $page = Livewire::test($screen, ['task' => (string) $task->id]);
        $answer($page);
        $answer($page->call('confirm'));   // refused: no photo yet
        if ($type === WarehouseTaskType::Prep) {
            $answer($page->call('tick', $task->items()->first()->id, true));
        }
        $answer($page->set('note', 'ملاحظة المستودع'));
        foreach (['a.jpg', 'b.jpg'] as $name) {
            $answer($page->set('photoUpload', UploadedFile::fake()->image($name))->call('addPhoto', 'photos', 10));
        }
        $answer($page->call('removePhoto', 'photos', 0));
        if ($type === WarehouseTaskType::Return) {
            $answer($page->call('confirm'));   // refused: not before the day of the event
            $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00', 'Asia/Amman'));
        }
        $page->call('confirm')->assertRedirect(route('wh01'));
        $left = json_encode([$page->snapshot, $page->effects, session()->all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach ($secrets as $secret) {
            expect($left)->not->toContain($secret);
        }
        $clean($this->get(route($route, $task))->assertOk()->assertSee($done)->getContent());
    }
});

it('US-055 AC-2 the page never reads the bookings, the customers or a price', function () {
    wh1Confirmed('2026-12-26');
    DB::enableQueryLog();
    wh1Page('next')->call('show', 'today')->call('refresh');
    $tables = collect(DB::getQueryLog())->pluck('query')->implode("\n");

    expect($tables)->toContain('warehouse_tasks')
        ->not->toContain('`bookings`')->not->toContain('booking_id')->not->toContain('customers')->not->toContain('fils');
});

it('US-055 AC-3 WH signs in and the home screen is WH-01, open on «اليوم»', function () {
    $keeper = User::factory()->role(Role::WH)->create(['phone' => '962791234567']);
    $task = wh1Prep('2026-12-25 15:00');

    Livewire::test(SignInPage::class)->set('phone', '0791234567')->set('password', UserFactory::PASSWORD)->call('login')
        ->assertHasNoErrors()->assertRedirect(route('wh01'));
    $this->assertAuthenticatedAs($keeper);

    $this->get('/')->assertRedirect(route('wh01'));
    $this->get(route('wh01'))->assertOk()->assertDontSee('قيد البناء')
        ->assertSeeInOrder(['<h2>مهامي</h2>', 'aria-selected="true"', 'اليوم', 'القادمة', 'المنجزة', 'data-task="'.$task->id.'"'], false);
});

/* ---------- the tabs ---------- */

it('US-055 «اليوم» holds what is due today and the late, «القادمة» the later and the held, «المنجزة» the last 30 days', function () {
    [$new, $ready, $awaiting, $returned, $held, $cancelled] = [WarehouseTaskStatus::New, WarehouseTaskStatus::Ready, WarehouseTaskStatus::Awaiting,
        WarehouseTaskStatus::Returned, WarehouseTaskStatus::Suspended, WarehouseTaskStatus::Cancelled];
    $done = fn (string $at) => ['confirmed_by' => test()->wh->id, 'confirmed_at' => $at];
    $tasks = [
        'today' => [
            wh1Prep('2026-12-20 19:00', $new), wh1Prep('2026-12-25 00:00', $new), wh1Prep('2026-12-25 23:59', $new),
            wh1Return('2026-12-24 23:00', $awaiting), wh1Return('2026-12-25 09:00', $awaiting), wh1Return('2026-12-25 23:59', $awaiting),
        ],
        'next' => [
            wh1Prep('2026-12-26 00:00', $new), wh1Return('2027-03-01 23:00', $awaiting), wh1Prep(null, $new),
            wh1Prep(null, $held), wh1Return('2026-12-25 23:00', $held), wh1Prep('2026-12-10 19:00', $held),
        ],
        'done' => [
            wh1Prep('2026-12-25 19:00', $ready, $done('2026-12-25 09:00')), wh1Prep('2027-01-20 19:00', $ready, $done('2026-12-24 09:00')),
            wh1Return('2026-10-01 23:00', $returned, $done('2026-11-25 00:00')),
        ],
        'nowhere' => [
            wh1Return('2026-10-01 23:00', $returned, $done('2026-11-24 23:59')),
            wh1Prep('2026-12-25 19:00', $cancelled), wh1Return('2026-12-28 23:00', $cancelled), wh1Prep(null, $cancelled),
        ],
    ];
    $ids = fn (string $tab) => collect($tasks[$tab])->pluck('id')->sort()->values()->all();

    foreach (array_keys(MyTasksPage::TABS) as $tab) {
        $page = wh1Page($tab);
        expect(collect(wh1Cards($page))->sort()->values()->all())->toBe($ids($tab))
            ->and(wh1Counts($page))->toBe(['اليوم (6)', 'القادمة (6)', 'المنجزة (3)']);
    }
});

it('US-055 a task moves from «القادمة» to «اليوم» at midnight in Amman, and the tab he left opens again on the same day only', function () {
    $task = wh1Return('2026-12-26 23:00');
    $open = fn () => HTMLDocument::createFromString(test()->actingAs(test()->wh)->get(route('wh01'))->getContent(), LIBXML_NOERROR)
        ->querySelector('[role="tab"][aria-selected="true"]')->getAttribute('data-tab');
    $this->actingAs($this->wh)->get(route('wh01'));   // his session starts

    wh1Page('next');
    expect($open())->toBe('next');

    $this->travelTo(CarbonImmutable::parse('2026-12-25 23:59:59', 'Asia/Amman'));
    expect($open())->toBe('next')->and(wh1Cards(wh1Page('next')))->toBe([$task->id])->and(wh1Cards(wh1Page('today')))->toBe([]);

    wh1Page('next');
    $this->travelTo(CarbonImmutable::parse('2026-12-26 00:00:00', 'Asia/Amman'));
    expect($open())->toBe('today')->and(wh1Cards(wh1Page('today')))->toBe([$task->id])->and(wh1Cards(wh1Page('next')))->toBe([]);
});

it('US-055 the late come first, then by date; «بلا موعد» is last under «القادمة»; the last confirmed is first under «المنجزة»', function () {
    // the prep tasks of today are late from its morning, a return task from the day after (US-054)
    $noon = wh1Return('2026-12-25 12:00');
    $evening = wh1Prep('2026-12-25 19:00');
    $morning = wh1Prep('2026-12-25 09:00');
    $old = wh1Return('2026-12-23 23:00');
    expect(wh1Cards(wh1Page('today')))->toBe([$old->id, $morning->id, $evening->id, $noon->id]);

    $undated = wh1Prep(null, WarehouseTaskStatus::Suspended);
    $far = wh1Return('2027-02-01 23:00');
    $near = wh1Prep('2026-12-26 19:00');
    $page = wh1Page('next');
    expect(wh1Cards($page))->toBe([$near->id, $far->id, $undated->id])
        ->and(wh1Card($page, $undated))->toBe("تجهيز {$undated->number} بلا موعد 0 أغراض معلّقة");

    $first = wh1Prep('2026-12-26 19:00', WarehouseTaskStatus::Ready, ['confirmed_at' => '2026-12-24 08:00']);
    $last = wh1Return('2026-12-20 23:00', WarehouseTaskStatus::Returned, ['confirmed_at' => '2026-12-25 08:00']);
    $page = wh1Page('done');
    expect(wh1Cards($page))->toBe([$last->id, $first->id])
        ->and(wh1Card($page, $last))->toBe("إرجاع {$last->number} الأحد 20/12/2026 · 11:00 م 0 أغراض تم الإرجاع");
});

it('US-055 a card holds the number, the type, the date, the items, the status and the tags only, and opens WH-02 or WH-03', function () {
    $prep = wh1Prep('2026-12-24 19:30', null, ['is_modified' => true, 'change_summary' => 'أُضيف: كرسي ×10', 'note' => 'عند الباب الخلفي']);
    foreach (['كراسي', 'طاولات'] as $name) {
        $prep->items()->create(['item_type' => InventoryItem::class, 'item_id' => InventoryItem::factory()->create(['name' => $name])->id, 'qty' => 12]);
    }
    Media::create(['owner_type' => $prep->getMorphClass(), 'owner_id' => $prep->id, 'collection' => WarehouseTask::PHOTOS, 'path' => 'p/a.jpg', 'sort' => 0, 'uploaded_by' => $this->wh->id]);
    $return = wh1Return('2026-12-25 23:00');

    $page = wh1Page();
    expect(wh1Card($page, $prep))->toBe("تجهيز {$prep->number} الخميس 24/12/2026 · 7:30 م 2 أغراض جديدة معدّلة متأخرة")
        ->and(wh1Card($page, $return))->toBe("إرجاع {$return->number} الجمعة 25/12/2026 · 11:00 م 0 أغراض بانتظار الإرجاع");
    $page->assertSeeHtml('href="'.route('wh02', $prep).'"')->assertSeeHtml('href="'.route('wh03', $return).'"')
        ->assertDontSee('أُضيف: كرسي')->assertDontSee('عند الباب الخلفي')->assertDontSee('كراسي');
});

it('US-055 each tab says so when it has no tasks, and has no search, filters or export', function () {
    foreach (['today' => 'لا توجد مهام اليوم.', 'next' => 'لا توجد مهام قادمة.', 'done' => 'لا توجد مهام منجزة في آخر 30 يوماً.'] as $tab => $text) {
        wh1Page($tab)->assertSee($text)->assertSeeHtml('data-state="empty"')
            ->assertDontSeeHtml('data-q')->assertDontSeeHtml('data-filters')->assertDontSee('نتيجة')->assertDontSee('تصدير');
    }
    wh1Prep('2026-12-25 19:00');
    wh1Page()->assertDontSeeHtml('data-state="empty"')->assertDontSee('نتيجة')->call('export')->assertForbidden();
});

it('US-055 a long tab: 25 cards a page on a computer, «تحميل المزيد» on a phone, and another tab starts from its first card (CMP-03)', function () {
    $ids = collect(range(1, 27))->map(fn (int $i) => wh1Return(CarbonImmutable::parse('2026-12-26 08:00')->addHours($i)->toDateTimeString())->id)->all();
    wh1Return('2026-12-25 23:00');

    $page = wh1Page('next');
    expect(wh1Cards($page))->toBe(array_slice($ids, 0, 25))->and(wh1Cards($page, '.only-mob'))->toBe(array_slice($ids, 0, 25));

    $page->call('gotoPage', 2);
    expect(wh1Cards($page))->toBe(array_slice($ids, 25));

    $page->assertSeeHtml('data-more')->call('loadMore')->assertDontSeeHtml('data-more');
    expect(wh1Cards($page, '.only-mob'))->toBe($ids);

    $page->call('show', 'today')->call('show', 'next')->assertSeeHtml('data-more');
    expect(wh1Cards($page))->toBe(array_slice($ids, 0, 25))->and(wh1Cards($page, '.only-mob'))->toBe(array_slice($ids, 0, 25));

    $page->set('perPage', 50);
    expect(wh1Cards($page))->toBe($ids);
});

it('US-055 #4 «تحديث» shows the tasks as they are now, with «تم التحديث.»', function () {
    $page = wh1Page();
    $task = wh1Prep('2026-12-25 19:00');

    $page->call('refresh')->assertDispatched('dania-toast', text: 'تم التحديث.', kind: 's');
    expect(wh1Cards($page))->toBe([$task->id])->and(wh1Counts($page)[0])->toBe('اليوم (1)');
});

/* ---------- roles and addresses ---------- */

it('US-055 WH and SA open WH-01, WH-02 and WH-03; AD, EM and a visitor do not, on any request', function () {
    $prep = wh1Prep('2026-12-25 19:00');
    $return = wh1Return('2026-12-25 23:00');
    $urls = [route('wh01'), route('wh02', $prep), route('wh03', $return)];

    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
    foreach ([[Role::WH, 200], [Role::SA, 200], [Role::AD, 403], [Role::EM, 403]] as [$role, $status]) {
        foreach ($urls as $url) {
            $res = $this->actingAs(User::factory()->role($role)->create())->get($url)->assertStatus($status);
            $status === 403 && $res->assertSee('ليس لديك صلاحية لفتح هذه الصفحة.');
        }
    }

    // a page left open by someone whose role has changed since
    foreach ([['show', 'next'], ['refresh'], ['loadMore'], ['export']] as $call) {
        $this->wh->forceFill(['role' => Role::WH])->save();
        $page = wh1Page();
        $this->wh->forceFill(['role' => Role::EM])->save();
        $page->call(...$call)->assertForbidden();
    }
});

it('US-055 a task that is not there, or is of the other type, says E-904; a cancelled one still opens', function () {
    $prep = wh1Prep('2026-12-25 19:00', WarehouseTaskStatus::Cancelled);
    $return = wh1Return('2026-12-25 23:00', WarehouseTaskStatus::Cancelled);
    $this->actingAs($this->wh);

    $this->get(route('wh02', $prep))->assertOk()->assertSee('أُلغيت هذه المهمة.');   // WH-02 (US-056)
    $this->get(route('wh03', $return))->assertOk()->assertSee('أُلغيت هذه المهمة.');   // WH-03 (US-057)
    foreach ([route('wh02', $return), route('wh03', $prep), route('wh02', 999_999), '/warehouse/prep/'.str_repeat('9', 18)] as $url) {
        $this->get($url)->assertNotFound()->assertSee('هذا السجل غير موجود أو تم حذفه.');
    }
    $this->get('/warehouse/prep/'.str_repeat('9', 25))->assertNotFound();
    $this->get('/warehouse/prep/abc')->assertNotFound();
});

/* ---------- what it costs and what it leaves ---------- */

it('US-055 a longer list needs no more database reads, and opening it writes nothing', function () {
    $add = function (int $n) {
        foreach (range(1, $n) as $i) {
            $t = wh1Prep('2026-12-25 '.(8 + $i).':00');
            $t->items()->create(['item_type' => InventoryItem::class, 'item_id' => InventoryItem::factory()->create()->id, 'qty' => 1]);
        }
    };
    $queries = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        wh1Page();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $add(2);
    $few = $queries();
    $add(8);
    $lines = [AuditLog::count(), Message::count(), Notification::count()];
    expect($queries())->toBe($few)
        ->and([AuditLog::count(), Message::count(), Notification::count()])->toBe($lines);
});
