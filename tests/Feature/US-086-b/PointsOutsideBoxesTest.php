<?php

/*
 * US-086-b · Show points payments outside the boxes and as a cost in profit (FIN-04, BKG-07, BR-198). AC-1 to AC-3 are the
 * story's criteria. The review changes: the profit subtracts the points used (BKG-07 «− خصم نقاط الولاء»), points, credit,
 * security-fine and opening receipts stay out of every box total, and the commission and the henna share use the final price.
 *
 * AC-1 is tested for the profit (80 JOD) and for its RPT-04 part (section 4 «نقاط الولاء» outside the boxes, section 6
 * points discount), which US-079 built on RevenueReport.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CreditDirection;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingProfit;
use App\Support\CashBox;
use App\Support\ConfirmationEffects;
use App\Support\HennaShare;
use App\Support\PaymentRecorder;
use App\Support\Reports\RevenueReport;
use App\Support\RevenueEntries;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ليان', 'branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create(['name' => 'سارة الخطيب']);
    $this->at = CarbonImmutable::parse('2026-12-25 09:00', AmmanTime::ZONE);
});

/** A confirmed event of the test customer, created by the EM (the commission owner). */
function outsideEvent(int $final = 100_000): Booking
{
    return Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => $final,
        'customer_id' => test()->customer->id, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
}

/** Records a payment the way the forms do; returns its revenue entry. */
function outsidePay(Booking $b, int $amount, PaymentMethod $method = PaymentMethod::Cash): Transaction
{
    [$payment] = PaymentRecorder::record($b->id, [
        'amount' => $amount, 'method' => $method, 'branch_id' => test()->souq->id, 'paid_at' => test()->at,
        'received_by' => test()->ad->id, 'reference_no' => null, 'note' => null,
    ], test()->ad);

    return $payment->transaction;
}

/** Gives the customer points as the points book holds them. */
function outsideGivePoints(int $points): void
{
    PointsEntry::create([
        'customer_id' => test()->customer->id, 'kind' => PointsKind::Earned, 'points' => $points,
        'earn_amount_fils' => 10_000, 'points_per_jod' => 10, 'note' => 'اختبار', 'created_by' => test()->em->id,
    ]);
}

function outsideDay(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-25', AmmanTime::ZONE);
}

test('US-086-b AC-1 a 100 JOD booking paid 20 JOD by points and 80 JOD in cash has a booking profit of 80 JOD', function () {
    outsideGivePoints(250);
    $b = outsideEvent();
    $points = outsidePay($b, 20_000, PaymentMethod::LoyaltyPoints);
    $cash = outsidePay($b, 80_000);
    RevenueEntries::confirm($points->id, test()->ad);
    RevenueEntries::confirm($cash->id, test()->ad);

    $profit = BookingProfit::of($b->fresh());

    expect($profit['price'])->toBe(100_000)
        ->and($profit['pts'])->toBe(20_000)   // «− خصم نقاط الولاء» in BKG-07
        ->and($profit['total'])->toBe(80_000);
    expect(CashBox::summary(test()->souq->id, outsideDay())['rows']['cash']['in'])->toBe(80_000);   // the confirmed receipts
});

test('US-086-b AC-1 RPT-04 shows the 20 JOD by points in section 4 outside the boxes and the 20 JOD discount in section 6, profit 80 JOD', function () {
    outsideGivePoints(250);
    $b = outsideEvent();
    // the report lists bookings by their list day (starts_at), so the event needs a time on the day
    Booking::query()->whereKey($b->id)->update([
        'starts_at' => CarbonImmutable::parse('2026-12-25 19:00', AmmanTime::ZONE),
        'ends_at' => CarbonImmutable::parse('2026-12-25 22:00', AmmanTime::ZONE),
    ]);
    $points = outsidePay($b, 20_000, PaymentMethod::LoyaltyPoints);
    $cash = outsidePay($b, 80_000);
    RevenueEntries::confirm($points->id, test()->ad);
    RevenueEntries::confirm($cash->id, test()->ad);

    $report = RevenueReport::build(outsideDay(), outsideDay(), test()->souq->id, false, []);

    $byPoints = collect($report['sections']['methods']['rows'])->first(fn ($r) => str_starts_with($r['label'], 'نقاط الولاء'));
    expect($byPoints['received']['fils'])->toBe(20_000)
        ->and($report['cards']['received'])->toBe(80_000);   // points are outside the boxes (KPI-05)

    expect($report['sections']['profit']['rows'])->toHaveCount(1)
        ->and($report['sections']['profit']['rows'][0]['points'])->toBe(20_000)
        ->and($report['sections']['profit']['rows'][0]['profit'])->toBe(80_000);
});

