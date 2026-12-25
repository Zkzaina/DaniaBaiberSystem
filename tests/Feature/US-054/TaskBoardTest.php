<?php

/*
 * US-054 · INV-06 مهام المستودع: the prep and return tasks as SA, AD and EM follow them (read only), the one rule of
 * «متأخرة», the photos in BKG-07 «المستودع», and the koshas of «المستودع» in the tasks (US-024 AC-4, moved here).
 */

use App\Enums\LineType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Warehouse\TasksPage;
use App\Messaging\Messenger;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Media;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\ConfirmationEffects;
use App\Support\ManagementCards;
use App\Support\WarehouseTasks;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'المديرة']);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي']);
});

function tkbTask(WarehouseTaskType $type, ?string $due, ?WarehouseTaskStatus $status = null, array $attrs = []): WarehouseTask
{
    $task = WarehouseTask::create($attrs + [
        'booking_id' => $attrs['booking_id'] ?? Booking::factory()->create()->id, 'type' => $type, 'due_at' => $due,
        'status' => $status ?? ($type === WarehouseTaskType::Prep ? WarehouseTaskStatus::New : WarehouseTaskStatus::Awaiting),
    ]);
    $task->update(['number' => $attrs['number'] ?? 'T-'.$task->id]);

    return $task;
}

function tkbPrep(?string $due, ?WarehouseTaskStatus $status = null, array $attrs = []): WarehouseTask
{
    return tkbTask(WarehouseTaskType::Prep, $due, $status, $attrs);
}

function tkbReturn(string $due, ?WarehouseTaskStatus $status = null, array $attrs = []): WarehouseTask
{
    return tkbTask(WarehouseTaskType::Return, $due, $status, $attrs);
}

function tkbPhoto(Model $owner, int $sort = 0, string $ext = 'jpg'): Media
{
    $path = 'p/'.class_basename($owner).'-'.$owner->getKey().'-'.$sort.'.'.$ext;
    Storage::disk('media')->put($path, 'photo');

    return Media::create(['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey(), 'collection' => 'photos', 'path' => $path, 'sort' => $sort, 'uploaded_by' => test()->wh->id]);
}

function tkbPage(?User $as = null, array $query = [])
{
    return Livewire::withQueryParams($query)->actingAs($as ?? test()->em)->test(TasksPage::class);
}

function tkbIds($page): array
{
    return $page->instance()->listRows->pluck('id')->all();
}

function tkbFilter($page, array $draft)
{
    $page->call('openFilters');
    foreach ($draft as $key => $value) {
        $page->set("draft.{$key}", $value);
    }

    return $page->call('applyFilters');
}

/** The words of every button and link of the open details panel. */
function tkbPanelActions($page): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$page->html());
    $x = new DOMXPath($dom);
    $words = [];
    foreach ($x->query('//*[@data-task-panel]//*[self::button or self::a or self::input or self::form]') as $el) {
        $words[] = trim(preg_replace('/\s+/u', ' ', $el->textContent)) ?: $el->getAttribute('aria-label');
    }

    return $words;
}

/* ---------- acceptance criteria ---------- */

it('US-054 AC-1 a return task due yesterday and not confirmed shows under «متأخرة» with its tag', function () {
    $late = tkbReturn('2026-12-24 23:00');
    $today = tkbReturn('2026-12-25 09:00');   // its hour has passed, its day has not
    $done = tkbReturn('2026-12-24 23:00', WarehouseTaskStatus::Returned);

    $page = tkbFilter(tkbPage(), ['late' => true]);

    expect(tkbIds($page))->toBe([$late->id]);
    $page->assertSeeHtml('data-row="'.$late->id.'"')->assertDontSeeHtml('data-row="'.$today->id.'"')->assertDontSeeHtml('data-row="'.$done->id.'"')
        ->assertSeeHtml('data-status="late"')->assertSeeHtmlInOrder([$late->number, 'إرجاع', '24/12/2026 11:00 م', 'بانتظار الإرجاع', 'متأخرة'])
        ->assertSee('متأخرة: نعم');   // the chip of the applied filter
});

