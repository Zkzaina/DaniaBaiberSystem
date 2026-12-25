<?php

/*
 * US-084 · Pay part of a booking with loyalty points (BKG-10, BR-193). AC-1 to AC-5 are the story's criteria. The team
 * review adds: the method is offered wherever customer credit is (BKG-03, BKG-04, BKG-06, BKG-12, A-106), E-127 below the
 * minimum, whole points only, the deduction in the same transaction as the payment, and no box for the payment.
 */

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\FineWindow;
use App\Livewire\Bookings\HennaBookingForm;
use App\Livewire\Bookings\PaymentForm;
use App\Livewire\Bookings\SaleBookingForm;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Support\BookingBalance;
use App\Support\CashBox;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use App\Support\RevenueEntries;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $this->souq->id]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create();
});

/** A confirmed booking of 100 JOD unless told otherwise; the customer may be null (AC-4). */
function redeemBooking(int $priceFils = 100_000, array $attrs = []): Booking
{
    return Booking::factory()->create(array_merge([
        'branch_id' => test()->souq->id,
        'status' => BookingStatus::Confirmed,
        'final_price_fils' => $priceFils,
        'paid_fils' => 0,
        'customer_id' => test()->customer->id,
    ], $attrs));
}

/** Gives the customer points as the points book holds them (an earning, a row of the ledger). */
function redeemGivePoints(Customer $c, int $points): void
{
    PointsEntry::create([
        'customer_id' => $c->id, 'kind' => PointsKind::Earned, 'points' => $points,
        'earn_amount_fils' => 10_000, 'points_per_jod' => 10, 'note' => 'اختبار', 'created_by' => test()->em->id,
    ]);
}

function redeemPay(Booking $b, string $amount)
{
    return Livewire::actingAs(test()->em)->test(PaymentForm::class, ['booking' => $b])
        ->set('amount', $amount)
        ->set('method', 'loyalty_points')
        ->call('save');
}

function redeemBoxTotals(): array
{
    return CashBox::summary(test()->souq->id, CarbonImmutable::parse('2026-12-25', 'Asia/Amman'));
}

test('US-084 AC-1 with 8 points and a minimum of 10, «نقاط الولاء» is not offered in BKG-10', function () {
    redeemGivePoints($this->customer, 8);
    $b = redeemBooking();

    $component = Livewire::actingAs($this->em)->test(PaymentForm::class, ['booking' => $b]);

    expect($component->instance()->methods())->not->toHaveKey('loyalty_points');
});

test('US-084 AC-2 with 30 points at 10 per JOD, 3.05 JOD shows E-129 and 4 JOD shows E-128', function () {
    redeemGivePoints($this->customer, 30);
    $b = redeemBooking();

    $fractional = redeemPay($b, '3.050');
    expect($fractional->errors()->first('amount'))->toBe(msg('E-129', ['قيمة_النقطة' => '0.100']));
    expect(BookingPayment::query()->count())->toBe(0);

    $tooMuch = redeemPay($b, '4');
    expect($tooMuch->errors()->first('method'))->toBe(msg('E-128', ['الرصيد' => 30, 'القيمة' => Money::number(3000)]));
    expect(BookingPayment::query()->count())->toBe(0);
    expect(LoyaltyPoints::balanceOf($this->customer->id))->toBe(30);
});

test('US-084 AC-3 with 250 points, 20 JOD by points leaves 50 points and 80 JOD remaining, and no box total changes', function () {
    redeemGivePoints($this->customer, 250);
    $b = redeemBooking();
    $before = redeemBoxTotals();

    redeemPay($b, '20')->assertHasNoErrors();

    expect(LoyaltyPoints::balanceOf($this->customer->id))->toBe(50);
    expect(BookingBalance::remaining($b->fresh()))->toBe(80_000);
    expect(redeemBoxTotals())->toBe($before);

    $payment = BookingPayment::query()->where('booking_id', $b->id)->firstOrFail();
    expect($payment->method)->toBe(PaymentMethod::LoyaltyPoints)
        ->and($payment->points_used)->toBe(200)
        ->and($payment->points_per_jod)->toBe(10);

    $tx = Transaction::query()->findOrFail($payment->transaction_id);
    expect($tx->status)->toBe(TransactionStatus::Pending)
        ->and($tx->branch_id)->toBe($this->souq->id);

    $used = PointsEntry::query()->where('kind', PointsKind::Redeemed->value)->firstOrFail();
    expect($used->points)->toBe(-200)
        ->and($used->points_per_jod)->toBe(10)
        ->and($used->payment_id)->toBe($payment->id)
        ->and($used->note)->toBe('استخدام في الحجز '.$b->number);
});

