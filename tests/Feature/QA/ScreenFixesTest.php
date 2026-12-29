<?php

/*
 * QA of 28-12-2026: information that was missing or wrong on finished screens. Each test names the story of its screen.
 */

use App\Enums\BookingStatus;
use App\Enums\FineCollection;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\ProductKind;
use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\HandoverWindow;
use App\Livewire\Customers\CustomerPage;
use App\Livewire\Finance\PayablesPage;
use App\Livewire\Messages\MessagesPage;
use App\Livewire\Reports\RevenueReportPage;
use App\Livewire\Search\GlobalSearch;
use App\Livewire\Warehouse\ShipmentPage;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\FreelancerRole;
use App\Models\InventoryItem;
use App\Models\Message;
use App\Models\Package;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\AmmanTime;
use App\Support\BookingConfirmation;
use App\Support\BookingFines;
use App\Support\EventReminders;
use App\Support\PayablePayments;
use App\Support\SecurityDeposits;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ليان', 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create(['name' => 'سارة', 'phone' => '962790000020']);
    $this->at = CarbonImmutable::parse('2026-12-28 09:00', AmmanTime::ZONE);
    $this->actingAs($this->ad);
});

afterEach(fn () => Settings::forget());

function scrEvent(array $over = []): Booking
{
    return Booking::factory()->event()->create($over + [
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => 100_000, 'paid_fils' => 0,
        'customer_id' => test()->customer->id, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
        'event_type_id' => EventType::factory()->create()->id, 'event_date' => '2027-02-10', 'starts_at' => '2027-02-10 19:00', 'ends_at' => '2027-02-10 23:00',
    ]);
}

it('US-046 QA the hand-over pages open, and the booking keeps when the items went out and came back', function () {
    $b = Booking::factory()->rental()->create(['status' => BookingStatus::Confirmed, 'branch_id' => $this->souq->id]);
    $this->get(route('bkg.deliver', $b->id))->assertOk()->assertSee('تسليم');
    Livewire::test(HandoverWindow::class, ['bookingId' => $b->id, 'version' => $b->version, 'mode' => 'deliver'])->call('confirmAnswer');
    $this->travel(1)->days();
    $this->get(route('bkg.collect', $b->id))->assertOk()->assertSee('استلام');
    Livewire::test(HandoverWindow::class, ['bookingId' => $b->id, 'version' => $b->fresh()->version, 'mode' => 'collect'])->call('confirmAnswer');

    $b = $b->fresh();
    expect($b->delivered_at->toDateString())->toBe('2026-12-28')->and($b->collected_at->toDateString())->toBe('2026-12-29')->and($b->delivered_by)->toBe($this->ad->id);
    Livewire::test(BookingPage::class, ['booking' => $b->id])->call('show', 'warehouse')->assertSeeHtmlInOrder(['data-delivered', '28/12/2026', 'أمل', 'data-collected', '29/12/2026']);
});

it('US-048 QA the summary and the security tab show the deposit, its box and what is left of it, and the fines as a table', function () {
    $b = scrEvent();
    SecurityDeposits::record($b, 50_000, SecurityType::Refundable, PaymentMethod::Cash, $this->souq->id, $this->at, $this->ad, null);
    BookingFines::add($b->fresh(), ['violation_type_id' => ViolationType::create(['name' => 'تأخير', 'sort' => 1, 'is_active' => true])->id, 'amount' => 10_000,
        'note' => 'ساعتان', 'collection' => FineCollection::FromSecurity, 'method' => null, 'branch_id' => null], $this->ad);

    Livewire::test(BookingPage::class, ['booking' => $b->id])->assertSeeHtmlInOrder(['50 د.أ', 'مسترد', 'محتفظ به'])
        ->call('show', 'security')->assertSee('صندوق فرع السوق')->assertSeeHtmlInOrder(['المخصوم للغرامات', '10 د.أ', 'المتبقي للرد', '40 د.أ'])
        ->assertSeeHtmlInOrder(['سجّلها', 'تأخير', 'أمل', 'ساعتان']);
});

it('US-053 QA a security deposit has a receipt, opened from its entry in FIN-01', function () {
    $b = scrEvent();
    SecurityDeposits::record($b, 50_000, SecurityType::Refundable, PaymentMethod::Cash, $this->souq->id, $this->at, $this->ad, null);
    $deposit = SecurityDeposits::current($b);
    $url = route('doc02.security', $deposit->id);

    $this->get(route('fin01'))->assertOk()->assertSee($url, false);
    $this->get($url)->assertOk()->assertSee('إيصال قبض')->assertSee($deposit->transaction->number)->assertSee('تأمين')->assertSee('50 د.أ');
    $this->get(route('doc02.security', 999999))->assertOk()->assertSee(msg('E-904'));
    $this->actingAs($this->wh)->get($url)->assertForbidden();
});

