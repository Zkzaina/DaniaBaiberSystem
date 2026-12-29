<?php

/*
 * US-036b · «آثار التأكيد» (FSD 6.1.1) in the shared confirmation action, used by «حفظ وتأكيد» (BKG-03) and by a
 * draft's first payment (BKG-10).
 * Review changes: N-02 and the freelancer payables move to US-037-a; this story keeps N-01 (and «لم تُرسل — لا يوجد
 * رقم», A-86), N-10, N-17 and the warehouse tasks, the supplier payables, the commission (EM, event bookings only)
 * and ready products out of stock (A-51).
 */

use App\Enums\BookingStatus;
use App\Enums\CommissionKind;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\EventBookingForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Notification;
use App\Models\Payable;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\ConfirmationEffects;
use App\Support\PaymentRecorder;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962791230011']);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'ريم', 'phone' => '962792222222']);
    $this->wh = User::factory()->role(Role::WH)->create();
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    Settings::put('commission_rate', '200');
});

/** A complete draft created by $by, final price 500, for 20/06/2027 19:00–23:00. */
function effDraft(array $attrs = [], ?User $by = null): Booking
{
    return Booking::factory()->create(array_merge([
        'status' => BookingStatus::Draft, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'venue' => 'قاعة الياسمين', 'final_price_fils' => 500_000, 'paid_fils' => 0,
        'created_by' => ($by ?? test()->em)->id, 'responsible_user_id' => ($by ?? test()->em)->id,
    ], $attrs));
}

/** The draft's first payment in BKG-10 (US-035), which confirms it. */
function effPay(Booking $b, int $fils = 100_000, ?User $as = null): void
{
    PaymentRecorder::record($b->id, [
        'amount' => $fils, 'method' => PaymentMethod::Cash, 'branch_id' => $b->branch_id,
        'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => test()->em->id, 'reference_no' => null, 'note' => null,
    ], $as ?? test()->em);
}

/* ---------- acceptance criteria ---------- */

it('US-036 AC-3 confirming sends N-01 to the customer, N-10 to the supplier, N-17 to the warehouse, and creates the payable and the commission', function () {
    $customer = Customer::factory()->create(['name' => 'سارة', 'phone' => '962795555555']);
    $supplier = Supplier::factory()->create(['name' => 'مورد الإضاءة', 'phone' => '962796666666']);
    $b = effDraft(['customer_id' => $customer->id]);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'supplier_id' => $supplier->id, 'name_snapshot' => 'إضاءة', 'qty' => 2, 'cost_fils' => 30_000]);
    $item = InventoryItem::factory()->create(['name' => 'ستاند ورد']);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => $item->id, 'name_snapshot' => 'ستاند ورد', 'qty' => 4]);

    effPay($b);

    // N-01 to the customer
    $n01 = Message::where('template_code', 'N-01')->sole();
    expect($n01->recipient_type)->toBe('customer')
        ->and($n01->recipient_id)->toBe($customer->id)
        ->and($n01->status)->toBe(Message::LOGGED)
        ->and($n01->booking_id)->toBe($b->id)
        ->and($n01->body)->toContain('أهلاً سارة')->toContain($b->number)->toContain('عرس')
        ->toContain('20/06/2027')->toContain('قاعة الياسمين')->toContain('المدفوع: 100 د.أ')->toContain('المتبقي: 400 د.أ');

    // N-10 to the supplier with its items
    $n10 = Message::where('template_code', 'N-10')->sole();
    expect($n10->recipient_type)->toBe('supplier')->and($n10->recipient_id)->toBe($supplier->id)
        ->and($n10->body)->toContain('مورد الإضاءة')->toContain('إضاءة × 2')->toContain('ريم');

    // N-17 in-app to the warehouse keeper
    expect(Notification::where('code', 'N-17')->where('user_id', $this->wh->id)->sole()->text)
        ->toBe('مهمة تجهيز جديدة ليوم 19/06/2027 الساعة 7:00 م (1 أغراض).');

    // the supplier payable is due
    $payable = Payable::sole();
    expect($payable->type)->toBe(PayableType::ExternalStock)
        ->and($payable->supplier_id)->toBe($supplier->id)
        ->and($payable->amount_fils)->toBe(60_000)   // two pieces at 30 each
        ->and($payable->status)->toBe(PayableStatus::Due)
        ->and(BookingItem::where('line_type', 'external_item')->sole()->payable_id)->toBe($payable->id);

    // the creator's commission at the current rate (2% of 500)
    $c = Commission::sole();
    expect($c->user_id)->toBe($this->em->id)->and($c->kind)->toBe(CommissionKind::Commission)
        ->and($c->base_fils)->toBe(500_000)->and($c->rate)->toBe(200)->and($c->amount_fils)->toBe(10_000)
        ->and($c->month)->toBe('2026-12')->and($c->source_date->toDateString())->toBe('2026-12-24');
});

