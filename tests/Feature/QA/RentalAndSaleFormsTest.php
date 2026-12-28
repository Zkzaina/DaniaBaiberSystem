<?php

/*
 * QA of 28-12-2026: BKG-05 and BKG-06 with every section of the prototype (transport, supplier items, other requests, external
 * payments, suggested price, deposit, security deposit, photos), and the edit of a confirmed rental or sale (US-087).
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\PaymentKind;
use App\Enums\PersonType;
use App\Enums\ProductKind;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Bookings\RentalBookingForm;
use App\Livewire\Bookings\SaleBookingForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\InventoryItem;
use App\Models\Message;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingLines;
use App\Support\SecurityDeposits;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create(['phone' => '962790000020']);
    $this->supplier = Supplier::factory()->create(['name' => 'مورد الخيم', 'phone' => '962790000021']);
    $this->type = EventType::factory()->create(['name' => 'خطوبة']);
    $this->chairs = InventoryItem::factory()->withPrices(5_000)->create(['name' => 'كرسي', 'quantity' => 10]);
    $this->actingAs($this->em);
});

afterEach(fn () => Settings::forget());

function partRow(string $type, string $name, int $qty, int $unit, array $over = []): array
{
    return $over + ['id' => null, 'type' => $type, 'ref_id' => null, 'name' => $name, 'qty' => $qty, 'unit' => $unit, 'edited' => false, 'options' => null, 'note' => null, 'due' => null];
}

/** A rental of 10 chairs, a tent from a supplier (30, costs 20), another request (5) and an external payment (12). */
function partRental()
{
    $form = Livewire::test(RentalBookingForm::class)->set('customer_id', test()->customer->id)->set('event_type_id', (string) test()->type->id)
        ->set('pickup_date', '02/01/2027')->set('pickup_time', '10:00');
    foreach ([
        partRow(LineType::InventoryItem->value, 'كرسي', 10, 5_000, ['ref_id' => test()->chairs->id]),
        partRow(LineType::ExternalItem->value, 'خيمة', 1, 30_000, ['supplier' => test()->supplier->id, 'supplier_name' => 'مورد الخيم', 'cost' => 20_000, 'pickup' => '2027-01-01 10:00', 'back' => '2027-01-04 10:00']),
        partRow(LineType::OtherRequest->value, 'تركيب', 1, 5_000),
        partRow(BookingLines::EXTERNAL_PAYMENT, 'أجرة شحن', 1, 12_000, ['payee' => 'شركة النقل']),
    ] as $row) {
        $form->call('saveLine', $row);
    }

    return $form;
}

it('US-046 QA the return starts a day after the pickup, and the final price follows the suggested one without the external payment', function () {
    partRental()->assertSet('return_date', '03/01/2027')->assertSet('return_time', '10:00')->assertSet('final_price', '85')
        ->assertSeeHtmlInOrder(['المواصلات', 'طلبات أخرى ومدفوعات خارجية', 'الدفع والتأمين', 'ملاحظات وصور'])
        ->set('final_price', '80')->assertSee('أقل من المقترح')->call('acceptSuggested')->assertSet('final_price', '85');
});

it('US-046 QA «حفظ وتأكيد» needs the deposit (E-101), within the price (E-102) and an open box (E-401)', function () {
    $form = partRental()->call('checkConfirm')->assertHasErrors(['deposit'])->assertSee(msg('E-101'));
    $form->set('deposit', '90')->call('saveConfirm')->assertHasErrors(['deposit'])->assertSee(msg('E-102', ['المتبقي' => '85']));
    CashClosing::create(['branch_id' => $this->souq->id, 'closing_date' => '2026-12-28', 'closed_by' => $this->em->id, 'closed_at' => now()]);
    $form->set('deposit', '20')->call('saveConfirm')->assertHasErrors(['cash_branch_id']);
    expect(Booking::count())->toBe(0);
});

it('US-046 QA the confirmation records the deposit and the security deposit, and makes the payables of the supplier and the external payment', function () {
    partRental()->set('deposit', '20')->set('securityOpen', true)->set('security', '50')->call('checkConfirm')->assertHasErrors(['security_type'])
        ->set('security_type', 'refundable')->set('map_url', 'https://maps.example/x')->call('saveConfirm')->assertHasNoErrors();

    $b = Booking::sole();
    expect($b->status)->toBe(BookingStatus::Confirmed)->and($b->event_type_id)->toBe($this->type->id)->and($b->map_url)->toBe('https://maps.example/x')
        ->and((int) $b->paid_fils)->toBe(20_000)->and($b->payments()->sole()->kind)->toBe(PaymentKind::Deposit)
        ->and(SecurityDeposits::current($b)->type)->toBe(SecurityType::Refundable)
        ->and(Transaction::count())->toBe(2)
        ->and($b->payables()->pluck('amount_fils')->sort()->values()->all())->toBe([12_000, 20_000])
        ->and(BookingBalance::remaining($b))->toBe(65_000);
});