it('US-034-b QA a made-to-order product of a confirmed event has a state that moves one step at a time', function () {
    $product = Product::factory()->create(['kind' => ProductKind::MadeToOrder]);
    $b = scrEvent(['status' => BookingStatus::Draft]);
    $line = BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'ref_id' => $product->id, 'qty' => 1, 'delivery_due_at' => '2026-12-29']);
    expect(BookingPage::canAdvanceProduct($b, $line))->toBeFalse();
    BookingConfirmation::confirm($b, $this->ad);

    Livewire::test(BookingPage::class, ['booking' => $b->id])->call('show', 'lines')->assertSeeHtml('data-advance-product')->call('advanceProduct', $line->id);
    expect($line->fresh()->product_status)->toBe('in_preparation');
});

it('US-034-d QA an external payment of a draft shows in the lines, waiting for the confirmation', function () {
    $b = scrEvent(['status' => BookingStatus::Draft]);
    $b->externalPayments()->create(['name' => 'أجرة القاعة', 'payee' => 'قاعة الورد', 'amount_fils' => 30_000, 'sort_order' => 1]);

    Livewire::test(BookingPage::class, ['booking' => $b->id])->call('show', 'lines')->assertSee('أجرة القاعة')->assertSee('قاعة الورد')->assertSee('تُنشأ عند التأكيد');
});

it('US-037-a QA the message of a staff member of the team belongs to the booking', function () {
    $b = scrEvent(['status' => BookingStatus::Draft]);
    $role = FreelancerRole::create(['name' => 'منسقة', 'sort' => 1, 'is_active' => true]);
    BookingAssignment::create(['booking_id' => $b->id, 'person_type' => PersonType::User, 'user_id' => $this->em->id, 'role_id' => $role->id, 'amount_fils' => 0]);
    BookingConfirmation::confirm($b, $this->ad);

    expect(Message::where('template_code', 'N-27')->sole()->booking_id)->toBe($b->id);
});

it('US-059 QA the shipment shows the note of the order, its expected date and «متأخرة»', function () {
    $purchase = Purchase::factory()->create(['status' => PurchaseStatus::Awaiting, 'expected_date' => '2026-12-26', 'notes' => 'اتركوها عند الباب الخلفي']);

    Livewire::actingAs($this->wh)->test(ShipmentPage::class, ['purchase' => (string) $purchase->id])
        ->assertSee('اتركوها عند الباب الخلفي')->assertSee('26/12/2026')->assertSee('متأخرة');
});

it('US-007 QA the search finds stock, products, services and packages, and opens each', function () {
    $item = InventoryItem::factory()->create(['name' => 'ستارة الورد']);
    $product = Product::factory()->create(['name' => 'شمعة الورد']);
    Service::factory()->create(['name' => 'تنسيق الورد']);
    $package = Package::factory()->create(['name' => 'باقة الورد']);

    $page = Livewire::test(GlobalSearch::class)->set('q', 'الورد')
        ->assertSeeHtmlInOrder(['الأغراض والمنتجات', 'ستارة الورد', 'شمعة الورد', 'الخدمات والكوشات والباقات', 'تنسيق الورد', 'باقة الورد']);
    $id = fn (string $group, string $name) => collect($page->instance()->results)->firstWhere('key', $group)['rows']->firstWhere('name', $name)->id;
    $page->call('open', 'stock', $id('stock', 'شمعة الورد'))->assertRedirect(route('inv04', $product->id));
    $page->call('open', 'stock', $id('stock', 'ستارة الورد'))->assertRedirect(route('inv02', $item->id));
    $page->call('open', 'catalogue', $id('catalogue', 'باقة الورد'))->assertRedirect(route('cat06', $package->id));
});

