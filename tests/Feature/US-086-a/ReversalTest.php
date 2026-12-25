<?php

/*
 * US-086-a · Reverse points when payments or bookings are cancelled (FIN-01 #6, BKG-14, BR-197, A-105). AC-1 to AC-3 are the
 * story's criteria. The team review: the deduction is the drop in the booking's points once the payment is removed
 * (earned − floor(remaining qualifying ÷ earn amount)); a pending payment that never earned deducts nothing and shows no
 * W-127; a points payment gives back exactly the points it used; a booking's points come back as points, not credit; the
 * earn amount is the snapshot on the booking's earned line until the team answers.
 */

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\Role;
use App\Livewire\Finance\RevenuePage;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingCancellation;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();   // the settings cache is static: a test that changes one must not leak it
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ليان', 'branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create(['name' => 'سارة الخطيب']);
    $this->at = CarbonImmutable::parse('2026-12-25 09:00', AmmanTime::ZONE);
});

afterEach(fn () => Settings::forget());

/** A confirmed event of 100 JOD for the test customer unless told otherwise. */
function reversalBooking(int $final = 100_000): Booking
{
    return Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => $final,
        'customer_id' => test()->customer->id, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
}

/** Records a payment the way the forms do and returns its revenue entry (pending until confirmed). */
function reversalPay(Booking $b, int $amount, PaymentMethod $method = PaymentMethod::Cash): Transaction
{
    [$payment] = PaymentRecorder::record($b->id, [
        'amount' => $amount, 'method' => $method, 'branch_id' => test()->souq->id, 'paid_at' => test()->at,
        'received_by' => test()->ad->id, 'reference_no' => null, 'note' => null,
    ], test()->ad);

    return $payment->transaction;
}

/** Gives the customer a line of the points book as it holds it (an earning, or a movement that is not tied to a booking). */
function reversalGive(int $points, PointsKind $kind = PointsKind::Earned, ?Booking $b = null): void
{
    PointsEntry::create([
        'customer_id' => test()->customer->id, 'kind' => $kind, 'points' => $points, 'booking_id' => $b?->id,
        'earn_amount_fils' => 10_000, 'points_per_jod' => 10, 'note' => 'اختبار', 'created_by' => test()->em->id,
    ]);
}

function reversalBalance(): int
{
    return LoyaltyPoints::signedBalanceOf(test()->customer->id);
}

/** The text of the C-403 window for a revenue entry, as FIN-01 builds it. */
function reversalWindow(Transaction $tx): string
{
    return Livewire::actingAs(test()->ad)->test(RevenuePage::class)->instance()->cancelText($tx->id);
}

function reversalLineOf(Transaction $tx, PointsKind $kind): ?PointsEntry
{
    return PointsEntry::query()->where('transaction_id', $tx->id)->where('kind', $kind)->first();
}

test('US-086-a AC-1 a 100 JOD payment that earned 10 points, with a balance of 4, cancels to −6, and W-127 shows in C-403', function () {
    reversalGive(-6, PointsKind::Redeemed);   // the customer's balance is −6 before this payment (no booking)
    $tx = reversalPay(reversalBooking(), 100_000);
    expect(RevenueEntries::confirm($tx->id, test()->ad))->toBeNull();
    expect(reversalBalance())->toBe(4);

    $window = reversalWindow($tx);
    expect($window)
        ->toContain(msg('C-403', ['المبلغ' => Money::number(100_000)]))
        ->toContain('إلغاء هذه الدفعة يخصم 10 نقطة من نقاط '.$this->customer->displayName().'،')
        ->toContain('ويصبح رصيده −6 نقطة.');

    expect(RevenueEntries::cancel($tx->id, 'طلب العميل', test()->ad))->toBeNull();
    expect(reversalBalance())->toBe(-6);
    expect(reversalLineOf($tx, PointsKind::Deducted)?->points)->toBe(-10);
});