it('US-046 QA a draft keeps the security deposit unrecorded and opens again with all its parts', function () {
    partRental()->set('securityOpen', true)->set('security', '50')->set('security_type', 'refundable')->call('saveDraft')->assertHasNoErrors();
    $b = Booking::sole();
    expect($b->status)->toBe(BookingStatus::Draft)->and(Transaction::count())->toBe(0);

    Livewire::test(RentalBookingForm::class, ['booking' => $b->id])->assertSet('security', '50')->assertSet('securityOpen', true)
        ->assertSee('خيمة')->assertSee('أجرة شحن')->call('removeSecurity')->assertSet('security', '')->call('saveDraft')->assertHasNoErrors();
    expect(SecurityDeposits::current($b->fresh()))->toBeNull();
});

it('US-046 QA a freelancer drives the rental: BKG-09 opens, and changing to «بدون» leaves no one on the booking', function () {
    $role = FreelancerRole::create(['name' => 'سائق', 'sort' => 1, 'is_active' => true]);
    $tarek = Freelancer::factory()->withRole($role, 15_000)->create(['name' => 'طارق']);
    $row = ['id' => null, 'kind' => PersonType::Freelancer->value, 'person_id' => $tarek->id, 'role' => 'سائق', 'amount' => '15', 'color_id' => null, 'note' => ''];

    $form = partRental()->set('transport_type', 'driver')->call('checkDraft')->assertHasErrors(['transport_key'])
        ->set('transport_key', 'freelancer:'.$tarek->id)->assertSet('teamWindow.prefill.role', 'سائق')
        ->call('saveTeamRow', $row)->call('saveDraft')->assertHasNoErrors();
    $b = Booking::sole();
    expect($b->assignments()->sole()->freelancer_id)->toBe($tarek->id)->and($b->driver_assignment_id)->not->toBeNull();

    Livewire::test(RentalBookingForm::class, ['booking' => $b->id])->assertSet('transport_key', 'freelancer:'.$tarek->id)
        ->set('transport_type', 'none')->call('saveDraft')->assertHasNoErrors();
    expect($b->fresh()->assignments()->count())->toBe(0)->and($b->fresh()->driver_assignment_id)->toBeNull();
});

it('US-087 QA the new date of a confirmed rental reaches the customer and the supplier, and its tasks move; the lines stay', function () {
    partRental()->set('deposit', '20')->call('saveConfirm')->assertHasNoErrors();
    $b = Booking::sole();
    $this->wa->sent = [];
    expect(BookingsPage::editUrl($b))->toBe(route('bkg05', $b->id));

    $form = Livewire::test(RentalBookingForm::class, ['booking' => $b->id])->assertSet('editing', true)->assertDontSeeHtml('data-act="edit-line"')
        ->set('pickup_date', '05/01/2027')->set('return_date', '07/01/2027');
    expect($form->instance()->checkChanges())->toBe([$this->customer->name, 'مورد الخيم']);
    $form->call('saveChanges')->assertHasNoErrors()->assertRedirect(route('bkg07', $b->id));

    $b = $b->fresh();
    expect($b->delivery_at->format('Y-m-d H:i'))->toBe('2027-01-05 10:00')->and($b->return_at->format('Y-m-d H:i'))->toBe('2027-01-07 10:00')
        ->and($b->status)->toBe(BookingStatus::Confirmed)->and($b->items()->count())->toBe(3)
        ->and(Message::where('booking_id', $b->id)->whereIn('template_code', ['N-07', 'N-11'])->count())->toBe(2)
        ->and(WarehouseTask::where('booking_id', $b->id)->orderBy('id')->get()->map(fn ($t) => $t->due_at->toDateString())->all())->toBe(['2027-01-04', '2027-01-07']);
});

