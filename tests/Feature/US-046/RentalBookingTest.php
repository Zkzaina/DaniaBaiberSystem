<?php

/*
 * US-046 · Book equipment rental: BKG-05 «نموذج حجز تأجير أغراض», the handover actions of BKG-07 (#14 «تسليم الأغراض»,
 * #15 «استلام الأغراض من العميل»), and the rental postponement fields of BKG-13 (US-040).
 * AC-1 to AC-6 are the story's criteria. Review changes tested here: a draft checks the branch and the pickup only (A-35),
 * the address for a delivery (A-38), no commission on a rental (BR-150), and the warehouse task carries no customer or price.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\LineType;
use App\Enums\Role;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\HandoverWindow;
use App\Livewire\Bookings\PostponeWindow;
use App\Livewire\Bookings\RentalBookingForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\Audit;
use App\Support\BookingConflicts;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    Settings::put('henna_threshold', '31000');
    Settings::put('henna_rate', '3000');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['branch_id' => $this->souq->id]);
    // «المستودع» is the stock location of the rental items (A-70)
    $this->chairs = InventoryItem::factory()->withPrices(5_000)->create(['name' => 'كرسي', 'quantity' => 10]);
    $this->tables = InventoryItem::factory()->withPrices(8_000)->create(['name' => 'طاولة', 'quantity' => 6]);
});

/** The form's fields for a rental picked up on 25/12 at 10:00 and returned on 26/12 at 10:00. */
function rentalFields(array $over = []): array
{
    return array_merge([
        'branch_id' => (string) test()->souq->id,
        'pickup_date' => '25/12/2026',
        'pickup_time' => '10:00',
        'return_date' => '26/12/2026',
        'return_time' => '10:00',
        'final_price' => '50.000',
        'deposit' => '10.000',
        'cash_branch_id' => (string) test()->souq->id,
    ], $over);
}

/** A row as BKG-08 hands an inventory item back (the same shape as the other line tests). */
function rentalRow(InventoryItem $item, int $qty, ?string $name = null): array
{
    return ['type' => LineType::InventoryItem->value, 'ref_id' => $item->id, 'name' => $name ?? $item->name, 'qty' => $qty,
        'unit' => 5_000, 'edited' => false, 'options' => null, 'note' => null, 'due' => null, 'id' => null];
}

/** A rental form with the fields set and the rows added (through the line-saved path). */
function rentalForm(array $fields, array $rows = [], string $action = 'saveConfirm')
{
    $component = Livewire::actingAs(test()->em)->test(RentalBookingForm::class);
    foreach ($fields as $name => $value) {
        $component->set($name, $value);
    }
    foreach ($rows as $row) {
        $component->call('saveLine', $row);
    }

    return $component->call($action);
}

/** A confirmed rental with the given status, items held in the warehouse. */
function rentalBooking(BookingStatus $status, array $over = []): Booking
{
    $b = Booking::factory()->rental()->create(array_merge([
        'status' => $status, 'branch_id' => test()->souq->id,
        'event_date' => '2026-12-25', 'starts_at' => '2026-12-25 10:00', 'ends_at' => '2026-12-26 10:00',
        'delivery_at' => '2026-12-25 10:00', 'return_at' => '2026-12-26 10:00',
        'final_price_fils' => 50_000, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $over));
    $b->items()->create([
        'line_type' => LineType::InventoryItem->value, 'ref_id' => test()->chairs->id, 'name_snapshot' => 'كرسي',
        'qty' => 2, 'unit_price_fils' => 5_000, 'total_fils' => 10_000,
    ]);

    return $b;
}

test('US-046 AC-1 confirming a rental with no item shows E-104', function () {
    rentalForm(rentalFields())->assertHasErrors('lines');

    expect(Booking::query()->count())->toBe(0);
});

test('US-046 AC-2 a return before the pickup shows E-106 under the return field', function () {
    rentalForm(rentalFields(['return_date' => '24/12/2026', 'return_time' => '09:00']), [rentalRow($this->chairs, 2)])
        ->assertHasErrors('return_date');

    expect(Booking::query()->count())->toBe(0);
});

test('US-046 AC-3 adding 5 chairs when 8 of 10 are booked in an overlapping period shows W-101 and lets the user continue', function () {
    // 8 chairs held by a confirmed booking that overlaps the rental's pickup and return
    $held = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => $this->souq->id,
        'event_date' => '2026-12-25', 'starts_at' => '2026-12-25 09:00', 'ends_at' => '2026-12-25 23:00',
        'final_price_fils' => 40_000, 'created_by' => $this->em->id, 'responsible_user_id' => $this->em->id,
    ]);
    $held->items()->create([
        'line_type' => LineType::InventoryItem->value, 'ref_id' => $this->chairs->id, 'name_snapshot' => 'كرسي',
        'qty' => 8, 'unit_price_fils' => 5_000, 'total_fils' => 40_000,
    ]);

    $timing = ['date' => '2026-12-25', 'start' => '2026-12-25 10:00:00', 'end' => '2026-12-26 10:00:00'];
    $warning = BookingConflicts::warning(LineType::InventoryItem->value, $this->chairs->id, 'كرسي', 5, $timing, [], null);

    expect($warning)->toContain('كرسي')->toContain('المتاح 2');

    // the warning never blocks: the rental still saves with the 5 chairs
    rentalForm(rentalFields(), [rentalRow($this->chairs, 5)])->assertHasNoErrors();
    expect(Booking::query()->where('type', BookingType::Rental)->where('status', BookingStatus::Confirmed)->count())->toBe(1);
});

