<?php

/*
 * US-038 · Record a security deposit: BKG-11 «التأمين وإرجاعه» over BKG-07 (add, edit, refund), BKG-03 fields 26–28 (a draft keeps
 * its deposit unrecorded), W-103 on BKG-14 and BKG-15. AC-1 to AC-4 are the story's criteria. AC-2's fine deduction uses the
 * fines of US-039 (BookingFines), and is tested below.
 */

use App\Enums\BookingStatus;
use App\Enums\FineCollection;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\CancelWindow;
use App\Livewire\Bookings\SecurityWindow;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSecurity;
use App\Models\Branch;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingCompletion;
use App\Support\BookingFines;
use App\Support\BookingProfit;
use App\Support\Refusal;
use App\Support\RevenueEntries;
use App\Support\SecurityDeposits;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'branch_id' => $this->souq->id]);
    $this->booking = Booking::factory()->event()->create([
        'branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed,
        'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id,
    ]);
    $this->at = CarbonImmutable::parse('2026-12-24 09:00', AmmanTime::ZONE);
});

/** Records a deposit the way BKG-11 «تسجيل التأمين» does. */
function recordDeposit(int $amount = 100_000, SecurityType $type = SecurityType::Refundable): void
{
    SecurityDeposits::record(test()->booking, $amount, $type, PaymentMethod::Cash, test()->souq->id, test()->at, test()->ad, null);
}

/** The window's fields as the user fills them on a computer, for the given mode. */
function securityWindow(string $mode, ?Booking $b = null)
{
    $b ??= test()->booking;

    return Livewire::actingAs(test()->ad)->test(SecurityWindow::class, ['bookingId' => $b->id, 'version' => $b->version, 'mode' => $mode]);
}

test('US-038 AC-1 an amount without a type gives E-001 under «النوع» and records nothing', function () {
    securityWindow('add')
        ->set('amount', '100')
        ->set('method', 'cash')
        ->set('branch_id', (string) $this->souq->id)
        ->set('paid_date', AmmanTime::date($this->at))
        ->set('paid_time', AmmanTime::time('09:00'))
        ->call('save')
        ->assertHasErrors(['type']);

    expect(BookingSecurity::count())->toBe(0);
    expect(Transaction::where('kind', 'security')->count())->toBe(0);
});