test('US-086-b AC-1 a pending points payment still lowers the booking profit', function () {
    outsideGivePoints(250);
    $b = outsideEvent();
    outsidePay($b, 20_000, PaymentMethod::LoyaltyPoints);   // pending, not cancelled: it still lowers the profit

    expect(BookingProfit::of($b->fresh())['pts'])->toBe(20_000);
});

test('US-086-b AC-2 points, customer credit, security fines and opening balances stay out of the box totals of the day', function () {
    outsideGivePoints(250);
    CreditEntry::create([
        'customer_id' => test()->customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 30_000,
        'note' => 'اختبار', 'created_by' => test()->em->id,
    ]);
    $b = outsideEvent();
    $cash = outsidePay($b, 50_000);
    RevenueEntries::confirm($cash->id, test()->ad);

    $points = outsidePay($b, 20_000, PaymentMethod::LoyaltyPoints);
    RevenueEntries::confirm($points->id, test()->ad);
    $credit = outsidePay($b, 10_000, PaymentMethod::CustomerCredit);
    RevenueEntries::confirm($credit->id, test()->ad);
    // a fine taken from the security and an opening balance: booking payments that never move a box
    foreach ([PaymentMethod::FromSecurity, PaymentMethod::Opening] as $method) {
        Transaction::create([
            'number' => 'TX-T-'.$method->value, 'direction' => TransactionDirection::In, 'kind' => 'test', 'method' => $method,
            'amount_fils' => 5_000, 'branch_id' => test()->souq->id, 'tx_at' => test()->at, 'box_date' => outsideDay()->toDateString(),
            'booking_id' => $b->id, 'status' => TransactionStatus::Confirmed, 'created_by' => test()->ad->id,
        ]);
    }

    $summary = CashBox::summary(test()->souq->id, outsideDay());
    expect($summary['rows']['cash']['in'])->toBe(50_000)
        ->and($summary['total']['in'])->toBe(50_000)   // the box total: only the cash receipt
        ->and($summary['rows'])->not->toHaveKey('loyalty_points')
        ->and($summary['rows'])->not->toHaveKey('customer_credit');
});

test('US-086-b AC-3 a booking partly paid by points has its commission on the final price, not lowered by the points', function () {
    outsideGivePoints(250);
    $b = outsideEvent();
    ConfirmationEffects::apply($b, test()->ad);   // the commission line of the confirmation
    $before = Commission::query()->where('booking_id', $b->id)->firstOrFail();

    outsidePay($b, 20_000, PaymentMethod::LoyaltyPoints);

    $after = Commission::query()->where('booking_id', $b->id)->firstOrFail();
    expect((int) $after->base_fils)->toBe(100_000)
        ->and((int) $after->amount_fils)->toBe((int) $before->amount_fils);
});

test('US-086-b AC-3 a henna share of a day counts the final price, not lowered by a points payment', function () {
    outsideGivePoints(250);
    $day = '2026-12-25';
    $h = Booking::factory()->henna()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => 100_000,
        'customer_id' => test()->customer->id, 'created_by' => test()->em->id, 'event_date' => $day,
        'type' => BookingType::Henna,
    ]);
    HennaShare::refresh(test()->em->id, $day);
    $before = Commission::query()->where('user_id', test()->em->id)->where('kind', 'henna')->firstOrFail();

    outsidePay($h, 20_000, PaymentMethod::LoyaltyPoints);
    HennaShare::refresh(test()->em->id, $day);

    $after = Commission::query()->where('user_id', test()->em->id)->where('kind', 'henna')->firstOrFail();
    expect((int) $after->base_fils)->toBe(100_000)
        ->and((int) $after->amount_fils)->toBe((int) $before->amount_fils);
});