test('US-046 AC-4 a confirmed rental with two warehouse items gives the warehouse a preparation task with both items and no customer or price', function () {
    $customer = Customer::factory()->create(['name' => 'ليلى السرّية', 'phone' => '962795550001', 'whatsapp' => '962795550001']);

    rentalForm(rentalFields(['customer_id' => $customer->id]), [rentalRow($this->chairs, 4), rentalRow($this->tables, 2)])
        ->assertHasNoErrors();

    $task = WarehouseTask::query()->where('type', WarehouseTaskType::Prep->value)->with('items')->firstOrFail();
    $quantities = $task->items->mapWithKeys(fn ($i) => [$i->item_id => (int) $i->qty])->all();

    expect($quantities)->toBe([$this->chairs->id => 4, $this->tables->id => 2])
        ->and($task->due_at?->format('Y-m-d'))->toBe('2026-12-24');   // the day before the pickup (team decision 6)

    // what the warehouse receives carries neither the customer's name nor a price
    $sent = json_encode([$task->toArray(), $task->items->toArray()], JSON_UNESCAPED_UNICODE);
    expect($sent)->not->toContain('ليلى السرّية')->not->toContain('962795550001')->not->toContain('50000')->not->toContain('5000');
});

test('US-046 AC-5 collecting a delivered rental from the customer makes it returned and shows «تأكيد الانتهاء»', function () {
    $b = rentalBooking(BookingStatus::Delivered);

    Livewire::actingAs($this->em)->test(HandoverWindow::class, ['bookingId' => $b->id, 'version' => $b->version, 'mode' => 'collect'])
        ->call('save')
        ->assertDispatched('confirm-handover', fn ($name, $p) => $p['mode'] === 'collect')
        ->call('confirmAnswer')
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('S-121'));

    expect($b->fresh()->status)->toBe(BookingStatus::Returned)
        ->and(BookingPage::can($b->fresh(), 'complete'))->toBeTrue();
});

test('US-046 AC-6 delivering a confirmed rental makes it delivered and records who and when', function () {
    $b = rentalBooking(BookingStatus::Confirmed);

    Livewire::actingAs($this->em)->test(HandoverWindow::class, ['bookingId' => $b->id, 'version' => $b->version, 'mode' => 'deliver'])
        ->call('save')
        ->assertDispatched('confirm-handover', fn ($name, $p) => $p['mode'] === 'deliver')
        ->call('confirmAnswer')
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('S-120'));

    expect($b->fresh()->status)->toBe(BookingStatus::Delivered);
    // the status change (an update, not the creation row) is in the booking's log with the user who made it
    $line = AuditLog::query()->where('entity_id', $b->id)->where('action', Audit::UPDATE)->latest('id')->first();
    expect(collect($line?->changes)->contains(fn ($r) => ($r['field'] ?? null) === 'الحالة'))->toBeTrue()
        ->and($line->user_id)->toBe($this->em->id);
});