test('US-038 AC-1 a typed amount with a type records the deposit as a pending revenue entry «تأمين»', function () {
    securityWindow('add')
        ->set('amount', '100')
        ->set('type', SecurityType::Refundable->value)
        ->set('method', 'cash')
        ->set('branch_id', (string) $this->souq->id)
        ->set('paid_date', AmmanTime::date($this->at))
        ->set('paid_time', AmmanTime::time('09:00'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('security-closed');

    $tx = Transaction::where('kind', 'security')->sole();
    expect($tx->amount_fils)->toBe(100_000)->and($tx->status->value)->toBe('pending')->and($tx->branch_id)->toBe($this->souq->id);
    expect(BookingSecurity::sole()->transaction_id)->toBe($tx->id);
});

test('US-038 AC-2 a refundable deposit goes back as a paid «رد تأمين» on the chosen box (no fines yet)', function () {
    recordDeposit(100_000);

    securityWindow('refund')
        ->set('method', 'cash')
        ->set('branch_id', (string) $this->souq->id)
        ->set('paid_date', AmmanTime::date($this->at))
        ->set('paid_time', AmmanTime::time('09:00'))
        ->call('save')
        ->assertDispatched('confirm-security-refund')
        ->call('confirmAnswer')
        ->assertHasNoErrors();

    $payable = Payable::where('type', 'security_refund')->sole();
    expect($payable->amount_fils)->toBe(100_000)->and($payable->paid_fils)->toBe(100_000)->and($payable->status->value)->toBe('paid');
    expect(Transaction::where('kind', 'payable')->where('direction', 'out')->where('amount_fils', 100_000)->exists())->toBeTrue();
    expect(BookingSecurity::sole()->refunded_fils)->toBe(100_000);
    expect(SecurityDeposits::warning($this->booking->fresh()))->toBeNull();
});

test('US-038 AC-2 the refund is the deposit less the fines taken from it (US-039)', function () {
    // 100 JOD deposit, 30 JOD fine taken from it: 70 JOD goes back (BKG-11 AC-2)
    $b = Booking::factory()->event()->create(['branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => 100_000, 'created_by' => test()->ad->id, 'responsible_user_id' => test()->ad->id]);
    SecurityDeposits::record($b, 100_000, SecurityType::Refundable, PaymentMethod::Cash, test()->souq->id, test()->at, test()->ad, null);
    $violation = ViolationType::create(['name' => 'تأخير', 'default_amount_fils' => 30_000, 'sort' => 1, 'is_active' => true]);
    BookingFines::add($b, ['violation_type_id' => $violation->id, 'amount' => 30_000, 'note' => null, 'collection' => FineCollection::FromSecurity, 'method' => null, 'branch_id' => null], test()->ad);

    $deposit = SecurityDeposits::current($b->fresh());
    expect(SecurityDeposits::available($deposit))->toBe(70_000)
        ->and(SecurityDeposits::deducted($deposit))->toBe(30_000);
});

test('US-038 AC-3 a non-refundable deposit shows no refund', function () {
    recordDeposit(50_000, SecurityType::NonRefundable);

    expect(BookingPage::securityData($this->booking->fresh())['canRefund'])->toBeFalse();
    expect(SecurityDeposits::available(SecurityDeposits::current($this->booking->fresh())))->toBe(0);

    Livewire::actingAs($this->ad)->test(BookingPage::class, ['booking' => $this->booking->id])
        ->set('tab', 'security')
        ->assertDontSee('data-act="secrefund"', false)
        ->call('openSecurity', 'refund')
        ->assertSet('securityMode', null);
});

test('US-038 AC-4 the deposit is not part of the price, the remaining or the profit', function () {
    $fresh = fn () => $this->booking->fresh();
    $before = [BookingBalance::due($fresh()), BookingBalance::remaining($fresh()), BookingProfit::of($fresh())];

    recordDeposit(100_000);

    expect([BookingBalance::due($fresh()), BookingBalance::remaining($fresh()), BookingProfit::of($fresh())])->toEqual($before);
    expect(BookingBalance::due($fresh()))->toBe(500_000);
});

test('US-038 one live deposit per booking, and a cancelled entry frees it (A-53, A-56)', function () {
    recordDeposit(100_000);

    expect(fn () => recordDeposit(100_000))->toThrow(Refusal::class);

    $tx = Transaction::where('kind', 'security')->sole();
    expect(RevenueEntries::cancel($tx->id, 'خطأ في الإدخال', $this->ad))->toBeNull();
    expect(BookingSecurity::sole()->cancelled_at)->not->toBeNull();

    recordDeposit(100_000);
    expect(BookingSecurity::whereNull('cancelled_at')->count())->toBe(1);
});

test('US-038 a draft keeps its deposit unrecorded and records nothing (team decision 4)', function () {
    $draft = Booking::factory()->event()->create([
        'branch_id' => $this->souq->id, 'status' => BookingStatus::Draft,
        'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id,
    ]);

    SecurityDeposits::keepDraft($draft, 100_000, SecurityType::Refundable, 'ملاحظة');

    $row = BookingSecurity::where('booking_id', $draft->id)->sole();
    expect($row->transaction_id)->toBeNull()->and($row->amount_fils)->toBe(100_000);
    expect(Transaction::where('kind', 'security')->count())->toBe(0);
    expect(fn () => recordDeposit(100_000))->not->toThrow(Refusal::class);
});

test('US-038 recording is refused on a draft (E-118) and on a future time (E-116)', function () {
    $draft = Booking::factory()->event()->create([
        'branch_id' => $this->souq->id, 'status' => BookingStatus::Draft,
        'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id,
    ]);
    $refuse = fn (Booking $b, CarbonImmutable $at) => SecurityDeposits::record($b, 100_000, SecurityType::Refundable, PaymentMethod::Cash, $this->souq->id, $at, $this->ad, null);

    expect(fn () => $refuse($draft, $this->at))->toThrow(fn (Refusal $e) => expect($e->refusal[0])->toBe('E-118'));
    expect(fn () => $refuse($this->booking, CarbonImmutable::now(AmmanTime::ZONE)->addHour()))
        ->toThrow(fn (Refusal $e) => expect($e->refusal[0])->toBe('E-116'));
});

test('US-038 edit changes the type and the note only; the amount stays (A-53)', function () {
    recordDeposit(100_000);

    SecurityDeposits::edit($this->booking, SecurityType::NonRefundable, 'تم الاتفاق', $this->ad);

    $row = BookingSecurity::sole();
    expect($row->type)->toBe(SecurityType::NonRefundable)->and($row->amount_fils)->toBe(100_000)->and($row->note)->toBe('تم الاتفاق');
    expect(AuditLog::where('action', 'security_edit')->exists())->toBeTrue();
});

test('US-038 W-103 warns on the cancel window while a refundable deposit is not returned', function () {
    recordDeposit(100_000);

    expect(SecurityDeposits::warning($this->booking->fresh()))->toContain('يوجد تأمين مسترد بقيمة');
    expect(BookingCompletion::status($this->booking->fresh())['warnings'])->toContain(SecurityDeposits::warning($this->booking->fresh()));

    Livewire::actingAs($this->ad)->test(CancelWindow::class, ['bookingId' => $this->booking->id, 'version' => $this->booking->version])
        ->assertSee('يوجد تأمين مسترد بقيمة');
});

test('US-038 the BKG-07 security tab opens BKG-11 in add mode, then edit once a deposit is recorded', function () {
    Livewire::actingAs($this->ad)->test(BookingPage::class, ['booking' => $this->booking->id])
        ->set('tab', 'security')
        ->assertSee('تسجيل تأمين')
        ->call('openSecurity', 'add')
        ->assertSet('securityMode', 'add');

    recordDeposit(100_000);

    Livewire::actingAs($this->ad)->test(BookingPage::class, ['booking' => $this->booking->id])
        ->call('openSecurity', 'add')
        ->assertSet('securityMode', 'edit');
});