it('US-036 AC-4 a complete draft confirmed by its first payment in BKG-10 gets the same effects', function () {
    $customer = Customer::factory()->create(['phone' => '962795555555']);
    $b = effDraft(['customer_id' => $customer->id]);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => InventoryItem::factory()->create()->id, 'qty' => 1]);

    effPay($b);

    expect($b->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and(Message::where('template_code', 'N-01')->count())->toBe(1)
        ->and(WarehouseTask::where('booking_id', $b->id)->count())->toBe(2)
        ->and(Commission::where('booking_id', $b->id)->count())->toBe(1);
});

it('US-036 AC-4 «حفظ وتأكيد» in BKG-03 runs the effects too', function () {
    $customer = Customer::factory()->create(['phone' => '962795555555']);

    Livewire::actingAs($this->em)->test(EventBookingForm::class)
        ->set('branch_id', (string) $this->souq->id)->set('event_type_id', (string) $this->wedding->id)
        ->set('event_date', '20/06/2027')->set('start', '7:00 م')->set('end', '11:00 م')->set('venue', 'قاعة')
        ->set('customer_id', $customer->id)->set('final_price', '600')->set('deposit', '100')
        ->call('saveConfirm')->assertHasNoErrors();

    $b = Booking::sole();
    expect(Message::where('template_code', 'N-01')->sole()->booking_id)->toBe($b->id)
        ->and(Commission::sole()->amount_fils)->toBe(12_000);
});

/* ---------- N-01 ---------- */

it('US-036 a customer with no number gets N-01 logged «لم تُرسل — لا يوجد رقم» and nothing is sent', function () {
    $b = effDraft(['customer_id' => Customer::factory()->create(['phone' => null, 'whatsapp' => null])->id]);

    effPay($b);

    $m = Message::where('template_code', 'N-01')->sole();
    expect($m->status)->toBe(Message::NO_NUMBER)->and($m->phone)->toBeNull()->and($m->attempts)->toBe(0)
        ->and($this->wa->sent)->toBe([]);
});

it('US-036 a booking with no customer sends no N-01; a switched-off N-01 is neither sent nor logged', function () {
    effPay(effDraft(['customer_id' => null]));
    expect(Message::where('template_code', 'N-01')->count())->toBe(0);

    MessageTemplate::where('code', 'N-01')->update(['is_active' => false]);
    effPay(effDraft(['customer_id' => Customer::factory()->create(['phone' => '962795555555'])->id]));
    expect(Message::where('template_code', 'N-01')->count())->toBe(0);
})->skip(fn () => ! MessageTemplate::where('code', 'N-01')->first()?->canSwitchOff(), 'N-01 cannot be switched off');

it('US-036 the messages leave only after the commit: a rolled-back confirmation sends nothing', function () {
    $b = effDraft(['customer_id' => Customer::factory()->create(['phone' => '962795555555'])->id]);

    try {
        DB::transaction(function () use ($b) {
            effPay($b);
            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    expect(Message::count())->toBe(0)->and($this->wa->sent)->toBe([])
        ->and($b->fresh()->status)->toBe(BookingStatus::Draft)
        ->and(Commission::count())->toBe(0)->and(WarehouseTask::count())->toBe(0);
});

/* ---------- warehouse ---------- */

it('US-036 one prep task (the day before) and one return task (the event end) list only the warehouse lines', function () {
    $b = effDraft();
    $inWarehouse = InventoryItem::factory()->create();
    $inBranch = InventoryItem::factory()->create(['location_id' => StockLocation::where('branch_id', $this->souq->id)->value('id')]);
    $product = Product::factory()->create(['quantity' => 10]);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => $inWarehouse->id, 'qty' => 3]);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => $inBranch->id, 'qty' => 2]);
    BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'ref_id' => $product->id, 'qty' => 1]);

    effPay($b);

    $prep = WarehouseTask::where('type', WarehouseTaskType::Prep)->sole();
    $ret = WarehouseTask::where('type', WarehouseTaskType::Return)->sole();
    expect($prep->status)->toBe(WarehouseTaskStatus::New)
        ->and($prep->due_at->format('Y-m-d H:i'))->toBe('2027-06-19 19:00')
        ->and($prep->number)->toBe('T-'.$prep->id)
        ->and($ret->status)->toBe(WarehouseTaskStatus::Awaiting)
        ->and($ret->due_at->format('Y-m-d H:i'))->toBe('2027-06-20 23:00')
        ->and($prep->items->map(fn ($i) => [class_basename($i->item_type), $i->item_id, $i->qty])->all())
        ->toBe([['InventoryItem', $inWarehouse->id, 3]])   // a product is sold: never prepared as a loan nor returned (prototype)
        ->and($ret->items()->count())->toBe(1);
});