it('US-054 AC-2 no confirm button in the details panel, for EM or any other role', function (Role $role) {
    $user = User::factory()->role($role)->create();

    foreach ([tkbPrep('2026-12-25 15:00'), tkbReturn('2026-12-24 23:00')] as $task) {
        $page = tkbPage($user)->call('openTask', $task->id)->assertSeeHtml('data-task-panel="'.$task->id.'"');

        expect(tkbPanelActions($page))->toBe(['إغلاق', 'فتح الحجز', 'إغلاق']);   // «×», the booking, close: nothing else
        $page->assertDontSee('تأكيد الجاهزية')->assertDontSee('تأكيد الإرجاع');
    }
})->with([Role::EM, Role::AD, Role::SA]);

it('US-054 AC-3 a prep task confirmed ready with photos shows «جاهزة» and its photos in BKG-07 «المستودع»', function () {
    $task = tkbPrep('2026-12-26 19:00', WarehouseTaskStatus::Ready, ['confirmed_by' => $this->wh->id, 'confirmed_at' => '2026-12-25 09:15']);
    $second = tkbPhoto($task, 1);
    $first = tkbPhoto($task, 0);
    $other = tkbPhoto(tkbPrep('2026-12-27 10:00'));

    Livewire::withQueryParams(['tab' => 'warehouse'])->actingAs($this->em)->test(BookingPage::class, ['booking' => $task->booking_id])
        ->assertSeeInOrder(['مهمة تجهيز '.$task->number, 'جاهزة', 'أكّدها محمود الزعبي في 25/12/2026 9:15 ص', '2 صور'])
        ->assertSeeHtmlInOrder(['data-photo-strip', 'data-strip-photo="'.$first->id.'"', route('media.show', $first), 'data-strip-photo="'.$second->id.'"', route('media.show', $second)])
        ->assertDontSeeHtml('data-strip-photo="'.$other->id.'"');

    $this->actingAs($this->em)->get(route('media.show', $first))->assertOk();
});

/* ---------- «متأخرة»: one rule ---------- */

it('US-054 «متأخرة»: a prep task from its due day, a return task from the day after, only while waiting', function () {
    $days = ['2026-12-24 23:59', '2026-12-25 00:00', '2026-12-25 23:59', '2026-12-26 00:00'];
    $expected = [
        'prep.new' => [true, true, true, false],
        'return.awaiting' => [true, false, false, false],
    ];

    $late = [];
    foreach (WarehouseTaskType::cases() as $type) {
        foreach (WarehouseTaskStatus::cases() as $status) {
            foreach ($days as $i => $due) {
                $task = tkbTask($type, $due, $status);
                $is = $expected[$type->value.'.'.$status->value][$i] ?? false;
                expect(WarehouseTasks::isLate($task))->toBe($is, "{$type->value} {$status->value} {$due}");
                if ($is) {
                    $late[] = $task->id;
                }
            }
        }
    }

    expect(WarehouseTasks::late(WarehouseTask::query())->orderBy('id')->pluck('id')->all())->toBe($late);
});

it('US-054 «متأخرة» turns at midnight in Amman', function () {
    $prep = tkbPrep('2026-12-26 19:00');
    $return = tkbReturn('2026-12-25 23:00');
    $late = fn () => WarehouseTasks::late(WarehouseTask::query())->orderBy('id')->pluck('id')->all();

    $this->travelTo(CarbonImmutable::parse('2026-12-25 23:59:59', 'Asia/Amman'));
    expect($late())->toBe([])->and(WarehouseTasks::isLate($prep))->toBeFalse()->and(WarehouseTasks::isLate($return))->toBeFalse();

    $this->travelTo(CarbonImmutable::parse('2026-12-26 00:00:00', 'Asia/Amman'));
    expect($late())->toBe([$prep->id, $return->id])->and(WarehouseTasks::isLate($prep))->toBeTrue()->and(WarehouseTasks::isLate($return))->toBeTrue();
});

/* ---------- the list ---------- */

