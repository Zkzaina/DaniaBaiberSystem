<?php

/*
 * US-056 · What a change of a booking does to its warehouse tasks (App\Support\WarehouseTaskChanges; BR-064, A-74).
 * AC-3 as the review change says: the booking's warehouse items are changed and the service is called, because the lines of a
 * confirmed booking are read only in BKG-03 (US-087a). A new date goes through its real screens, BKG-03 and BKG-13.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\PostponeWindow;
use App\Livewire\Warehouse\PrepPage;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Media;
use App\Models\Notification;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\ConfirmationEffects;
use App\Support\Photos;
use App\Support\WarehouseConfirmations;
use App\Support\WarehouseTaskChanges;
use App\Support\WarehouseTasks;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-20 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي']);
    $this->wh2 = User::factory()->role(Role::WH)->create(['name' => 'سامر']);
    User::factory()->role(Role::WH)->create(['is_active' => false]);
});

/* ---------- helpers ---------- */

/** A confirmed event for 26/12/2026, 19:00–23:00, whose items (name => quantity) are in «المستودع», with its two tasks. */
function tchBooking(array $items = ['ستاند' => 2, 'شموع' => 30], array $attrs = []): Booking
{
    $b = Booking::factory()->event()->create($attrs + [
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => EventType::factory()->create()->id,
        'customer_id' => Customer::factory()->create(['phone' => '962795550001'])->id, 'event_date' => '2026-12-26', 'starts_at' => '2026-12-26 19:00',
        'ends_at' => '2026-12-26 23:00', 'venue' => 'قاعة الياسمين', 'final_price_fils' => 600_000, 'paid_fils' => 100_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    foreach ($items as $name => $qty) {
        tchLine($b, $name, $qty);
    }
    ConfirmationEffects::warehouseTasks($b, $b->items()->get(), notify: false);

    return $b;
}

/** A line of the booking for an item of «المستودع». */
function tchLine(Booking $b, string $name, int $qty): BookingItem
{
    $item = InventoryItem::firstWhere('name', $name) ?? InventoryItem::factory()->create(['name' => $name, 'quantity' => 100]);

    return BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => $item->id, 'name_snapshot' => $name, 'qty' => $qty]);
}

/** @return array{0: WarehouseTask, 1: WarehouseTask} the prep and the return task, as they are now */
function tchTasks(Booking $b): array
{
    $of = fn (WarehouseTaskType $type) => WarehouseTask::where('booking_id', $b->id)->where('type', $type)->latest('id')->first();

    return [$of(WarehouseTaskType::Prep), $of(WarehouseTaskType::Return)];
}

/** The keeper confirms the prep task, with a photo. */
function tchReady(Booking $b): WarehouseTask
{
    [$prep] = tchTasks($b);
    Photos::store(UploadedFile::fake()->image('a.jpg', 40, 30), $prep, WarehouseTask::PHOTOS, 0, test()->wh->id);
    Livewire::actingAs(test()->wh)->test(PrepPage::class, ['task' => (string) $prep->id])->call('confirm')->assertRedirect(route('wh01'));
    expect($prep->fresh()->status)->toBe(WarehouseTaskStatus::Ready);

    return $prep->fresh();
}

/** What a save of the booking's lines does: the service in the same transaction, the notices after it. */
function tchSave(Booking $b): array
{
    $changes = DB::transaction(fn () => WarehouseTaskChanges::itemsChanged($b->fresh()));
    WarehouseTaskChanges::notify($changes);

    return $changes;
}

/** The N-18 texts of one user, in order. */
function tchTexts(User $user): array
{
    return Notification::where('code', 'N-18')->where('user_id', $user->id)->orderBy('id')->pluck('text')->all();
}

/** The items of a task: «name × quantity», ticked or not. */
function tchItems(WarehouseTask $task): array
{
    return $task->items()->with('item')->orderBy('id')->get()->map(fn ($i) => $i->item->name.' '.$i->qty.($i->checked ? ' ✓' : ''))->all();
}

