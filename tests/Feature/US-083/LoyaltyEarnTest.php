<?php

/*
 * US-083 · Earn loyalty points on confirmed payments (FIN-01 #5 «تأكيد» and #7 «تأكيد المحدد»). AC-1 to AC-5 are the
 * story's criteria. The two tests moved here by the team review are at the end: US-011 AC-4 (the earn amount change)
 * and US-015-b AC-3 (an opening balance earns nothing).
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\FineCollection;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Finance\RevenuePage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\AmmanTime;
use App\Support\BookingFines;
use App\Support\LoyaltyPoints;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use App\Support\SecurityDeposits;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ليان', 'branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create();
    $this->at = CarbonImmutable::parse('2026-12-25 09:00', AmmanTime::ZONE);
});

/** A confirmed event; the customer may be null (AC-5). */
function pointsBooking(?Customer $customer, int $final = 100_000): Booking
{
    return Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => $final,
        'customer_id' => $customer?->id, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
}

/** Records a payment the way the forms do and returns its revenue entry (pending until confirmed). */
function pointsPay(Booking $b, int $amount, PaymentMethod $method = PaymentMethod::Cash, ?PaymentKind $kind = null): Transaction
{
    $data = [
        'amount' => $amount, 'method' => $method, 'branch_id' => test()->souq->id,
        'paid_at' => test()->at, 'received_by' => test()->ad->id, 'reference_no' => null, 'note' => null,
    ];
    if ($kind !== null) {
        $data['kind'] = $kind;
    }
    [$payment] = PaymentRecorder::record($b->id, $data, test()->ad);

    return $payment->transaction;
}

function pointsOf(Customer $c): int
{
    return (int) PointsEntry::query()->where('customer_id', $c->id)->sum('points');
}

test('US-083 AC-1 a 100 JOD cash deposit confirmed in FIN-01 earns 10 points', function () {
    $b = pointsBooking($this->customer);
    $tx = pointsPay($b, 100_000, PaymentMethod::Cash, PaymentKind::Deposit);
    expect(pointsOf($this->customer))->toBe(0);   // pending: nothing earned yet

    Livewire::actingAs($this->ad)->test(RevenuePage::class)->call('confirm', $tx->id);

    expect(pointsOf($this->customer))->toBe(10);
    $line = PointsEntry::query()->firstOrFail();
    expect($line->kind)->toBe(PointsKind::Earned)
        ->and($line->points)->toBe(10)
        ->and($line->booking_id)->toBe($b->id)
        ->and($line->transaction_id)->toBe($tx->id)
        ->and($line->earn_amount_fils)->toBe(10_000)
        ->and($line->points_per_jod)->toBe(10)
        ->and($line->note)->toBe('مكتسبة من الحجز '.$b->number)
        ->and($line->created_by)->toBe($this->ad->id);

    // the points are named in the audit line of the confirmation
    $confirm = AuditLog::query()->where('action', 'confirm')->get();
    expect($confirm->contains(fn ($row) => str_contains(json_encode($row->toArray(), JSON_UNESCAPED_UNICODE), 'نقاط الولاء')))->toBeTrue();
});

test('US-083 AC-1 the same earning happens when the entries are confirmed together (FIN-01 #7)', function () {
    $b = pointsBooking($this->customer);
    $tx = pointsPay($b, 100_000, PaymentMethod::Cash, PaymentKind::Deposit);

    Livewire::actingAs($this->ad)->test(RevenuePage::class)->set('selected', [$tx->id])->call('confirmSelected');

    expect(pointsOf($this->customer))->toBe(10);
});

test('US-083 AC-2 a deposit paid by customer credit earns no points', function () {
    CreditEntry::create(['customer_id' => $this->customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 200_000]);
    $b = pointsBooking($this->customer);
    $tx = pointsPay($b, 100_000, PaymentMethod::CustomerCredit, PaymentKind::Deposit);

    expect(RevenueEntries::confirm($tx->id, $this->ad))->toBeNull();

    expect(pointsOf($this->customer))->toBe(0);
});

test('US-083 AC-2 a security entry earns no points', function () {
    $b = pointsBooking($this->customer);
    SecurityDeposits::record($b, 50_000, SecurityType::Refundable, PaymentMethod::Cash, $this->souq->id, $this->at, $this->ad, null);
    $tx = Transaction::query()->where('kind', PaymentKind::Security->value)->firstOrFail();

    expect(RevenueEntries::confirm($tx->id, $this->ad))->toBeNull();

    expect(pointsOf($this->customer))->toBe(0);
});