it('US-054 the list: every column of the prototype, the nearest date first, and a click on «الموعد» turns it around', function () {
    $customer = Customer::factory()->create(['name' => 'سارة العلي']);
    $event = Booking::factory()->create(['customer_id' => $customer->id, 'event_type_id' => EventType::factory()->create(['name' => 'عرس'])->id]);
    $rental = Booking::factory()->rental()->create(['customer_id' => null]);

    $later = tkbReturn('2026-12-28 12:00', null, ['booking_id' => $rental->id, 'is_modified' => true]);
    $sooner = tkbPrep('2026-12-26 19:00', WarehouseTaskStatus::Ready, ['booking_id' => $event->id, 'confirmed_by' => $this->wh->id, 'confirmed_at' => '2026-12-25 09:15', 'is_modified' => true]);
    foreach ([[InventoryItem::class, 3], [InventoryItem::class, 1]] as [$class, $qty]) {
        $sooner->items()->create(['item_type' => $class, 'item_id' => $class::factory()->create()->id, 'qty' => $qty]);
    }
    tkbPhoto($sooner);

    $page = tkbPage()
        ->assertSeeInOrder(['رقم المهمة', 'النوع', 'الحجز', 'الموعد', 'عدد الأغراض', 'الحالة', 'الوسم', 'المؤكِّد والوقت', 'عدد الصور'])
        ->assertSeeInOrder([$sooner->number, 'تجهيز', $event->number, 'عرس · سارة العلي', '26/12/2026 7:00 م', 'جاهزة', 'محمود الزعبي', '25/12/2026 9:15 ص',
            $later->number, 'إرجاع', $rental->number, 'تأجير أغراض · بدون عميل', '28/12/2026 12:00 م', 'بانتظار الإرجاع', 'معدّلة'])
        ->assertSee('2 أغراض · 1 صور');   // the card of a phone

    $rows = $page->instance()->listRows;
    expect($rows->pluck('id')->all())->toBe([$sooner->id, $later->id])
        ->and($rows->pluck('items_count')->all())->toBe([2, 0])->and($rows->pluck('photos_count')->all())->toBe([1, 0])
        ->and(WarehouseTasks::tags($rows[0]))->toBe([])           // «معدّلة» goes once the task is confirmed
        ->and(WarehouseTasks::tags($rows[1]))->toBe(['edit']);

    expect(tkbIds($page->call('sortBy', 'due')))->toBe([$later->id, $sooner->id]);
});

it('US-054 the search finds a task by its number and by its booking\'s number', function () {
    $booking = Booking::factory()->create(['number' => 'DB-2026-7312']);
    $a = tkbPrep('2026-12-26 10:00', null, ['booking_id' => $booking->id, 'number' => 'T-8801']);
    $b = tkbReturn('2026-12-27 10:00', null, ['booking_id' => $booking->id, 'number' => 'T-8802']);
    tkbPrep('2026-12-28 10:00', null, ['number' => 'T-9900']);

    expect(tkbIds(tkbPage()->set('search', 't-8802')))->toBe([$b->id])
        ->and(tkbIds(tkbPage()->set('search', '7312')))->toBe([$a->id, $b->id]);
    tkbPage()->set('search', 'لا شيء')->assertSee('لا توجد نتائج مطابقة.')->call('clearSearchAndFilters')->assertSee('T-9900');
});

it('US-054 the filters: type, status and period; an end before its start says E-016', function () {
    $prep = tkbPrep('2026-12-26 00:00');
    $return = tkbReturn('2026-12-27 23:59');
    $held = tkbPrep('2026-12-30 10:00', WarehouseTaskStatus::Suspended);

    expect(tkbIds(tkbFilter(tkbPage(), ['type' => ['return']])))->toBe([$return->id])
        ->and(tkbIds(tkbFilter(tkbPage()->call('clearFilters'), ['st' => ['new', 'suspended']])))->toBe([$prep->id, $held->id])
        ->and(tkbIds(tkbFilter(tkbPage()->call('clearFilters'), ['per' => ['from' => '26/12/2026', 'to' => '27/12/2026']])))->toBe([$prep->id, $return->id])
        ->and(tkbIds(tkbFilter(tkbPage()->call('clearFilters'), ['per' => ['from' => '27/12/2026', 'to' => '']])))->toBe([$return->id, $held->id]);

    tkbFilter(tkbPage()->call('clearFilters'), ['per' => ['from' => '27/12/2026', 'to' => '26/12/2026']])
        ->assertHasErrors('draft.per.to')->assertSee(msg('E-016'));
});