/* ---------- the criterion ---------- */

it('US-056 AC-3 a warehouse item added to the booking of a «جاهزة» task: it is «جديدة» again with «معدّلة», and every keeper receives N-18', function () {
    $b = tchBooking();
    $prep = tchReady($b);

    tchLine($b, 'كرسي', 10);
    tchSave($b);

    [$prep, $return] = tchTasks($b);
    expect($prep->status)->toBe(WarehouseTaskStatus::New)
        ->and(WarehouseTasks::tags($prep))->toContain('edit')
        ->and($prep->change_summary)->toBe('أُضيف: كرسي ×10')
        ->and($prep->confirmed_by)->toBeNull()->and($prep->confirmed_at)->toBeNull()
        ->and(tchItems($prep))->toBe(['ستاند 2', 'شموع 30', 'كرسي 10'])
        ->and(Media::of($prep, WarehouseTask::PHOTOS)->count())->toBe(1);   // his photos stay

    // what goes out comes back
    expect($return->status)->toBe(WarehouseTaskStatus::Awaiting)->and($return->is_modified)->toBeTrue()->and(tchItems($return))->toBe(['ستاند 2', 'شموع 30', 'كرسي 10']);

    foreach ([$this->wh, $this->wh2] as $keeper) {
        expect(tchTexts($keeper))->toBe(["تم تعديل مهمة {$prep->number}: أُضيف: كرسي ×10.", "تم تعديل مهمة {$return->number}: أُضيف: كرسي ×10."]);
    }
    $n18 = Notification::where('code', 'N-18')->get();
    expect($n18)->toHaveCount(4)   // nobody else, and not the keeper who left
        ->and($n18->pluck('link')->unique()->values()->all())->toBe([route('wh02', $prep), route('wh03', $return)]);

    // WH-02 shows it, and he can confirm again
    Livewire::actingAs($this->wh)->test(PrepPage::class, ['task' => (string) $prep->id])
        ->assertSee('جديدة')->assertSee('معدّلة')->assertSeeInOrder(['تعديل على المهمة:', 'أُضيف: كرسي ×10', 'كرسي'])
        ->call('confirm')->assertRedirect(route('wh01'));
    expect($prep->fresh()->status)->toBe(WarehouseTaskStatus::Ready)->and(Notification::where('code', 'N-14')->count())->toBe(2);
});

/* ---------- the items ---------- */

it('US-056 an added, a changed and a removed item are told in words, and only the rows that stayed the same keep «جُهّز»', function () {
    $b = tchBooking(['ستاند' => 2, 'شموع' => 30, 'سجادة' => 1]);
    [$prep] = tchTasks($b);
    $prep->items()->update(['checked' => true]);

    tchLine($b, 'كرسي', 10);
    tchLine($b, 'طاولة', 4);
    $b->items()->where('name_snapshot', 'ستاند')->first()->update(['qty' => 3]);
    $b->items()->where('name_snapshot', 'شموع')->first()->delete();
    tchSave($b);

    [$prep] = tchTasks($b);
    expect($prep->change_summary)->toBe('أُضيف: كرسي ×10، طاولة ×4 · تغيّر: ستاند من 2 إلى 3 · حُذف: شموع ×30')
        ->and(tchItems($prep))->toBe(['ستاند 3', 'سجادة 1 ✓', 'كرسي 10', 'طاولة 4']);
});

it('US-056 the same item on two lines is counted once in the words, and each line keeps its row', function () {
    $b = tchBooking(['كرسي' => 10]);
    $second = tchLine($b, 'كرسي', 5);
    tchSave($b);
    [$prep] = tchTasks($b);
    expect($prep->change_summary)->toBe('تغيّر: كرسي من 10 إلى 15')->and(tchItems($prep))->toBe(['كرسي 10', 'كرسي 5']);

    $prep->items()->update(['checked' => true]);
    $second->update(['qty' => 7]);
    tchSave($b);
    [$prep] = tchTasks($b);
    expect($prep->change_summary)->toBe('تغيّر: كرسي من 10 إلى 15 · تغيّر: كرسي من 15 إلى 17')->and(tchItems($prep))->toBe(['كرسي 10 ✓', 'كرسي 7']);
});