it('US-079 QA the method filter of the report lists the methods, and a paid figure opens FIN-02 on its period and box', function () {
    Livewire::test(RevenueReportPage::class)->assertSeeHtml('data-method="cash"');

    [$in, $out] = [Payable::factory()->create(['booking_id' => null, 'amount_fils' => 10_000, 'paid_fils' => 0]), Payable::factory()->create(['booking_id' => null, 'amount_fils' => 10_000, 'paid_fils' => 0])];
    PayablePayments::recordMany([['payable' => $in->id, 'amount' => 10_000, 'version' => null, 'method' => 'cash', 'branch' => $this->souq->id, 'paid_at' => $this->at, 'paid_by' => $this->ad->id, 'note' => null]], $this->ad);
    $page = Livewire::withQueryParams(['from' => '2026-12-01', 'to' => '2026-12-31', 'branch' => (string) $this->souq->id])->test(PayablesPage::class);
    expect($page->instance()->listRows->pluck('id')->all())->toBe([$in->id])->and($page->get('quick'))->toBe('all');
});

it('US-066 QA «تحديد الكل» ticks the due payables; the window offers active people and boxes and names each wrong field', function () {
    $due = Payable::factory()->create(['amount_fils' => 10_000, 'paid_fils' => 0]);
    Payable::factory()->create(['amount_fils' => 10_000, 'status' => PayableStatus::Cancelled, 'cancelled_at' => now()]);
    User::factory()->role(Role::EM)->create(['name' => 'سابقة', 'is_active' => false]);
    Branch::create(['name' => 'فرع قديم', 'sort' => 2, 'is_active' => false]);

    $page = Livewire::test(PayablesPage::class)->call('setQuick', 'all')->call('togglePage')->assertSet('selected', [(string) $due->id])->call('togglePage')->assertSet('selected', []);
    expect($page->instance()->payers()->pluck('name')->all())->not->toContain('سابقة')->and($page->instance()->branches()->pluck('name')->all())->toBe(['فرع السوق']);
    $page->call('openPay', $due->id)->set('payTime', '99:99')->set('payAmount', '')->call('confirmPay')
        ->assertHasErrors(['payTime', 'payAmount'])->assertHasNoErrors(['payDate'])->assertSee(msg('E-001'));
});

it('US-060 QA «تحديد الكل» ticks the failed messages only', function () {
    $failed = Message::create(['template_code' => 'N-01', 'recipient_type' => 'customer', 'recipient_id' => $this->customer->id, 'phone' => '962790000020', 'body' => 'x', 'status' => Message::FAILED, 'attempts' => 1]);
    Message::create(['template_code' => 'N-01', 'recipient_type' => 'customer', 'recipient_id' => $this->customer->id, 'phone' => '962790000020', 'body' => 'y', 'status' => Message::LOGGED, 'attempts' => 1]);

    Livewire::test(MessagesPage::class)->call('togglePage')->assertSet('selected', [(string) $failed->id]);
});

it('US-020 QA the customer file shows her reviews and their average, and a sale with its day', function () {
    $b = scrEvent(['status' => BookingStatus::Completed]);
    Review::create(['booking_id' => $b->id, 'stars' => 4, 'comment' => 'شغل مرتب', 'submitted_at' => now()]);
    Booking::factory()->sale()->create(['customer_id' => $this->customer->id, 'branch_id' => $this->souq->id, 'starts_at' => null, 'event_date' => '2026-12-20', 'delivery_at' => null]);

    $page = Livewire::test(CustomerPage::class, ['customer' => $this->customer->id])->assertSee('4.0 ★')->assertSee('20/12/2026')->assertDontSee('بلا موعد');
    $page->call('show', 'reviews')->assertSee('شغل مرتب')->assertSee($b->number);
    $page->call('show', 'points')->assertDontSee('لا توجد تقييمات.');
});

it('US-061-b QA a booking postponed after its reminder gets a new one on its new day', function () {
    Settings::put('event_reminder_time', '08:00');
    $b = scrEvent(['event_date' => '2026-12-28', 'starts_at' => '2026-12-28 19:00', 'ends_at' => '2026-12-28 23:00']);
    EventReminders::runDue(CarbonImmutable::now(AmmanTime::ZONE));
    EventReminders::runDue(CarbonImmutable::now(AmmanTime::ZONE));
    expect(Message::where('template_code', 'N-08')->count())->toBe(1);

    $b->forceFill(['event_date' => '2026-12-30', 'starts_at' => '2026-12-30 19:00', 'ends_at' => '2026-12-30 23:00'])->save();
    $this->travelTo(CarbonImmutable::parse('2026-12-30 08:01', AmmanTime::ZONE));
    EventReminders::runDue(CarbonImmutable::now(AmmanTime::ZONE));
    expect(Message::where('template_code', 'N-08')->count())->toBe(2);
});

it('US-070 QA the reviews send a visitor to the sign-in page', function () {
    auth()->logout();
    $this->get(route('rev01'))->assertRedirect(route('login'));
});