it('US-054 with no task the list says «لا توجد مهام مستودع.»', function () {
    tkbPage()->assertSee('لا توجد مهام مستودع.')->assertDontSee('لا توجد نتائج مطابقة.');
});

it('US-054 the list reads the database the same number of times, however long it is', function () {
    $queries = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        tkbPage();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $add = fn (int $n) => collect(range(1, $n))->each(fn ($i) => tkbPhoto(tkbPrep('2026-12-26 10:00', WarehouseTaskStatus::Ready, [
        'confirmed_by' => User::factory()->role(Role::WH)->create()->id, 'confirmed_at' => now(),
        'booking_id' => Booking::factory()->create(['event_type_id' => EventType::factory()->create()->id])->id,
    ])));

    $add(2);
    $few = $queries();
    $add(8);
    expect($queries())->toBe($few);
});

/* ---------- the details panel ---------- */

it('US-054 a row opens its details: the change, the items with quantities, the photos, the note, who confirmed, and «فتح الحجز»', function () {
    $chairs = InventoryItem::factory()->create(['name' => 'كراسي ذهبية']);
    $thumb = tkbPhoto($chairs);
    $kosha = Kosha::factory()->create(['name' => 'كوشة الياسمين']);
    $open = tkbPrep('2026-12-26 19:00', null, ['is_modified' => true, 'change_summary' => 'تغيّر: كراسي ذهبية من 10 إلى 12']);
    $open->items()->create(['item_type' => InventoryItem::class, 'item_id' => $chairs->id, 'qty' => 12]);
    $open->items()->create(['item_type' => Kosha::class, 'item_id' => $kosha->id, 'qty' => 1]);

    $page = tkbPage()->assertDontSeeHtml('data-task-panel')->call('openTask', $open->id)
        ->assertSeeHtmlInOrder(['data-task-panel="'.$open->id.'"', 'مهمة تجهيز <bdi class="num">'.$open->number, 'جديدة', 'data-status="edit"', 'السبت 26/12/2026 · 7:00 م',
            'data-change', 'تغيّر: كراسي ذهبية من 10 إلى 12', 'data-items', route('media.show', $thumb), 'كراسي ذهبية', '× 12', 'كوشة الياسمين', '× 1',
            'لا توجد صور بعد.', 'ملاحظة المستودع', '—', route('bkg07', ['booking' => $open->booking_id, 'tab' => 'warehouse'])])
        ->assertDontSeeHtml('data-confirmed');
    $page->call('closeTask')->assertDontSeeHtml('data-task-panel');

    $done = tkbReturn('2026-12-24 23:00', WarehouseTaskStatus::Returned, ['is_modified' => true, 'change_summary' => 'تغيّر الموعد', 'note' => 'رجعت كاملة',
        'confirmed_by' => $this->wh->id, 'confirmed_at' => '2026-12-25 00:30']);
    $jpg = tkbPhoto($done);
    $heic = tkbPhoto($done, 1, 'heic');
    $page->call('openTask', $done->id)
        ->assertSeeHtmlInOrder(['مهمة إرجاع <bdi class="num">'.$done->number, 'تم الإرجاع', 'data-strip-photo="'.$jpg->id.'"', '<img src="'.route('media.show', $jpg).'"',
            'data-strip-photo="'.$heic->id.'"', 'HEIC', 'رجعت كاملة', 'أكّدها محمود الزعبي في', '25/12/2026 12:30 ص'])
        ->assertDontSeeHtml('data-change')->assertDontSee('لا توجد صور بعد.');
    expect(tkbPanelActions($page))->toBe(['إغلاق', 'تكبير صورة 1', 'HEIC', 'فتح الحجز', 'إغلاق']);

    $page->call('openTask', 999_999)->assertDispatched('dania-toast', fn (string $e, array $p) => $p['text'] === msg('E-904'))
        ->assertSeeHtml('data-task-panel="'.$done->id.'"');
});