test('US-083 AC-2 a fine entry earns no points', function () {
    $violation = ViolationType::create(['name' => 'تأخير', 'default_amount_fils' => 25_000, 'sort' => 1, 'is_active' => true]);
    $b = pointsBooking($this->customer);
    BookingFines::add($b, [
        'violation_type_id' => $violation->id, 'amount' => 25_000, 'note' => null,
        'collection' => FineCollection::Now, 'method' => PaymentMethod::Cash, 'branch_id' => $this->souq->id,
    ], $this->ad);
    $tx = Transaction::query()->where('kind', PaymentKind::Fine->value)->firstOrFail();

    expect(RevenueEntries::confirm($tx->id, $this->ad))->toBeNull();

    expect(pointsOf($this->customer))->toBe(0);
});

test('US-083 AC-3 a 45 JOD deposit then a 35 JOD payment earn +4 and +4, a balance of 8 points (0.800 JOD)', function () {
    $b = pointsBooking($this->customer);
    $deposit = pointsPay($b, 45_000, PaymentMethod::Cash, PaymentKind::Deposit);
    $payment = pointsPay($b, 35_000, PaymentMethod::Cash, PaymentKind::Payment);

    RevenueEntries::confirm($deposit->id, $this->ad);
    RevenueEntries::confirm($payment->id, $this->ad);

    $lines = PointsEntry::query()->orderBy('id')->pluck('points')->all();
    expect($lines)->toBe([4, 4])
        ->and(pointsOf($this->customer))->toBe(8)
        ->and(pointsOf($this->customer) * 100)->toBe(800);   // 8 points = 0.800 JOD at 10 points per dinar
});

test('US-083 AC-4 a points payment in a 100 JOD booking does not earn: 80 JOD in cash earns 8 points', function () {
    $b = pointsBooking($this->customer);
    // the customer needs the points before paying with them (US-084 checks the balance); they are not earnings
    PointsEntry::create(['customer_id' => $this->customer->id, 'kind' => PointsKind::Earned, 'points' => 250, 'earn_amount_fils' => 10_000, 'points_per_jod' => 10, 'note' => 'اختبار', 'created_by' => $this->ad->id]);
    $byPoints = pointsPay($b, 20_000, PaymentMethod::LoyaltyPoints, PaymentKind::Payment);
    $cash = pointsPay($b, 80_000, PaymentMethod::Cash, PaymentKind::Payment);

    RevenueEntries::confirm($byPoints->id, $this->ad);
    RevenueEntries::confirm($cash->id, $this->ad);

    $earnedHere = PointsEntry::query()->where('booking_id', $b->id)->where('kind', PointsKind::Earned->value)->pluck('points')->all();
    expect($earnedHere)->toBe([8])
        ->and(LoyaltyPoints::balanceOf($this->customer->id))->toBe(58);   // 250 given, 200 used, 8 earned
});

test('US-083 AC-5 a booking without a customer earns no points anywhere', function () {
    $b = pointsBooking(null);
    $tx = pointsPay($b, 100_000, PaymentMethod::Cash, PaymentKind::Deposit);

    expect(RevenueEntries::confirm($tx->id, $this->ad))->toBeNull();

    expect(PointsEntry::query()->count())->toBe(0);
});

test('US-083 the points are the booking total, so a fraction carries to the next payment (A-103)', function () {
    $b = pointsBooking($this->customer);
    $first = pointsPay($b, 9_000, PaymentMethod::Cash, PaymentKind::Deposit);
    RevenueEntries::confirm($first->id, $this->ad);
    expect(pointsOf($this->customer))->toBe(0);   // 9 JOD is under one point

    $second = pointsPay($b, 1_000, PaymentMethod::Cash, PaymentKind::Payment);
    RevenueEntries::confirm($second->id, $this->ad);

    expect(pointsOf($this->customer))->toBe(1);
});

test('US-083 (moved from US-011 AC-4): after the earn amount changes from 10 to 20 JOD, a new 100 JOD payment earns 5 and the earlier points do not change', function () {
    $first = pointsBooking($this->customer);
    RevenueEntries::confirm(pointsPay($first, 100_000, PaymentMethod::Cash, PaymentKind::Deposit)->id, $this->ad);
    expect(pointsOf($this->customer))->toBe(10);

    Settings::put('points_earn_amount', '20000');   // 20 JOD (fils)

    $second = pointsBooking($this->customer);
    RevenueEntries::confirm(pointsPay($second, 100_000, PaymentMethod::Cash, PaymentKind::Deposit)->id, $this->ad);

    expect(PointsEntry::query()->orderBy('id')->pluck('points')->all())->toBe([10, 5])
        ->and(PointsEntry::query()->orderBy('id')->pluck('earn_amount_fils')->all())->toBe([10_000, 20_000])
        ->and(pointsOf($this->customer))->toBe(15);
});

test('US-083 (moved from US-015-b AC-3): an opening balance earns no points', function () {
    $b = pointsBooking($this->customer);
    $opening = pointsPay($b, 100_000, PaymentMethod::Opening, PaymentKind::Opening);

    RevenueEntries::confirm($opening->id, $this->ad);

    expect(PointsEntry::query()->count())->toBe(0);
});