test('US-046 the deliver window refuses a booking that is not confirmed, with E-905', function () {
    $b = rentalBooking(BookingStatus::Draft);

    Livewire::actingAs($this->em)->test(HandoverWindow::class, ['bookingId' => $b->id, 'version' => $b->version, 'mode' => 'deliver'])
        ->call('save')
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-905'))
        ->assertDispatched('handover-closed')
        ->assertNotDispatched('confirm-handover');
});

test('US-046 the warehouse gets no rental form or handover window', function () {
    $this->actingAs($this->wh)->get(route('bkg05.new'))->assertForbidden();
    $b = rentalBooking(BookingStatus::Confirmed);
    $this->actingAs($this->wh)->get(route('bkg.deliver', $b))->assertForbidden();
});

test('US-046 a draft saves with the branch and the pickup only (A-35), and creates no task or message', function () {
    rentalForm(['branch_id' => (string) $this->souq->id, 'pickup_date' => '25/12/2026', 'pickup_time' => '10:00'], [], 'saveDraft')
        ->assertHasNoErrors();

    $b = Booking::query()->firstOrFail();
    expect($b->status)->toBe(BookingStatus::Draft)
        ->and($b->return_at->format('Y-m-d H:i'))->toBe('2026-12-26 10:00')   // R3: the pickup + one day until it is typed
        ->and(WarehouseTask::query()->count())->toBe(0)
        ->and($this->wa->sent)->toBe([]);
});

test('US-046 a delivery needs an address (A-38)', function () {
    rentalForm(rentalFields(['delivery_method' => 'delivery']), [rentalRow($this->chairs, 1)])->assertHasErrors('address');

    expect(Booking::query()->count())->toBe(0);
});

test('US-046 a rental earns no commission (BR-150)', function () {
    rentalForm(rentalFields(), [rentalRow($this->chairs, 2)])->assertHasNoErrors();

    expect(Commission::query()->where('kind', CommissionKind::Commission)->count())->toBe(0);
});

test('US-046 the edit route of a confirmed rental opens it in edit mode (US-087); a cancelled one says E-118', function () {
    $confirmed = rentalBooking(BookingStatus::Confirmed);
    $this->actingAs($this->em)->get(route('bkg05', $confirmed))->assertOk()->assertSee('مراجعة التغييرات')->assertDontSeeHtml('data-save-draft');

    $cancelled = rentalBooking(BookingStatus::Cancelled);
    $this->actingAs($this->em)->get(route('bkg05', $cancelled))->assertOk()->assertSee(msg('E-118'));
});

test('US-046 the rental postponement moves the pickup and the return (US-040 fields)', function () {
    $b = rentalBooking(BookingStatus::Confirmed);

    Livewire::actingAs($this->em)->test(PostponeWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->set('mode', 'new')
        ->set('date', '26/12/2026')
        ->set('start', '09:00')
        ->set('returnDate', '27/12/2026')
        ->set('returnTime', '09:00')
        ->call('save')
        ->assertDispatched('confirm-postpone')
        ->call('confirmAnswer');

    $fresh = $b->fresh();
    expect($fresh->delivery_at->format('Y-m-d H:i'))->toBe('2026-12-26 09:00')
        ->and($fresh->return_at->format('Y-m-d H:i'))->toBe('2026-12-27 09:00');
});

test('US-046 the rental postponement shows E-106 when the new return is not after the new pickup', function () {
    $b = rentalBooking(BookingStatus::Confirmed);

    Livewire::actingAs($this->em)->test(PostponeWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->set('mode', 'new')
        ->set('date', '26/12/2026')
        ->set('start', '09:00')
        ->set('returnDate', '26/12/2026')
        ->set('returnTime', '08:00')
        ->call('save')
        ->assertHasErrors('returnDate')
        ->assertNotDispatched('confirm-postpone');
});

test('US-046 the rental postponement to the current time shows E-119', function () {
    $b = rentalBooking(BookingStatus::Confirmed);

    Livewire::actingAs($this->em)->test(PostponeWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->set('mode', 'new')
        ->set('date', '25/12/2026')
        ->set('start', '10:00')
        ->set('returnDate', '26/12/2026')
        ->set('returnTime', '10:00')
        ->call('save')
        ->assertHasErrors('date')
        ->assertNotDispatched('confirm-postpone');
});