it('US-054 a task with no date says «بلا موعد», comes after every date and is never late', function () {
    $held = tkbPrep(null, WarehouseTaskStatus::Suspended);
    $waiting = tkbPrep(null);
    $dated = tkbPrep('2027-03-01 10:00');

    $page = tkbPage()->assertSeeInOrder([$dated->number, '01/03/2027 10:00 ص', $held->number, 'بلا موعد', 'معلّقة']);
    expect(tkbIds($page))->toBe([$dated->id, $held->id, $waiting->id])
        ->and(WarehouseTasks::isLate($waiting))->toBeFalse()->and(WarehouseTasks::late(WarehouseTask::query())->count())->toBe(0)
        ->and(tkbIds($page->call('sortBy', 'due')))->toBe([$waiting->id, $held->id, $dated->id]);   // the other way round: first, as the prototype

    $page->call('openTask', $held->id)->assertSeeHtmlInOrder(['data-task-panel="'.$held->id.'"', 'معلّقة', 'بلا موعد']);
    Livewire::withQueryParams(['tab' => 'warehouse'])->actingAs($this->em)->test(BookingPage::class, ['booking' => $held->booking_id])->assertSee('الموعد: بلا موعد');
});

/* ---------- «تصدير» ---------- */

it('US-054 «تصدير» gives the filtered tasks in the prototype\'s columns, with its audit line; nothing to export says E-019', function () {
    $booking = Booking::factory()->create(['customer_id' => Customer::factory()->create(['name' => 'سارة العلي'])->id, 'event_type_id' => EventType::factory()->create(['name' => 'عرس'])->id]);
    $late = tkbPrep('2026-12-24 19:00', null, ['booking_id' => $booking->id, 'is_modified' => true]);
    $late->items()->create(['item_type' => Product::class, 'item_id' => Product::factory()->create()->id, 'qty' => 5]);
    $done = tkbReturn('2026-12-24 23:00', WarehouseTaskStatus::Returned, ['booking_id' => $booking->id, 'confirmed_by' => $this->wh->id, 'confirmed_at' => '2026-12-25 00:30']);
    tkbPhoto($done);
    tkbPhoto($done, 1);
    tkbPrep('2027-01-05 10:00');

    $page = tkbFilter(tkbPage(), ['per' => ['from' => '', 'to' => '25/12/2026']])->call('export')->assertFileDownloaded('مهام المستودع_2026-12-25.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
    file_put_contents($path, base64_decode(data_get($page->effects, 'download.content')));
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    unlink($path);

    expect($rows)->toBe([
        ['رقم المهمة', 'النوع', 'رقم الحجز', 'نوع المناسبة', 'العميل', 'الموعد', 'عدد الأغراض', 'الحالة', 'الوسم', 'المؤكِّد', 'وقت التأكيد', 'عدد الصور'],
        [$late->number, 'تجهيز', $booking->number, 'عرس', 'سارة العلي', '24/12/2026 7:00 م', 1, 'جديدة', 'معدّلة، متأخرة', '', '', 0],
        [$done->number, 'إرجاع', $booking->number, 'عرس', 'سارة العلي', '24/12/2026 11:00 م', 0, 'تم الإرجاع', '', 'محمود الزعبي', '25/12/2026 12:30 ص', 2],
    ]);

    $line = AuditLog::query()->where('action', 'export')->sole();
    expect($line->user_id)->toBe($this->em->id)->and($line->changes)->toEqual(['list' => 'مهام المستودع', 'search' => '', 'filters' => ['الفترة: … – 25/12/2026'], 'rows' => 2]);

    tkbPage()->set('search', 'لا شيء')->call('export')->assertNoFileDownloaded();
    expect(AuditLog::query()->where('action', 'export')->count())->toBe(1);
});

/* ---------- who may open it, and from where ---------- */

it('US-054 SA, AD and EM open it from the menu; WH is refused on the page, the panel and «تصدير»; a guest signs in', function () {
    $task = tkbPrep('2026-12-26 19:00');

    $this->get(route('inv06'))->assertRedirect(route('login'));
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('inv06'))->assertOk()->assertSee($task->number)->assertDontSee('قيد البناء');
    }
    $this->actingAs($this->wh)->get(route('inv06'))->assertForbidden()->assertSee(msg('E-903'))->assertDontSee($task->number);
    tkbPage($this->wh)->assertForbidden();

    // the role is checked again on every later request
    foreach (['export' => [], 'openTask' => [$task->id]] as $action => $args) {
        $page = tkbPage($this->em);
        $this->em->forceFill(['role' => Role::WH])->save();
        $page->call($action, ...$args)->assertForbidden();
        $this->em->forceFill(['role' => Role::EM])->save();
    }
});

