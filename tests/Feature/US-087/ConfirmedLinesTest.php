<?php

/*
 * US-087 · the lines of a confirmed booking (BKG-03, BKG-05, BKG-06 in edit mode). AC-5: a supplier item with new dates sends
 * N-11. The review changes: a supplier item added sends N-10 and makes its payable, one removed sends the cancellation text and
 * cancels its unpaid payable, changed warehouse items reach the keeper (N-18, «معدّلة»). Also the stock of ready products (A-51,
 * E-109), the payables, the price with her credit and the commission, and the audit (AC-3).
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\ProductKind;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\LineEditor;
use App\Livewire\Bookings\RentalBookingForm;
use App\Livewire\Bookings\SaleBookingForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payable;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\BookingConfirmation;
use App\Support\BookingLines;
use App\Support\BookingProfit;
use App\Support\MessageTemplates;
use App\Support\Settings;
use App\Support\TemplateDefaults;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create();
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
    $this->supplier = Supplier::factory()->create(['name' => 'زهور الشمال', 'phone' => '962796666666']);
    $this->type = EventType::factory()->create(['name' => 'عرس']);
    $this->candle = Product::factory()->create(['name' => 'شمعة', 'kind' => ProductKind::Ready, 'quantity' => 10, 'avg_cost_fils' => 1_000]);
    $this->stand = InventoryItem::factory()->create(['name' => 'ستاند', 'quantity' => 20, 'location_id' => StockLocation::warehouse()->id]);
    $this->actingAs($this->em);
});

afterEach(fn () => Settings::forget());

function clLineRow(string $type, string $name, int $qty, int $unit, array $over = []): array
{
    return $over + ['id' => null, 'uid' => BookingLines::uid(), 'parent' => null, 'type' => $type, 'ref_id' => null, 'name' => $name, 'qty' => $qty,
        'unit' => $unit, 'edited' => false, 'options' => null, 'note' => null, 'due' => null];
}

function clChairs(int $qty = 10, array $over = []): array
{
    return clLineRow(LineType::ExternalItem->value, 'كراسي ذهبية', $qty, 3_000, $over + ['supplier' => test()->supplier->id, 'supplier_name' => 'زهور الشمال',
        'cost' => 2_000, 'pickup' => '2027-06-19 10:00', 'back' => '2027-06-21 10:00']);
}

function clCandles(int $qty): array
{
    return clLineRow(LineType::Product->value, 'شمعة', $qty, 5_000, ['ref_id' => test()->candle->id]);
}

function clStands(int $qty): array
{
    return clLineRow(LineType::InventoryItem->value, 'ستاند', $qty, 4_000, ['ref_id' => test()->stand->id]);
}

/** A confirmed event on 20/06/2027 with these lines, after the effects of its confirmation; its messages and notices are cleared. */
function clLinesEvent(array $rows, array $attrs = []): Booking
{
    $b = Booking::factory()->event()->create($attrs + [
        'status' => BookingStatus::Draft, 'branch_id' => test()->souq->id, 'event_type_id' => test()->type->id, 'customer_id' => test()->customer->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00', 'venue' => 'قاعة الياسمين',
        'final_price_fils' => BookingLines::suggested($rows), 'paid_fils' => 0, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    BookingLines::syncDraft($b, $rows, test()->em, true);
    BookingConfirmation::confirm($b);
    Message::query()->delete();
    Notification::query()->delete();

    return $b->fresh();
}

function clLinesForm(Booking $b)
{
    return Livewire::actingAs(test()->em)->test(EventBookingForm::class, ['booking' => $b]);
}

/** A confirmed event whose only line has no ref_id (older or demo data). */
function linesUnlinked(string $type, ?string $due): Booking
{
    return clLinesEvent([clLineRow($type, 'شمعدان ذهبي', 20, 1_000, ['due' => $due])]);
}

/** Changes line $i of the open form as BKG-08 hands it back. */
function clChangeLine($form, int $i, array $change)
{
    return $form->call('saveLine', $change + $form->get('lines')[$i], $i);
}

function clToastIs(string $text): Closure
{
    return fn ($name, $p) => $p['text'] === $text;
}

/* ---------- the suppliers ---------- */

it('US-087 AC-5 new dates of a supplier item: C-113 names him, and he gets N-11 with the change', function () {
    $b = clLinesEvent([clChairs()]);
    $form = clChangeLine(clLinesForm($b), 0, ['pickup' => '2027-06-18 09:00']);

    expect($form->instance()->checkChanges())->toBe(['زهور الشمال']);
    $form->call('saveChanges')->assertHasNoErrors()->assertRedirect(route('bkg07', $b));

    $m = Message::sole();
    expect($m->template_code)->toBe('N-11')->and($m->recipient_id)->toBe($this->supplier->id)
        ->and($m->body)->toBe('تحديث على طلب مناسبة يوم 20/06/2027: كراسي ذهبية × 10: الاستلام من 19/06/2027 10:00 ص إلى 18/06/2027 9:00 ص.')
        ->and($b->items()->sole()->supplier_receive_at->format('Y-m-d H:i'))->toBe('2027-06-18 09:00');
});

it('US-087 a supplier item added to a confirmed booking: N-10 to him, and his payable of all the pieces', function () {
    $b = clLinesEvent([clCandles(1)]);
    $form = clLinesForm($b)->call('saveLine', clChairs(10));
    expect($form->instance()->checkChanges())->toBe(['زهور الشمال']);
    $form->call('saveChanges')->assertHasNoErrors();

    expect(Message::sole())->template_code->toBe('N-10')->body->toContain('كراسي ذهبية × 10')
        ->and(Payable::sole())->amount_fils->toBe(20_000)->supplier_id->toBe($this->supplier->id)->status->toBe(PayableStatus::Due)
        ->and($b->items()->where('line_type', 'external_item')->sole()->payable_id)->toBe(Payable::sole()->id);
});

it('US-087 an item given to another supplier: the first hears it is cancelled, the second gets the order and his own payable', function () {
    $b = clLinesEvent([clChairs()]);
    $b->items()->update(['supplier_confirmed_at' => now()]);
    $other = Supplier::factory()->create(['name' => 'خيم إربد', 'phone' => '962797777777']);
    $form = clChangeLine(clLinesForm($b), 0, ['supplier' => $other->id, 'supplier_name' => $other->name]);
    expect($form->instance()->checkChanges())->toEqualCanonicalizing(['زهور الشمال', 'خيم إربد']);
    $form->call('saveChanges')->assertHasNoErrors();

    expect(Message::where('recipient_id', $this->supplier->id)->sole()->body)->toBe('تم إلغاء طلب كراسي ذهبية لمناسبة يوم 20/06/2027.')
        ->and(Message::where('recipient_id', $other->id)->sole()->template_code)->toBe('N-10')
        ->and(Payable::where('supplier_id', $this->supplier->id)->sole()->status)->toBe(PayableStatus::Cancelled)
        ->and(Payable::where('supplier_id', $other->id)->sole()->amount_fils)->toBe(20_000)
        ->and($b->items()->sole()->supplier_confirmed_at)->toBeNull();
});

it('US-087 a new cost alone sends nothing, and the unpaid payable follows it', function () {
    $b = clLinesEvent([clChairs()]);
    $form = clChangeLine(clLinesForm($b), 0, ['cost' => 2_500]);
    expect($form->instance()->checkChanges())->toBe([]);
    $form->call('saveChanges')->assertHasNoErrors();

    expect(Message::count())->toBe(0)->and(Payable::sole()->amount_fils)->toBe(25_000)->and(BookingProfit::of($b->fresh())['ext'])->toBe(25_000);
});

it('US-087 what was paid to a supplier stays: his payable never drops below it, and is kept when the item is removed', function () {
    $b = clLinesEvent([clChairs(), clCandles(1)]);
    Payable::query()->update(['paid_fils' => 8_000]);

    clChangeLine(clLinesForm($b), 0, ['qty' => 2])->call('saveChanges')->assertHasNoErrors();
    expect(Payable::sole())->amount_fils->toBe(8_000)->status->toBe(PayableStatus::Paid);

    clLinesForm($b->fresh())->call('removeLine', 0)->call('saveChanges')->assertHasNoErrors();
    expect(Payable::sole())->amount_fils->toBe(8_000)->status->toBe(PayableStatus::Paid);
});

it('US-087 a new event type and a new quantity reach the supplier in one N-11', function () {
    $b = clLinesEvent([clChairs()]);
    $party = EventType::factory()->create(['name' => 'حفلة']);
    clChangeLine(clLinesForm($b), 0, ['qty' => 12])->set('event_type_id', (string) $party->id)->call('saveChanges')->assertHasNoErrors();

    expect(Message::where('template_code', 'N-11')->sole()->body)->toContain('إلى «حفلة»')->toContain('الكمية من 10 إلى 12');
});

it('US-087 the cancellation text of N-11 is the one SET-05 holds', function () {
    expect(MessageTemplates::texts('N-11', TemplateDefaults::ALL['N-11']['body']))
        ->toBe(['N-11' => trans('notifications.N-11'), 'N-11-removed' => trans('notifications.N-11-removed')]);
});

it('US-087 an external payment added, changed and removed: its payable follows', function () {
    $b = clLinesEvent([clCandles(1)]);
    clLinesForm($b)->call('saveLine', clLineRow(BookingLines::EXTERNAL_PAYMENT, 'أجرة شحن', 1, 12_000, ['payee' => 'شركة النقل']))->call('saveChanges')->assertHasNoErrors();
    expect(Payable::sole())->amount_fils->toBe(12_000)->description->toBe('أجرة شحن — شركة النقل');

    clChangeLine(clLinesForm($b->fresh()), 1, ['unit' => 15_000])->call('saveChanges')->assertHasNoErrors();
    expect(Payable::sole()->amount_fils)->toBe(15_000);

    clLinesForm($b->fresh())->call('removeLine', 1)->call('saveChanges')->assertHasNoErrors();
    expect(Payable::sole()->status)->toBe(PayableStatus::Cancelled)->and(Message::count())->toBe(0);
});

it('US-087 a new date moves the due day of what is still owed whole', function () {
    $b = clLinesEvent([clChairs()]);
    clLinesForm($b)->set('event_date', '25/06/2027')->call('saveChanges')->assertHasNoErrors();
    expect(Payable::sole()->due_date->toDateString())->toBe('2027-06-25');
});

/* ---------- the stock ---------- */

it('US-087 ready products move by the difference: more leaves the stock, fewer and removed ones come back, with the cost', function () {
    $b = clLinesEvent([clCandles(3), clStands(1)]);
    expect($this->candle->fresh()->quantity)->toBe(7);
    $this->candle->update(['avg_cost_fils' => 2_000]);

    clChangeLine(clLinesForm($b), 0, ['qty' => 5])->call('saveChanges')->assertHasNoErrors();
    expect($this->candle->fresh()->quantity)->toBe(5)->and((int) $b->items()->where('line_type', 'product')->sole()->cost_fils)->toBe(3_000 + 4_000);

    clChangeLine(clLinesForm($b->fresh()), 0, ['qty' => 1])->call('saveChanges')->assertHasNoErrors();
    expect($this->candle->fresh()->quantity)->toBe(9)->and((int) $b->items()->where('line_type', 'product')->sole()->cost_fils)->toBe(1_400);

    clLinesForm($b->fresh())->call('removeLine', 0)->call('saveChanges')->assertHasNoErrors();
    expect($this->candle->fresh()->quantity)->toBe(10)
        ->and(InventoryMovement::orderBy('id')->pluck('qty_change')->all())->toBe([-3, -2, 4, 1]);
});

it('US-087 E-109: more than the stock is refused in BKG-08 and on the save, and what the booking already holds counts as available', function () {
    $b = clLinesEvent([clCandles(3)]);
    $this->candle->update(['quantity' => 0]);

    $form = clLinesForm($b)->call('openLine', 'product', 0);
    $window = fn (string $qty) => Livewire::test(LineEditor::class, ['branchId' => $this->souq->id, 'kind' => 'product', 'index' => 0,
        'prefill' => $form->get('lineWindow.prefill'), 'held' => $form->get('lineWindow.held')])->set('qty', $qty)->call('save');
    $window('2')->assertHasNoErrors()->assertDispatched('line-saved');
    $window('4')->assertHasErrors('qty')->assertSee(msg('E-109', ['المنتج' => 'شمعة', 'المتوفر' => 3]));

    clChangeLine($form, 0, ['qty' => 4])->set('venue', 'قاعة الفل')->call('saveChanges')
        ->assertDispatched('dania-toast', clToastIs(msg('E-109', ['المنتج' => 'شمعة', 'المتوفر' => 3])));
    expect($b->items()->sole()->qty)->toBe(3)->and($b->fresh()->venue)->toBe('قاعة الياسمين');

    clChangeLine($form, 0, ['qty' => 3])->call('saveChanges')->assertRedirect(route('bkg07', $b));   // the same form saves once it is right
});

it('US-087 an imported booking never took stock, so changing it moves none', function () {
    $b = clLinesEvent([clCandles(3)], ['is_imported' => true]);
    expect($this->candle->fresh()->quantity)->toBe(10);
    clChangeLine(clLinesForm($b), 0, ['qty' => 2])->call('saveChanges')->assertHasNoErrors();
    expect($this->candle->fresh()->quantity)->toBe(10)->and($b->items()->sole()->qty)->toBe(2);
});

it('US-087 a saved line with no catalogue row behind it changes in BKG-08 too, and keeps its name and its delivery date', function (string $type, ?string $due) {
    $b = linesUnlinked($type, $due);
    $form = clLinesForm($b)->call('openLine', $type, 0);
    $sent = null;
    Livewire::test(LineEditor::class, ['branchId' => $this->souq->id, 'kind' => $type, 'index' => 0, 'prefill' => $form->get('lineWindow.prefill')])
        ->assertSee('شمعدان ذهبي')->set('qty', '25')->call('save')->assertHasNoErrors()
        ->assertDispatched('line-saved', function ($name, $p) use (&$sent) {
            $sent = $p;

            return $p['row']['qty'] === 25 && $p['row']['ref_id'] === null;
        });

    $form->call('saveLine', $sent['row'], $sent['index'])->call('saveChanges')->assertHasNoErrors()->assertRedirect(route('bkg07', $b));
    expect($b->items()->sole())->qty->toBe(25)->ref_id->toBeNull()->name_snapshot->toBe('شمعدان ذهبي')
        ->and($b->items()->sole()->delivery_due_at?->toDateString())->toBe($due);
})->with([['inventory_item', null], ['service', null], ['product', '2027-01-10']]);

/* ---------- the warehouse ---------- */

it('US-087 changed warehouse items: the task is «معدّلة» with the change in words, and one N-18 for each task', function () {
    $b = clLinesEvent([clStands(2)]);
    clChangeLine(clLinesForm($b), 0, ['qty' => 5])->call('saveChanges')->assertHasNoErrors();

    $tasks = WarehouseTask::where('booking_id', $b->id)->get();
    expect($tasks)->toHaveCount(2)->and($tasks->every(fn ($t) => $t->is_modified && $t->change_summary === 'تغيّر: ستاند من 2 إلى 5'))->toBeTrue()
        ->and(Notification::where('user_id', $this->wh->id)->pluck('code')->all())->toBe(['N-18', 'N-18'])
        ->and(Message::count())->toBe(0);
});

it('US-087 the last warehouse item removed with a new date: the tasks are cancelled, and the keeper hears only that', function () {
    $b = clLinesEvent([clStands(2), clCandles(1)]);
    clLinesForm($b)->call('removeLine', 0)->set('event_date', '25/06/2027')->call('saveChanges')->assertHasNoErrors();

    expect(WarehouseTask::where('booking_id', $b->id)->pluck('status')->unique()->all())->toBe([WarehouseTaskStatus::Cancelled])
        ->and(Notification::where('user_id', $this->wh->id)->count())->toBe(2)
        ->and(Notification::where('user_id', $this->wh->id)->pluck('text')->every(fn ($t) => str_contains($t, 'أُلغيت')))->toBeTrue();
});

/* ---------- the price, the audit, the version ---------- */

it('US-087 the final price follows the lines, with the commission; a price agreed by hand stays', function () {
    Settings::put('commission_rate', '500');
    $b = clLinesEvent([clStands(10)]);   // 40 د.أ
    clChangeLine(clLinesForm($b), 0, ['qty' => 20])->assertSet('final_price', '80')->call('saveChanges')->assertHasNoErrors();
    expect($b->fresh()->final_price_fils)->toBe(80_000)->and(Commission::sole()->base_fils)->toBe(80_000);

    $b->fresh()->update(['final_price_fils' => 70_000]);   // agreed before the form kept «typed by hand»
    clChangeLine(clLinesForm($b->fresh()), 0, ['qty' => 15])->assertSet('final_price', '70')->call('saveChanges')->assertHasNoErrors();
    expect($b->fresh()->final_price_fils)->toBe(70_000);
});

it('US-087 AC-3 the changed lines are in one «تعديل» line of the audit, and step 4 shows them before the save', function () {
    $b = clLinesEvent([clStands(2), clChairs()]);
    $form = clChangeLine(clLinesForm($b), 0, ['qty' => 5, 'unit' => 3_500])->call('removeLine', 1)
        ->call('saveLine', clLineRow(LineType::OtherRequest->value, 'تركيب', 1, 5_000));
    $fields = ['كمية «ستاند»', 'سعر «ستاند»', 'حذف بند', 'إضافة بند'];
    expect(array_column($form->instance()->changeRows(), 'field'))->toContain(...$fields);

    $form->call('saveChanges')->assertHasNoErrors();
    $line = AuditLog::where('entity_type', Booking::class)->where('entity_id', $b->id)->where('action', 'update')->latest('id')->first();
    expect(array_column($line->changes, 'field'))->toContain(...$fields)
        ->and(collect($line->changes)->firstWhere('field', 'كمية «ستاند»'))->toMatchArray(['from' => '2', 'to' => '5'])
        ->and($line->user_id)->toBe($this->em->id);
});

it('US-087 E-905: two open copies that change only the lines, the second is refused', function () {
    $b = clLinesEvent([clStands(2)]);
    [$one, $two] = [clLinesForm($b), clLinesForm($b)];
    clChangeLine($one, 0, ['qty' => 5])->call('saveChanges')->assertHasNoErrors();
    clChangeLine($two, 0, ['qty' => 9])->call('saveChanges')->assertDispatched('dania-toast', clToastIs(msg('E-905')));
    expect($b->items()->sole()->qty)->toBe(5)->and(WarehouseTask::first()->items()->sole()->qty)->toBe(5);
});

it('US-087 saving with no change writes nothing and sends nothing', function () {
    $b = clLinesEvent([clStands(2), clChairs(), clCandles(1)]);
    $audits = AuditLog::count();
    clLinesForm($b)->call('saveChanges')->assertHasNoErrors()->assertRedirect(route('bkg07', $b));
    expect(AuditLog::count())->toBe($audits)->and($b->fresh()->version)->toBe($b->version)->and(Message::count() + Notification::count())->toBe(0);
});

/* ---------- BKG-05 and BKG-06 ---------- */

it('US-087 a confirmed rental keeps one stock item (E-104); a handed-over one changes only its return task', function () {
    $b = Booking::factory()->create(['type' => 'rental', 'status' => BookingStatus::Draft, 'branch_id' => $this->souq->id, 'customer_id' => $this->customer->id,
        'delivery_at' => '2027-01-05 10:00', 'return_at' => '2027-01-07 10:00', 'starts_at' => '2027-01-05 10:00', 'ends_at' => '2027-01-07 10:00', 'event_date' => '2027-01-05',
        'delivery_method' => 'pickup', 'final_price_fils' => 8_000, 'created_by' => $this->em->id, 'responsible_user_id' => $this->em->id]);
    BookingLines::syncDraft($b, [clStands(2)], $this->em, true);
    BookingConfirmation::confirm($b);
    $form = fn () => Livewire::test(RentalBookingForm::class, ['booking' => $b->id]);

    $form()->call('removeLine', 0)->set('final_price', '8')->call('saveChanges')->assertHasErrors('lines');

    $b->fresh()->update(['status' => BookingStatus::Delivered]);
    clChangeLine($form(), 0, ['qty' => 1])->call('saveChanges')->assertHasNoErrors();
    [$prep, $return] = WarehouseTask::where('booking_id', $b->id)->orderBy('id')->get()->all();
    expect($prep->is_modified)->toBeFalse()->and($return->change_summary)->toBe('تغيّر: ستاند من 2 إلى 1');
});

it('US-087 a confirmed sale: a product added leaves the stock, one made to order starts «مطلوب», and the last one cannot go (E-105)', function () {
    $cake = Product::factory()->create(['name' => 'كيك', 'kind' => ProductKind::MadeToOrder, 'avg_cost_fils' => 3_000]);
    Livewire::test(SaleBookingForm::class)->set('customer_id', $this->customer->id)->call('saveLine', clCandles(2))->call('save')->assertHasNoErrors();
    $b = Booking::sole();
    $this->candle->update(['quantity' => 1]);
    $form = fn () => Livewire::test(SaleBookingForm::class, ['booking' => $b->id]);

    clChangeLine($form(), 0, ['qty' => 3])->call('saveLine', clLineRow(LineType::Product->value, 'كيك', 1, 9_000, ['ref_id' => $cake->id, 'due' => '2027-01-10']))
        ->call('saveChanges')->assertHasNoErrors();
    expect($this->candle->fresh()->quantity)->toBe(0)->and($b->fresh()->final_price_fils)->toBe(24_000)
        ->and($b->items()->where('ref_id', $cake->id)->sole())->product_status->toBe('ordered')->cost_fils->toBe(3_000);

    $form()->call('removeLine', 1)->call('removeLine', 0)->set('final_price', '5')->call('saveChanges')->assertHasErrors('lines')->assertSee(msg('E-105'));
    clChangeLine($form(), 0, ['qty' => 4])->call('saveChanges')->assertHasErrors('lines');
});