it('US-056 a kosha and a product of «المستودع» count too; a service, a supplier\'s item and an item of a branch change nothing', function () {
    $b = tchBooking();
    $ready = tchReady($b);
    $branch = StockLocation::where('branch_id', $this->souq->id)->value('id');
    BookingItem::factory()->ofType(LineType::Service)->create(['booking_id' => $b->id, 'ref_id' => 1]);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id]);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => InventoryItem::factory()->create(['location_id' => $branch])->id]);

    expect(tchSave($b))->toBe([])->and(Notification::where('code', 'N-18')->count())->toBe(0);
    [$prep] = tchTasks($b);
    expect($prep->getAttributes())->toBe($ready->getAttributes());   // still ready, and untouched

    $store = StockLocation::warehouse()->id;
    BookingItem::factory()->ofType(LineType::Kosha)->create(['booking_id' => $b->id, 'qty' => 1, 'ref_id' => Kosha::factory()->create(['name' => 'كوشة الورد', 'location_id' => $store])->id]);
    BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'qty' => 6, 'ref_id' => Product::factory()->create(['name' => 'صابون', 'location_id' => $store])->id]);
    tchSave($b);
    [$prep] = tchTasks($b);
    expect($prep->change_summary)->toBe('أُضيف: كوشة الورد ×1، صابون ×6')->and($prep->status)->toBe(WarehouseTaskStatus::New);
});

it('US-056 the first warehouse item of a confirmed booking makes both tasks with N-17, and removing the last one cancels them with N-18', function () {
    $b = tchBooking([]);
    expect(WarehouseTask::count())->toBe(0);

    $line = tchLine($b, 'كرسي', 10);
    tchSave($b);
    [$prep, $return] = tchTasks($b);
    expect($prep->status)->toBe(WarehouseTaskStatus::New)->and($prep->is_modified)->toBeFalse()->and($prep->due_at->format('Y-m-d H:i'))->toBe('2026-12-25 19:00')
        ->and($return->status)->toBe(WarehouseTaskStatus::Awaiting)->and(tchTexts($this->wh))->toBe([]);
    $n17 = Notification::where('code', 'N-17')->get();
    expect($n17->pluck('user_id')->sort()->values()->all())->toBe([$this->wh->id, $this->wh2->id])
        ->and($n17->pluck('text')->unique()->all())->toBe(['مهمة تجهيز جديدة ليوم 25/12/2026 الساعة 7:00 م (1 أغراض).'])
        ->and($n17->pluck('link')->unique()->all())->toBe([route('wh02', $prep)]);

    $line->delete();
    tchSave($b);
    expect($prep->fresh()->status)->toBe(WarehouseTaskStatus::Cancelled)->and($return->fresh()->status)->toBe(WarehouseTaskStatus::Cancelled)
        ->and(tchTexts($this->wh))->toBe(["أُلغيت مهمة {$prep->number}.", "أُلغيت مهمة {$return->number}."]);

    // one more item later is a new task: a cancelled one never comes back
    tchLine($b, 'طاولة', 1);
    tchSave($b);
    [$again] = tchTasks($b);
    expect($again->id)->toBeGreaterThan($return->id)->and($again->status)->toBe(WarehouseTaskStatus::New)->and(tchItems($again))->toBe(['طاولة 1']);
});

it('US-056 a draft, a completed and a cancelled booking change no task', function (BookingStatus $status) {
    $b = tchBooking();
    $before = WarehouseTask::orderBy('id')->get()->map->getAttributes()->all();
    $b->update(['status' => $status]);
    tchLine($b, 'كرسي', 10);

    expect(tchSave($b))->toBe([])->and(WarehouseTask::orderBy('id')->get()->map->getAttributes()->all())->toBe($before)
        ->and(Notification::whereIn('code', ['N-17', 'N-18'])->count())->toBe(0);
})->with([BookingStatus::Draft, BookingStatus::Completed, BookingStatus::Cancelled]);