it('US-036 no warehouse line: no task and no N-17', function () {
    effPay(effDraft());

    expect(WarehouseTask::count())->toBe(0)->and(Notification::where('code', 'N-17')->count())->toBe(0);
});

/* ---------- stock (A-51) ---------- */

it('US-036 ready products of an event booking leave the stock with a «sale» movement and an audit line', function () {
    $b = effDraft();
    $ready = Product::factory()->create(['quantity' => 10]);
    $mto = Product::factory()->madeToOrder()->create();
    BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'ref_id' => $ready->id, 'qty' => 3]);
    BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'ref_id' => $mto->id, 'qty' => 2]);

    effPay($b);

    expect($ready->fresh()->quantity)->toBe(7)
        ->and($mto->fresh()->quantity)->toBe(0)
        ->and(InventoryMovement::where('reason', InventoryMovement::SALE)->sole()->only(['movable_id', 'qty_change', 'reference']))
        ->toBe(['movable_id' => $ready->id, 'qty_change' => -3, 'reference' => $b->number])
        ->and(collect(AuditLog::where('entity_id', $ready->id)->where('action', 'adjust_qty')->sole()->changes)->pluck('to', 'field')->all())
        ->toMatchArray(['الكمية' => '7', 'الحجز' => $b->number]);
});

/* ---------- commission (BR-150) ---------- */

it('US-036 no commission when the creator is AD or SA', function () {
    foreach ([Role::AD, Role::SA] as $role) {
        $u = User::factory()->role($role)->create();
        effPay(effDraft([], $u), 100_000, $u);
    }

    expect(Commission::count())->toBe(0)->and(Booking::where('status', BookingStatus::Confirmed)->count())->toBe(2);
});

it('US-036 no commission for a rental booking', function () {
    $b = effDraft(['type' => 'rental', 'event_type_id' => null, 'starts_at' => null, 'ends_at' => null,
        'delivery_at' => '2027-06-20 10:00', 'return_at' => '2027-06-22 10:00']);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => InventoryItem::factory()->create()->id]);

    effPay($b);

    expect($b->fresh()->status)->toBe(BookingStatus::Confirmed)->and(Commission::count())->toBe(0)
        ->and(WarehouseTask::where('type', 'prep')->sole()->due_at->format('Y-m-d H:i'))->toBe('2027-06-19 10:00')
        ->and(WarehouseTask::where('type', 'return')->sole()->due_at->format('Y-m-d H:i'))->toBe('2027-06-22 10:00');
});

it('US-036 the commission uses the rate in force on the confirmation day', function () {
    Settings::put('commission_rate', '350');   // 3.5%

    effPay(effDraft(['final_price_fils' => 1_000_000]));

    expect(Commission::sole()->rate)->toBe(350)->and(Commission::sole()->amount_fils)->toBe(35_000);
});

/* ---------- payables ---------- */

it('US-036 a supplier line with no cost makes no payable but still tells the supplier', function () {
    $supplier = Supplier::factory()->create(['phone' => '962796666666']);
    $b = effDraft();
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'supplier_id' => $supplier->id, 'cost_fils' => 0]);

    effPay($b);

    expect(Payable::count())->toBe(0)->and(Message::where('template_code', 'N-10')->count())->toBe(1);
});

it('US-036 the effects run once: a draft confirmed then paid again adds nothing', function () {
    $b = effDraft(['customer_id' => Customer::factory()->create(['phone' => '962795555555'])->id]);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => InventoryItem::factory()->create()->id]);

    effPay($b);
    effPay($b->fresh(), 50_000);

    expect(Message::where('template_code', 'N-01')->count())->toBe(1)
        ->and(WarehouseTask::count())->toBe(2)->and(Commission::count())->toBe(1);
});

it('US-036 the prep and return due dates are computed in one place', function () {
    $b = effDraft();

    expect(ConfirmationEffects::prepDueAt($b)->format('Y-m-d H:i'))->toBe('2027-06-19 19:00')
        ->and(ConfirmationEffects::returnDueAt($b)->format('Y-m-d H:i'))->toBe('2027-06-20 23:00');
});
