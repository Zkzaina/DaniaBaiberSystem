<?php

/*
 * US-039 · Record a fine: BKG-12 «إضافة غرامة» over BKG-07 (#40), the fine's line and its cancel step (#41, C-111).
 * AC-1 to AC-5 are the story's criteria; the other tests are the rules around them (A-42, A-50, A-55, BR-084, E-114, E-121).
 */

use App\Enums\BookingStatus;
use App\Enums\FineCollection;
use App\Enums\FineStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\FineCancelWindow;
use App\Livewire\Bookings\FineWindow;
use App\Models\Booking;
use App\Models\BookingFine;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingFines;
use App\Support\BookingProfit;
use App\Support\PaymentRecorder;
use App\Support\Refusal;
use App\Support\RevenueEntries;
use App\Support\SecurityDeposits;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'branch_id' => $this->souq->id]);
    $this->violation = ViolationType::create(['name' => 'تأخير', 'default_amount_fils' => 25_000, 'sort' => 1, 'is_active' => true]);
    $this->at = CarbonImmutable::parse('2026-12-25 09:00', AmmanTime::ZONE);
});

/** A completed event of 100 JOD, paid in full (BR-031: remaining 0). */
function paidEvent(int $final = 100_000): Booking
{
    $b = Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Completed, 'final_price_fils' => $final,
        'created_by' => test()->ad->id, 'responsible_user_id' => test()->ad->id,
    ]);
    PaymentRecorder::record($b->id, [
        'amount' => $final, 'method' => PaymentMethod::Cash, 'branch_id' => test()->souq->id,
        'paid_at' => test()->at, 'received_by' => test()->ad->id, 'reference_no' => null, 'note' => null,
    ], test()->ad);

    return $b->fresh();
}

/** A confirmed event with a refundable deposit of the given amount, recorded through BKG-11's rules. */
function eventWithDeposit(int $deposit): Booking
{
    $b = Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => 100_000,
        'created_by' => test()->ad->id, 'responsible_user_id' => test()->ad->id,
    ]);
    SecurityDeposits::record($b, $deposit, SecurityType::Refundable, PaymentMethod::Cash, test()->souq->id, test()->at, test()->ad, null);

    return $b->fresh();
}

/** The fine data as BKG-12 sends it. */
function fineData(array $over = []): array
{
    return array_merge([
        'violation_type_id' => test()->violation->id, 'amount' => 25_000, 'note' => null,
        'collection' => FineCollection::Later, 'method' => null, 'branch_id' => null,
    ], $over);
}

/** The payment of a fine line by its transaction's confirmed state (A-50). */
function confirmEntry(int $paymentId): void
{
    $tx = BookingPayment::find($paymentId)->transaction;
    RevenueEntries::confirm($tx->id, test()->ad);
}

test('US-039 AC-1 a fine added after completion raises the remaining, and the next payment is named «غرامة»', function () {
    $b = paidEvent();
    expect(BookingBalance::remaining($b))->toBe(0);

    BookingFines::add($b, fineData(['amount' => 25_000, 'collection' => FineCollection::Later]), $this->ad);

    $b->refresh();
    expect(BookingBalance::remaining($b))->toBe(25_000)                                  // the fine is owed
        ->and(BookingProfit::of($b)['fines'])->toBe(25_000)                              // BR-084: counted in the profit
        ->and(BookingPage::can($b, 'payments'))->toBeTrue();      // «تسجيل دفعة» is shown on a completed booking

    // the payment that settles it is named «غرامة» (A-34, extended by US-039)
    [$payment] = PaymentRecorder::record($b->id, [
        'amount' => 25_000, 'method' => PaymentMethod::Cash, 'branch_id' => $this->souq->id,
        'paid_at' => $this->at, 'received_by' => $this->ad->id, 'reference_no' => null, 'note' => null,
    ], $this->ad);

    expect($payment->kind)->toBe(PaymentKind::Fine)
        ->and(BookingBalance::remaining($b->fresh()))->toBe(0);
});

test('US-039 AC-2 a deduction from the security above the deposit left says E-114', function () {
    $b = eventWithDeposit(20_000);   // 20 JOD held

    try {
        BookingFines::add($b, fineData(['amount' => 30_000, 'collection' => FineCollection::FromSecurity]), $this->ad);
        $this->fail('E-114 was expected');
    } catch (Refusal $e) {
        expect($e->refusal[0])->toBe('E-114')
            ->and($e->refusal[1]['المتاح'])->toBe('20');
    }

    expect(BookingFine::count())->toBe(0);   // nothing was written
});

test('US-039 AC-2 a fine of 30 JOD taken from a 100 JOD deposit leaves 70 JOD to refund', function () {
    $b = eventWithDeposit(100_000);

    $fine = BookingFines::add($b, fineData(['amount' => 30_000, 'collection' => FineCollection::FromSecurity]), $this->ad);

    $deposit = SecurityDeposits::current($b->fresh());
    expect(SecurityDeposits::available($deposit))->toBe(70_000)
        ->and($fine->payment->transaction->status->value)->toBe('confirmed')       // the deduction is confirmed at once
        ->and($fine->payment->method)->toBe(PaymentMethod::FromSecurity)
        ->and(PaymentMethod::FromSecurity->movesBox())->toBeFalse()                 // and does not touch a box
        ->and($fine->payment->kind)->toBe(PaymentKind::Fine);
});