it('US-056 the return task he has already confirmed stays as it is', function () {
    $b = tchBooking();
    [, $return] = tchTasks($b);
    $return->update(['status' => WarehouseTaskStatus::Returned]);
    $before = $return->fresh()->getAttributes();

    tchLine($b, 'كرسي', 10);
    tchSave($b);
    expect($return->fresh()->getAttributes())->toBe($before)->and(tchItems($return))->toBe(['ستاند 2', 'شموع 30'])->and(tchTexts($this->wh))->toHaveCount(1);
});

/* ---------- a held booking ---------- */

it('US-056 a held task takes the new items and stays «معلّقة»; its new date adds to what changed', function () {
    $b = tchBooking();
    tchReady($b);
    $window = fn () => Livewire::actingAs($this->em)->test(PostponeWindow::class, ['bookingId' => $b->id, 'version' => Booking::find($b->id)->version]);
    $window()->set('mode', 'none')->call('save')->call('confirmAnswer')->assertDispatched('postpone-closed');
    [$prep] = tchTasks($b);
    expect($prep->status)->toBe(WarehouseTaskStatus::Suspended)->and($prep->due_at)->toBeNull();

    tchLine($b, 'كرسي', 10);
    tchSave($b);
    [$prep] = tchTasks($b);
    expect($prep->status)->toBe(WarehouseTaskStatus::Suspended)->and($prep->due_at)->toBeNull()->and($prep->change_summary)->toBe('أُضيف: كرسي ×10');

    $window()->set('mode', 'new')->set('date', '28/12/2026')->set('start', '7:00 م')->set('end', '11:00 م')->call('save')->call('confirmAnswer')->assertDispatched('postpone-closed');
    [$prep, $return] = tchTasks($b);
    expect($prep->status)->toBe(WarehouseTaskStatus::New)->and($prep->due_at->format('Y-m-d'))->toBe('2026-12-27')
        ->and($prep->change_summary)->toBe('أُضيف: كرسي ×10 · الموعد تغيّر')->and($prep->confirmed_by)->toBeNull()
        ->and($return->status)->toBe(WarehouseTaskStatus::Awaiting)->and($return->due_at->format('Y-m-d'))->toBe('2026-12-28');
});