test('US-084 AC-4 a booking without a customer does not offer «نقاط الولاء»', function () {
    redeemGivePoints($this->customer, 500);
    $b = redeemBooking(attrs: ['customer_id' => null]);

    $component = Livewire::actingAs($this->em)->test(PaymentForm::class, ['booking' => $b]);

    expect($component->instance()->methods())->not->toHaveKey('loyalty_points');
});

test('US-084 AC-5 a points amount above the remaining balance shows E-102 with the remaining amount', function () {
    redeemGivePoints($this->customer, 1_000);
    $b = redeemBooking();

    $component = redeemPay($b, '150');

    expect($component->errors()->first('amount'))->toBe(msg('E-102', ['المتبقي' => Money::number(100_000)]));
    expect(BookingPayment::query()->count())->toBe(0);
});

test('US-084 E-127 an amount below the minimum (0.5 JOD is 5 points, minimum 10) is refused', function () {
    redeemGivePoints($this->customer, 30);
    $b = redeemBooking();

    $component = redeemPay($b, '0.5');

    expect($component->errors()->first('amount'))->toBe(msg('E-127', ['الحد' => 10, 'الرصيد' => 30]));
    expect(BookingPayment::query()->count())->toBe(0);
});

test('US-084 the balance is read after each payment, so the same points cannot be spent twice', function () {
    redeemGivePoints($this->customer, 250);
    $b = redeemBooking();

    redeemPay($b, '20')->assertHasNoErrors();
    // 50 points are left; 6 JOD would need 60
    $second = redeemPay($b, '6');

    expect($second->errors()->first('method'))->toBe(msg('E-128', ['الرصيد' => 50, 'القيمة' => Money::number(5000)]));
    expect(LoyaltyPoints::balanceOf($this->customer->id))->toBe(50);
});

test('US-084 a points payment earns no points when its entry is confirmed (BR-194)', function () {
    redeemGivePoints($this->customer, 250);
    $b = redeemBooking();
    redeemPay($b, '20')->assertHasNoErrors();
    $tx = Transaction::query()->where('method', PaymentMethod::LoyaltyPoints->value)->firstOrFail();

    RevenueEntries::confirm($tx->id, $this->ad);

    expect(PointsEntry::query()->where('kind', PointsKind::Earned->value)->count())->toBe(1)   // only the earlier give
        ->and(LoyaltyPoints::balanceOf($this->customer->id))->toBe(50);
});

test('US-084 the method is offered in the other forms that offer customer credit (BKG-03, BKG-04, BKG-06, BKG-12)', function () {
    redeemGivePoints($this->customer, 52);
    $label = 'نقاط الولاء (52 نقطة = 5.200 د.أ)';

    $event = Livewire::actingAs($this->em)->test(EventBookingForm::class)->set('customer_id', (string) $this->customer->id);
    expect($event->instance()->payMethods())->toHaveKey('loyalty_points', $label);

    $henna = Livewire::actingAs($this->em)->test(HennaBookingForm::class)->set('customer_id', (string) $this->customer->id);
    expect($henna->instance()->payMethods())->toHaveKey('loyalty_points', $label);

    $sale = Livewire::actingAs($this->em)->test(SaleBookingForm::class)->set('customer_id', (string) $this->customer->id);
    expect($sale->instance()->payMethods())->toHaveKey('loyalty_points', $label);

    $b = redeemBooking();
    Livewire::actingAs($this->em)->test(FineWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->set('collection', 'now')
        ->assertSeeHtml('data-method="loyalty_points"');
});