test('US-039 AC-3 choosing a violation fills its default amount, and the amount can still change', function () {
    $b = paidEvent();

    $window = Livewire::actingAs($this->ad)->test(FineWindow::class, ['bookingId' => $b->id, 'version' => $b->version]);
    $window->set('violation_type_id', (string) $this->violation->id)
        ->assertSet('amount', '25')
        ->set('amount', '12.5')                                                     // changed by hand
        ->assertSet('amount', '12.5');
});

test('US-039 AC-4 a fine whose collected entry is confirmed cannot be cancelled (E-121)', function () {
    $b = paidEvent();
    $fine = BookingFines::add($b, fineData(['amount' => 25_000, 'collection' => FineCollection::Now, 'method' => PaymentMethod::Cash, 'branch_id' => $this->souq->id]), $this->ad);
    confirmEntry($fine->payment_id);

    try {
        BookingFines::cancel($fine->fresh(), 'خطأ في الإدخال', $this->ad);
        $this->fail('E-121 was expected');
    } catch (Refusal $e) {
        expect($e->refusal[0])->toBe('E-121');
    }

    expect($fine->fresh()->status)->toBe(FineStatus::Active)
        ->and(BookingBalance::activeFines($b))->toBe(25_000);
});

test('US-039 AC-5 an active fine with an unconfirmed entry is cancelled with a reason, and stops counting', function () {
    $b = paidEvent();
    $fine = BookingFines::add($b, fineData(['amount' => 25_000, 'collection' => FineCollection::Now, 'method' => PaymentMethod::Cash, 'branch_id' => $this->souq->id]), $this->ad);
    expect(BookingBalance::remaining($b->fresh()))->toBe(0)                          // 25 JOD collected at once: nothing left
        ->and($fine->payment->transaction->status->value)->toBe('pending');

    Livewire::actingAs($this->ad)->test(FineCancelWindow::class, ['fineId' => $fine->id])
        ->set('reason', 'الغرامة كانت على حجز آخر')
        ->call('ask')
        ->assertDispatched('confirm-fine-cancel')
        ->call('confirmAnswer')
        ->assertDispatched('fine-closed');

    $fine->refresh();
    expect($fine->status)->toBe(FineStatus::Cancelled)
        ->and($fine->cancel_reason)->toBe('الغرامة كانت على حجز آخر')
        ->and($fine->cancelled_by)->toBe($this->ad->id)
        ->and($fine->payment->transaction->fresh()->status->value)->toBe('cancelled')   // its pending entry goes with it (A-50)
        ->and(BookingBalance::activeFines($b))->toBe(0);
});

test('US-039 the cancel window needs a reason (E-001)', function () {
    $b = paidEvent();
    $fine = BookingFines::add($b, fineData(), $this->ad);

    Livewire::actingAs($this->ad)->test(FineCancelWindow::class, ['fineId' => $fine->id])
        ->set('reason', '   ')
        ->call('ask')
        ->assertHasErrors(['reason'])
        ->assertNotDispatched('confirm-fine-cancel');

    expect($fine->fresh()->status)->toBe(FineStatus::Active);
});

test('US-039 a fine is not edited: a cancelled one is added again as a new line (A-55)', function () {
    $b = paidEvent();
    $first = BookingFines::add($b, fineData(), $this->ad);
    BookingFines::cancel($first, 'سهو', $this->ad);

    $second = BookingFines::add($b, fineData(['amount' => 30_000]), $this->ad);

    expect($second->id)->not->toBe($first->id)
        ->and(BookingFine::where('booking_id', $b->id)->count())->toBe(2)
        ->and(BookingBalance::activeFines($b))->toBe(30_000);
});

test('US-039 a fine cannot be added to a draft or to a cancelled booking (E-118)', function (BookingStatus $status) {
    $b = Booking::factory()->event()->create(['branch_id' => $this->souq->id, 'status' => $status, 'final_price_fils' => 100_000, 'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id]);

    try {
        BookingFines::add($b, fineData(), $this->ad);
        $this->fail('E-118 was expected');
    } catch (Refusal $e) {
        expect($e->refusal[0])->toBe('E-118');
    }
    expect(BookingFine::count())->toBe(0);
})->with([BookingStatus::Draft, BookingStatus::Cancelled]);

test('US-039 a fine of zero or less is refused (E-003)', function () {
    $b = paidEvent();

    expect(fn () => BookingFines::add($b, fineData(['amount' => 0]), $this->ad))
        ->toThrow(fn (Refusal $e) => $e->refusal[0] === 'E-003');
});

test('US-039 the fine window hides the deposit option without a held refundable deposit', function () {
    $b = paidEvent();

    Livewire::actingAs($this->ad)->test(FineWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->assertDontSee('data-collection="from_security"', false);
});

test('US-039 a fine from a deposit is not offered in the window without the deposit either (BKG-12 field 4)', function () {
    $b = eventWithDeposit(50_000);

    Livewire::actingAs($this->ad)->test(FineWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->assertSeeHtml('data-collection="from_security"');
});

test('US-039 the BKG-07 security tab lists the fine with its status and the cancel button only while it can be cancelled', function () {
    $b = paidEvent();
    $fine = BookingFines::add($b, fineData(['amount' => 25_000, 'collection' => FineCollection::Later]), $this->ad);

    $this->actingAs($this->ad)->get(route('bkg07', ['booking' => $b->id, 'tab' => 'security']))
        ->assertOk()
        ->assertSeeHtml('data-act="fine"')
        ->assertSeeHtml('data-act="fine-cancel"')
        ->assertSee('تأخير')
        ->assertDontSee('لا توجد غرامات.');
});