it('US-056 the first warehouse item of a booking with no date makes held tasks: no N-17 without a day', function () {
    $b = tchBooking([], ['status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'event_date' => null, 'starts_at' => null, 'ends_at' => null]);
    tchLine($b, 'كرسي', 10);
    tchSave($b);

    foreach (tchTasks($b) as $task) {
        expect($task->status)->toBe(WarehouseTaskStatus::Suspended)->and($task->due_at)->toBeNull();
    }
    expect(Notification::where('code', 'N-17')->count())->toBe(0)->and(tchTexts($this->wh))->toHaveCount(2)
        ->and(tchTexts($this->wh)[0])->toBe('عُلّقت مهمة '.tchTasks($b)[0]->number.' حتى يتحدد موعد جديد.');
});

/* ---------- the date and the time ---------- */

it('US-056 a new time saved in BKG-03 puts a «جاهزة» task back to «جديدة», as a new date in BKG-13 does', function () {
    $b = tchBooking();
    tchReady($b);

    Livewire::actingAs($this->em)->test(EventBookingForm::class, ['booking' => $b->fresh()])->set('start', '8:00 م')->call('saveChanges')->assertHasNoErrors();
    [$prep, $return] = tchTasks($b);
    expect($prep->status)->toBe(WarehouseTaskStatus::New)->and($prep->is_modified)->toBeTrue()->and($prep->change_summary)->toBe('الموعد تغيّر')
        ->and($prep->due_at->format('Y-m-d H:i'))->toBe('2026-12-25 20:00')->and($prep->confirmed_by)->toBeNull()
        ->and($return->status)->toBe(WarehouseTaskStatus::Awaiting)
        ->and(tchTexts($this->wh))->toBe(["تم تعديل مهمة {$prep->number}: الموعد تغيّر.", "تم تعديل مهمة {$return->number}: الموعد تغيّر."]);

    Livewire::actingAs($this->wh)->test(PrepPage::class, ['task' => (string) $prep->id])->call('confirm')->assertRedirect(route('wh01'));
    Livewire::actingAs($this->em)->test(PostponeWindow::class, ['bookingId' => $b->id, 'version' => Booking::find($b->id)->version])
        ->set('mode', 'new')->set('date', '30/12/2026')->set('start', '7:00 م')->set('end', '11:00 م')->call('save')->call('confirmAnswer')->assertDispatched('postpone-closed');
    expect(tchTasks($b)[0])->status->toBe(WarehouseTaskStatus::New)->change_summary->toBe('الموعد تغيّر');
});

it('US-056 changes made before he confirms are kept together, each N-18 has its own only, and his confirmation starts afresh', function () {
    $b = tchBooking();
    tchLine($b, 'كرسي', 10);
    tchSave($b);
    tchLine($b, 'طاولة', 4);
    tchSave($b);
    [$prep] = tchTasks($b);
    expect($prep->change_summary)->toBe('أُضيف: كرسي ×10 · أُضيف: طاولة ×4')
        ->and(collect(tchTexts($this->wh))->filter(fn ($t) => str_contains($t, $prep->number.':'))->values()->all())
        ->toBe(["تم تعديل مهمة {$prep->number}: أُضيف: كرسي ×10.", "تم تعديل مهمة {$prep->number}: أُضيف: طاولة ×4."]);

    tchReady($b);
    $b->items()->where('name_snapshot', 'كرسي')->first()->update(['qty' => 12]);
    tchSave($b);
    expect(tchTasks($b)[0]->change_summary)->toBe('تغيّر: كرسي من 10 إلى 12');
});

it('US-056 a very long list of changes still fits its column: the oldest go first', function () {
    $b = tchBooking();
    foreach (range(1, 12) as $i) {
        tchLine($b, 'غرض رقم '.$i.' '.str_repeat('طويل ', 10), $i);
        tchSave($b);
    }
    $summary = tchTasks($b)[0]->change_summary;
    expect(mb_strlen($summary))->toBeLessThanOrEqual(500)->and($summary)->toContain('غرض رقم 12 ')->not->toContain('غرض رقم 1 ')->toStartWith('أُضيف: ');
});

it('US-056 both changes of one save, the items and the date, reach the keeper in one N-18 for each task', function () {
    $b = tchBooking();
    tchLine($b, 'كرسي', 10);
    $b->update(['starts_at' => '2026-12-26 20:00']);
    WarehouseTaskChanges::notify(DB::transaction(fn () => [...WarehouseTaskChanges::itemsChanged($b->fresh()), ...WarehouseTaskChanges::moved($b->fresh())]));

    [$prep, $return] = tchTasks($b);
    expect(tchTexts($this->wh))->toBe(["تم تعديل مهمة {$prep->number}: أُضيف: كرسي ×10 · الموعد تغيّر.", "تم تعديل مهمة {$return->number}: أُضيف: كرسي ×10 · الموعد تغيّر."])
        ->and($prep->change_summary)->toBe('أُضيف: كرسي ×10 · الموعد تغيّر');
});

it('US-056 a confirmation that fails sends no N-14 and leaves the task as it was', function () {
    $b = tchBooking();
    [$prep] = tchTasks($b);
    Photos::store(UploadedFile::fake()->image('a.jpg', 40, 30), $prep, WarehouseTask::PHOTOS, 0, $this->wh->id);
    try {
        DB::transaction(function () use ($prep) {
            WarehouseConfirmations::ready($prep, $this->wh);
            throw new RuntimeException('the save failed');
        });
    } catch (RuntimeException) {
    }
    expect($prep->fresh()->status)->toBe(WarehouseTaskStatus::New)->and(Notification::where('code', 'N-14')->count())->toBe(0);
});