it('US-087 QA two open copies of a confirmed rental: the second save says E-905', function () {
    partRental()->set('deposit', '20')->call('saveConfirm');
    $b = Booking::sole();
    [$one, $two] = [Livewire::test(RentalBookingForm::class, ['booking' => $b->id]), Livewire::test(RentalBookingForm::class, ['booking' => $b->id])];
    $one->set('notes', 'أول')->set('delivery_method', 'delivery')->set('address', 'إربد، شارع الثلاثين')->call('saveChanges')->assertHasNoErrors();
    expect(json_encode(AuditLog::where('entity_id', $b->id)->where('entity_type', Booking::class)->latest('id')->first()?->changes, JSON_UNESCAPED_UNICODE))->toContain('طريقة التسليم')->toContain('توصيل')->toContain('شارع الثلاثين');
    $two->set('notes', 'ثاني')->call('saveChanges')->assertDispatched('dania-toast', fn ($n, $p) => $p['text'] === msg('E-905'));
    expect($b->fresh()->notes)->toBe('أول');
});

it('US-087 QA a sale keeps its stock and lines, and a price below what was paid goes to her credit', function () {
    $candle = Product::factory()->create(['name' => 'شمعة', 'kind' => ProductKind::Ready, 'quantity' => 10]);
    Livewire::test(SaleBookingForm::class)->set('customer_id', $this->customer->id)->set('event_type_id', (string) $this->type->id)
        ->call('saveLine', partRow(LineType::Product->value, 'شمعة', 2, 10_000, ['ref_id' => $candle->id]))
        ->call('saveLine', partRow(LineType::OtherRequest->value, 'تغليف', 1, 5_000))
        ->set('paid_now', '25')->set('pay_method', 'cliq')->set('reference_no', 'REF-7')->set('complete_now', false)
        ->call('save')->assertHasNoErrors();
    $b = Booking::sole();
    expect($b->event_type_id)->toBe($this->type->id)->and($b->payments()->sole()->reference_no)->toBe('REF-7')->and(BookingsPage::editUrl($b))->toBe(route('bkg06', $b->id));

    $this->get(route('bkg06', $b->id))->assertOk()->assertSee('حفظ التعديلات')->assertDontSee('المدفوع الآن');
    Livewire::test(SaleBookingForm::class, ['booking' => $b->id])->set('final_price', '20')->call('saveChanges')->assertHasNoErrors();
    expect((int) $b->fresh()->final_price_fils)->toBe(20_000)->and((int) $candle->fresh()->quantity)->toBe(8)
        ->and(BookingBalance::paid($b->fresh()))->toBe(20_000)->and($b->items()->count())->toBe(2);
});

it('US-044-a QA a copied sale keeps its other requests and external payments', function () {
    $b = Booking::factory()->sale()->create(['branch_id' => $this->souq->id, 'status' => BookingStatus::Completed]);
    BookingLines::syncDraft($b, [
        ['uid' => 'n1', 'parent' => null] + partRow(LineType::OtherRequest->value, 'تغليف', 1, 5_000),
        ['uid' => 'n2', 'parent' => null, 'payee' => null] + partRow(BookingLines::EXTERNAL_PAYMENT, 'توصيل', 1, 3_000),
    ], $this->em, true);

    $form = Livewire::withQueryParams(['copy' => (string) $b->id])->test(SaleBookingForm::class);
    expect(array_column($form->get('lines'), 'name'))->toBe(['تغليف', 'توصيل']);
    $this->get(route('bkg06', $b->id))->assertRedirect(route('bkg07', $b->id));
});

it('US-047 QA the driver of a confirmed sale or rental hears about it once, and gets one payable', function (string $form) {
    $role = FreelancerRole::create(['name' => 'سائق', 'sort' => 1, 'is_active' => true]);
    $tarek = Freelancer::factory()->withRole($role, 15_000)->create(['name' => 'طارق', 'whatsapp' => '962791110002']);
    $row = ['id' => null, 'kind' => PersonType::Freelancer->value, 'person_id' => $tarek->id, 'role' => 'سائق', 'amount' => '15', 'color_id' => null, 'note' => ''];
    $sale = $form === 'sale';
    $page = $sale
        ? Livewire::test(SaleBookingForm::class)->set('customer_id', $this->customer->id)
            ->call('saveLine', partRow(LineType::Product->value, 'شمعة', 1, 10_000, ['ref_id' => Product::factory()->create(['kind' => ProductKind::Ready, 'quantity' => 5])->id]))
        : partRental()->set('deposit', '20');

    $page->set('transport_type', 'driver')->set('transport_key', 'freelancer:'.$tarek->id)->call('saveTeamRow', $row)
        ->call($sale ? 'save' : 'saveConfirm')->assertHasNoErrors();

    $b = Booking::sole();
    expect($b->driver_assignment_id)->not->toBeNull()
        ->and(Message::where('booking_id', $b->id)->where('template_code', 'N-02')->count())->toBe(1)
        ->and($b->payables()->where('amount_fils', 15_000)->count())->toBe(1);
})->with(['sale', 'rental']);