it('US-054 DSH-01 «أغراض مستحقة للإرجاع» opens the list on «متأخرة», in place of the filters left there', function () {
    $late = tkbReturn('2026-12-24 23:00');
    tkbPrep('2026-12-28 10:00');
    tkbFilter(tkbPage($this->ad)->set('search', 'T-'), ['type' => ['prep']]);

    $url = collect(ManagementCards::for('overdue', null))->first(fn ($v) => is_string($v) && str_starts_with($v, 'http'));
    expect($url)->toBe(route('inv06', ['late' => 1]));

    $page = tkbPage($this->ad, ['late' => 1])->assertSet('search', '')->assertSee('متأخرة: نعم');
    expect(tkbIds($page))->toBe([$late->id]);
});

/* ---------- koshas of «المستودع» (US-024 AC-4) ---------- */

it('US-024 AC-4 (moved to US-054) a kosha located in «المستودع» is in the tasks of its confirmed booking; one at a branch is not', function () {
    $booking = Booking::factory()->create(['starts_at' => '2026-12-28 19:00', 'ends_at' => '2026-12-28 23:00', 'event_date' => '2026-12-28']);
    $inWarehouse = Kosha::factory()->create(['name' => 'كوشة الياسمين']);
    $inBranch = Kosha::factory()->create(['name' => 'كوشة الذهبي', 'location_id' => $this->souq->stockLocation->id]);
    foreach ([$inWarehouse, $inBranch] as $kosha) {
        BookingItem::factory()->ofType(LineType::Kosha)->create(['booking_id' => $booking->id, 'ref_id' => $kosha->id, 'name_snapshot' => $kosha->name, 'qty' => 1]);
    }

    ConfirmationEffects::apply($booking, $this->em);

    $tasks = $booking->warehouseTasks()->with('items')->orderBy('id')->get();
    expect($tasks->pluck('type')->all())->toBe([WarehouseTaskType::Prep, WarehouseTaskType::Return])
        ->and($tasks->map(fn ($t) => $t->items->map(fn ($i) => [$i->item_type, $i->item_id, $i->qty])->all())->all())
        ->toBe([[[Kosha::class, $inWarehouse->id, 1]], [[Kosha::class, $inWarehouse->id, 1]]]);

    tkbPage()->call('openTask', $tasks[0]->id)->assertSee('كوشة الياسمين')->assertDontSee('كوشة الذهبي');
});

/* ---------- N-18 texts ---------- */

it('US-054 the task texts of N-18 are the FSD\'s, ready for the stories that change a task', function () {
    expect(Messenger::text('N-18.task_changed', ['رقم_المهمة' => 'T-505', 'ملخص_التغيير' => 'أُضيف: كرسي ×10']))->toBe('تم تعديل مهمة T-505: أُضيف: كرسي ×10.')
        ->and(Messenger::text('N-18.task_cancelled', ['رقم_المهمة' => 'T-505']))->toBe('أُلغيت مهمة T-505.')
        ->and(Messenger::text('N-18.task_suspended', ['رقم_المهمة' => 'T-505']))->toBe('عُلّقت مهمة T-505 حتى يتحدد موعد جديد.');
});