test('US-086-a AC-2 a 20 JOD payment made with points, when its entry is cancelled, gives back the 200 points it used', function () {
    reversalGive(250);
    $tx = reversalPay(reversalBooking(), 20_000, PaymentMethod::LoyaltyPoints);
    expect(reversalBalance())->toBe(50);
    expect(reversalWindow($tx))->not->toContain('يخصم');   // no W-127: a points payment takes no points back

    expect(RevenueEntries::cancel($tx->id, 'طلب العميل', test()->ad))->toBeNull();

    expect(reversalBalance())->toBe(250);
    $line = reversalLineOf($tx, PointsKind::ReturnedPayment);
    expect($line?->points)->toBe(200)
        ->and($line?->note)->toBe('إعادة بعد إلغاء دفعة');
});

test('US-086-a AC-3 cancelling the booking gives the points payment back as points, keeps the earned points, and the rest as credit', function () {
    reversalGive(300);
    $b = reversalBooking();
    reversalPay($b, 20_000, PaymentMethod::LoyaltyPoints);   // 200 points out: 300 → 100
    $cash = reversalPay($b, 30_000);
    expect(RevenueEntries::confirm($cash->id, test()->ad))->toBeNull();   // earns 3
    expect(reversalBalance())->toBe(103);

    BookingCancellation::cancel($b->fresh(), (int) $b->fresh()->version, 'طلب العميل', test()->ad);

    expect(reversalBalance())->toBe(303);   // the 200 come back, the 3 earned stay
    expect(PaymentRecorder::creditOf($this->customer->id))->toBe(30_000);   // the cash part, not the points part
    expect(PointsEntry::query()->where('booking_id', $b->id)->where('kind', PointsKind::Earned)->sum('points'))->toEqual(3);
    $back = PointsEntry::query()->where('booking_id', $b->id)->where('kind', PointsKind::ReturnedBooking)->first();
    expect($back?->points)->toBe(200)
        ->and($back?->note)->toBe('إعادة من إلغاء الحجز '.$b->number);
});

test('US-086-a a points payment is given back once: cancelling its entry after the booking was cancelled gives nothing more', function () {
    reversalGive(300);
    $b = reversalBooking();
    $tx = reversalPay($b, 20_000, PaymentMethod::LoyaltyPoints);
    BookingCancellation::cancel($b->fresh(), (int) $b->fresh()->version, 'طلب العميل', test()->ad);
    expect(reversalBalance())->toBe(300);

    expect(RevenueEntries::cancel($tx->id, 'طلب العميل', test()->ad))->toBeNull();

    expect(reversalBalance())->toBe(300);
    expect(reversalLineOf($tx, PointsKind::ReturnedPayment))->toBeNull();
});

test('US-086-a a pending payment that never earned points deducts nothing and shows no W-127', function () {
    reversalGive(40);
    $tx = reversalPay(reversalBooking(), 100_000);   // pending: not confirmed, so no points yet

    expect(reversalWindow($tx))->not->toContain('يخصم');
    expect(RevenueEntries::cancel($tx->id, 'طلب العميل', test()->ad))->toBeNull();

    expect(reversalBalance())->toBe(40);
});

test('US-086-a cancelling one of two confirmed payments takes back only the points that payment earned', function () {
    $b = reversalBooking();
    $first = reversalPay($b, 50_000);
    RevenueEntries::confirm($first->id, test()->ad);   // earns 5
    $second = reversalPay($b, 50_000);
    RevenueEntries::confirm($second->id, test()->ad);   // earns 5
    expect(reversalBalance())->toBe(10);

    expect(reversalWindow($first))->toContain('يخصم 5 نقطة');
    expect(RevenueEntries::cancel($first->id, 'طلب العميل', test()->ad))->toBeNull();

    expect(reversalBalance())->toBe(5);
});

test('US-086-a the deduction uses the earn amount on the booking\'s earned line, even after the setting changed', function () {
    $b = reversalBooking();
    $first = reversalPay($b, 50_000);
    RevenueEntries::confirm($first->id, test()->ad);   // earns 5 at 10000 fils a point
    $second = reversalPay($b, 50_000);
    RevenueEntries::confirm($second->id, test()->ad);   // earns 5
    Settings::put('points_earn_amount', '20000');

    expect(RevenueEntries::cancel($first->id, 'طلب العميل', test()->ad))->toBeNull();

    // the snapshot (10000) gives 5 points still earned by the second payment: 10 − 5 = 5 taken back, not 8
    expect(reversalBalance())->toBe(5);
});
