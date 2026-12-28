<?php

/*
 * QA of 28-12-2026: the money and date errors found on the finished screens. Each test names the story whose screen or
 * class was wrong and what must happen now.
 */

use App\Enums\BookingStatus;
use App\Enums\CommissionKind;
use App\Enums\CreditDirection;
use App\Enums\FineCollection;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\PaymentForm;
use App\Livewire\Bookings\PostponeWindow;
use App\Livewire\Customers\CustomerPage;
use App\Livewire\Finance\PayablesPage;
use App\Livewire\Finance\StandaloneEntryForm;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingSecurity;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\InventoryMovement;
use App\Models\Payable;
use App\Models\PayrollSheet;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingCancellation;
use App\Support\BookingConfirmation;
use App\Support\BookingFines;
use App\Support\BookingProfit;
use App\Support\BookingTeam;
use App\Support\Commissions;
use App\Support\CustomerStats;
use App\Support\HennaShare;
use App\Support\LoyaltyPoints;
use App\Support\PayablePayments;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use App\Support\SecurityDeposits;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
    $this->customer = Customer::factory()->create(['name' => 'سارة']);
    $this->actingAs($this->ad);
});

afterEach(fn () => Settings::forget());

function qaEvent(array $over = []): Booking
{
    return Booking::factory()->event()->create($over + [
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => 100_000, 'paid_fils' => 0,
        'customer_id' => test()->customer->id, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
        'event_type_id' => EventType::factory()->create()->id, 'event_date' => '2027-02-10', 'starts_at' => '2027-02-10 19:00', 'ends_at' => '2027-02-10 23:00',
    ]);
}

function qaPay(Booking $b, int $fils, PaymentMethod $method = PaymentMethod::Cash, ?string $at = null): Transaction
{
    [$payment] = PaymentRecorder::record($b->id, [
        'amount' => $fils, 'method' => $method, 'branch_id' => $method->movesBox() ? test()->souq->id : null,
        'paid_at' => CarbonImmutable::parse($at ?? '2026-12-28 09:00', AmmanTime::ZONE), 'received_by' => test()->ad->id, 'reference_no' => null, 'note' => null,
    ], test()->ad);

    return $payment->transaction;
}

function qaDeposit(Booking $b, int $fils): BookingSecurity
{
    SecurityDeposits::record($b, $fils, SecurityType::Refundable, PaymentMethod::Cash, test()->souq->id, CarbonImmutable::parse('2026-12-28 09:00', AmmanTime::ZONE), test()->ad, null);

    return SecurityDeposits::current($b);
}

function qaRefund(Booking $b): void
{
    SecurityDeposits::refund($b, PaymentMethod::Cash, test()->souq->id, CarbonImmutable::parse('2026-12-28 09:30', AmmanTime::ZONE), test()->ad, null);
}

function qaFine(Booking $b, int $fils, FineCollection $how): void
{
    $type = ViolationType::firstOrCreate(['name' => 'تأخير'], ['sort' => 1, 'is_active' => true]);
    BookingFines::add($b->fresh(), ['violation_type_id' => $type->id, 'amount' => $fils, 'note' => null, 'collection' => $how, 'method' => null, 'branch_id' => null], test()->ad);
}

/** The month of the test is paid for the employee. */
function qaPaidMonth(string $month = '2026-12'): void
{
    PayrollSheet::create(['user_id' => test()->em->id, 'month' => $month, 'status' => Commissions::PAID, 'base_salary_fils' => 0]);
}

/* ---------- costs and profit ---------- */

it('US-036 QA the profit takes off the cost of an event product, at its average cost when the booking was confirmed', function () {
    $product = Product::factory()->create(['quantity' => 10, 'avg_cost_fils' => 3_000]);
    $b = qaEvent(['status' => BookingStatus::Draft, 'paid_fils' => 0]);
    BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'ref_id' => $product->id, 'qty' => 4, 'cost_fils' => null]);

    expect(BookingProfit::of($b)['prod'])->toBe(12_000);   // a draft: the average of now
    BookingConfirmation::confirm($b, $this->ad);
    $product->forceFill(['avg_cost_fils' => 9_000])->save();

    expect(BookingProfit::of($b->fresh())['prod'])->toBe(12_000)
        ->and(BookingProfit::of($b->fresh())['total'])->toBe(88_000);
});

it('US-079 QA the profit of many bookings is read with the same number of queries as one', function () {
    $many = collect(range(1, 12))->map(fn () => qaEvent());
    $count = function (callable $run) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $run();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    expect($count(fn () => BookingProfit::forMany($many)))->toBe($count(fn () => BookingProfit::of($many[0])))
        ->and(array_column(BookingProfit::forMany($many), 'total'))->toBe(array_fill(0, 12, 100_000));
});

it('US-041 QA a cancelled event gives its ready products back to stock; an imported one took none', function () {
    foreach ([[false, 10, 1], [true, 10, 0]] as [$imported, $left, $lines]) {
        $product = Product::factory()->create(['quantity' => 10]);
        $b = qaEvent(['status' => BookingStatus::Draft, 'is_imported' => $imported]);
        BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'ref_id' => $product->id, 'qty' => 4]);
        BookingConfirmation::confirm($b, $this->ad);
        BookingCancellation::cancel($b->fresh(), $b->fresh()->version, 'سبب', $this->ad);

        expect((int) $product->fresh()->quantity)->toBe($left)
            ->and(InventoryMovement::where('reason', 'cancel')->where('movable_id', $product->id)->count())->toBe($lines);
    }
});

/* ---------- FIN-02 and the lists ---------- */

it('US-066 QA the payables sort by «المتبقي» both ways', function () {
    $small = Payable::factory()->create(['amount_fils' => 50_000, 'paid_fils' => 45_000]);
    $big = Payable::factory()->create(['amount_fils' => 30_000, 'paid_fils' => 0]);

    $page = Livewire::test(PayablesPage::class)->call('sortBy', 'remaining');
    expect($page->instance()->listRows->pluck('id')->all())->toBe([$big->id, $small->id]);
    expect($page->call('sortBy', 'remaining')->instance()->listRows->pluck('id')->all())->toBe([$small->id, $big->id]);
});

it('US-049 QA the exported bookings hold the deposit, the fines, the whole suggested price and the real profit', function () {
    $b = qaEvent();
    $package = BookingItem::factory()->create(['booking_id' => $b->id, 'total_fils' => 70_000]);
    BookingItem::factory()->create(['booking_id' => $b->id, 'parent_line_id' => $package->id, 'total_fils' => 5_000]);
    qaDeposit($b, 40_000);
    qaFine($b, 10_000, FineCollection::Later);

    $page = Livewire::test(BookingsPage::class)->instance();
    $row = collect((fn () => $this->listExportRows($this->listQuery()))->call($page))->firstWhere('id', $b->id);
    expect((int) $row->suggested_fils)->toBe(75_000)->and($row->security_fils)->toBe(40_000)
        ->and((int) $row->fines_fils)->toBe(10_000)->and($row->profit_fils)->toBe(110_000);
});

it('US-049 QA «تعديل» of a rental draft opens its form', function () {
    $b = Booking::factory()->rental()->create(['status' => BookingStatus::Draft, 'branch_id' => $this->souq->id]);

    expect(BookingsPage::editUrl($b))->toBe(route('bkg05', $b->id));
});

it('US-020 QA the customer file counts the fine in the remaining, and money moved to credit only once', function () {
    $b = qaEvent();
    qaPay($b, 100_000);
    qaFine($b, 5_000, FineCollection::Later);
    expect(CustomerStats::for($this->customer))->toMatchArray(['paid' => 100_000, 'remaining' => 5_000]);

    CreditEntry::create(['customer_id' => $this->customer->id, 'booking_id' => $b->id, 'direction' => CreditDirection::In, 'amount_fils' => 60_000, 'is_difference' => true]);
    $b->fresh()->forceFill(['final_price_fils' => 35_000])->save();
    BookingBalance::refresh($b->fresh());
    expect(CustomerStats::for($this->customer))->toMatchArray(['paid' => 40_000, 'remaining' => 0, 'credit' => 60_000]);
    Livewire::test(CustomerPage::class, ['customer' => $this->customer->id])->assertOk();
});

it('US-087 QA the bar of the edit form counts the fine in «المتبقي»', function () {
    $b = qaEvent();
    qaFine($b, 5_000, FineCollection::Later);

    expect(Livewire::test(EventBookingForm::class, ['booking' => $b->fresh()])->instance()->totals()['remaining'])->toBe(105_000);
});

/* ---------- loyalty points ---------- */

it('US-086-a QA two payments cancelled one after the other take back each its own points', function () {
    $b = qaEvent();
    [$one, $two] = [qaPay($b, 50_000), qaPay($b, 50_000)];
    RevenueEntries::confirm($one->id, $this->ad);
    RevenueEntries::confirm($two->id, $this->ad);
    $all = LoyaltyPoints::signedBalanceOf($this->customer->id);
    expect($all)->toBeGreaterThan(0);

    RevenueEntries::cancel($one->id, 'خطأ', $this->ad);
    expect(LoyaltyPoints::signedBalanceOf($this->customer->id))->toBe(intdiv($all, 2));
    RevenueEntries::cancel($two->id, 'خطأ', $this->ad);
    expect(LoyaltyPoints::signedBalanceOf($this->customer->id))->toBe(0);
});

it('US-083 QA a payment cancelled by mistake and recorded again earns its points again', function () {
    $b = qaEvent();
    RevenueEntries::confirm(($one = qaPay($b, 50_000))->id, $this->ad);
    $points = LoyaltyPoints::signedBalanceOf($this->customer->id);
    RevenueEntries::cancel($one->id, 'خطأ', $this->ad);
    RevenueEntries::confirm(qaPay($b, 50_000)->id, $this->ad);

    expect($points)->toBeGreaterThan(0)->and(LoyaltyPoints::signedBalanceOf($this->customer->id))->toBe($points);
});

it('US-065 QA credit used by a customer goes back to her, also when the booking has another customer now', function () {
    CreditEntry::create(['customer_id' => $this->customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 30_000]);
    $other = Customer::factory()->create();
    foreach (['entry', 'booking'] as $how) {
        $b = qaEvent();
        $tx = qaPay($b, 30_000, PaymentMethod::CustomerCredit);
        Booking::whereKey($b->id)->update(['customer_id' => $other->id]);
        $how === 'entry' ? RevenueEntries::cancel($tx->id, 'خطأ', $this->ad) : BookingCancellation::cancel($b->fresh(), $b->fresh()->version, 'سبب', $this->ad);

        expect(PaymentRecorder::creditOf($this->customer->id))->toBe(30_000)->and(PaymentRecorder::creditOf($other->id))->toBe(0);
    }
});

/* ---------- the security deposit ---------- */

it('US-038 QA the entry of a refunded deposit cannot be cancelled, or more would leave the box than came in', function () {
    $b = qaEvent();
    $deposit = qaDeposit($b, 50_000);
    qaRefund($b);

    expect(RevenueEntries::cancel($deposit->transaction_id, 'خطأ', $this->ad))->toBe(['E-905', []])
        ->and(Transaction::find($deposit->transaction_id)->status->value)->toBe('pending');
});

it('US-038 QA a refund cancelled in FIN-02 leaves the deposit held, and it can be refunded again', function () {
    $b = qaEvent();
    qaDeposit($b, 50_000);
    qaRefund($b);
    $payable = Payable::where('type', PayableType::SecurityRefund->value)->sole();

    expect(PayablePayments::cancelPayment($payable->id, 'خطأ', $this->ad))->toBeNull();
    expect(SecurityDeposits::current($b)->refunded_at)->toBeNull()->and($payable->fresh()->status)->toBe(PayableStatus::Cancelled);
    qaRefund($b);
    expect((int) SecurityDeposits::current($b)->refunded_fils)->toBe(50_000);
});

it('US-039 QA cancelling the entry of a fine taken from the deposit gives its amount back to the deposit', function () {
    $b = qaEvent();
    $deposit = qaDeposit($b, 50_000);
    qaFine($b, 10_000, FineCollection::FromSecurity);
    expect(SecurityDeposits::available($deposit->fresh()))->toBe(40_000)->and(BookingBalance::remaining($b->fresh()))->toBe(100_000);

    $tx = Transaction::where('method', PaymentMethod::FromSecurity->value)->sole();
    expect(RevenueEntries::cancel($tx->id, 'خطأ', $this->ad))->toBeNull();
    expect(SecurityDeposits::available($deposit->fresh()))->toBe(50_000)->and(BookingBalance::remaining($b->fresh()))->toBe(110_000);
});

/* ---------- payables and commissions ---------- */

it('US-037-a QA a freelancer payable cancelled in FIN-02 stays cancelled when only the note of the assignment changes', function () {
    $b = qaEvent();
    $role = FreelancerRole::create(['name' => 'مصوّر', 'sort' => 1, 'is_active' => true]);
    $row = ['kind' => 'freelancer', 'person_id' => Freelancer::factory()->create()->id, 'role' => $role->name, 'amount' => '20', 'color_id' => null, 'note' => null];
    BookingTeam::save($b, null, $row, $this->ad);
    $a = $b->assignments()->sole();
    PayablePayments::cancelPayable(Payable::sole()->id, 'اتفاق', $this->ad);

    BookingTeam::save($b, $a->fresh(), ['note' => 'تحضر مبكراً'] + $row, $this->ad);
    expect(Payable::where('status', '!=', PayableStatus::Cancelled->value)->count())->toBe(0);
    BookingTeam::save($b, $a->fresh(), ['amount' => '25'] + $row, $this->ad);
    expect((int) Payable::where('status', '!=', PayableStatus::Cancelled->value)->sole()->amount_fils)->toBe(25_000);
});

it('US-081 QA a commission earned after the month was paid goes to the next open month', function () {
    Settings::put('commission_rate', '200');
    qaPaidMonth();
    $b = qaEvent(['status' => BookingStatus::Draft]);
    BookingConfirmation::confirm($b, $this->ad);

    expect(Commission::sole()->month)->toBe('2027-01');
    BookingCancellation::cancel($b->fresh(), $b->fresh()->version, 'سبب', $this->ad);
    expect(Commission::pluck('month')->unique()->all())->toBe(['2027-01'])->and((int) Commission::sum('amount_fils'))->toBe(0);
});

it('US-045 QA a henna day of a paid month is not rewritten: the difference is an adjustment in the open month', function () {
    Settings::put('henna_threshold', '31000');
    Settings::put('henna_rate', '3000');
    $b = Booking::factory()->henna()->create(['branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed, 'created_by' => $this->em->id, 'event_date' => '2026-12-20', 'final_price_fils' => 40_000]);
    HennaShare::refresh($this->em->id, '2026-12-20', $this->ad);
    qaPaidMonth();
    $b->forceFill(['status' => BookingStatus::Cancelled])->save();
    HennaShare::refresh($this->em->id, '2026-12-20', $this->ad);
    HennaShare::refresh($this->em->id, '2026-12-20', $this->ad);   // nothing more the second time

    expect((int) Commission::where('kind', CommissionKind::Henna->value)->sole()->amount_fils)->toBe(12_000);
    $line = Commission::where('kind', CommissionKind::Adjustment->value)->sole();
    expect($line->amount_fils)->toBe(-12_000)->and($line->month)->toBe('2027-01');
});

/* ---------- dates, two people at once, refusals ---------- */

it('US-046 QA postponing a rental moves it in the lists, the calendar and the clash check', function () {
    $b = Booking::factory()->rental()->create(['status' => BookingStatus::Confirmed, 'branch_id' => $this->souq->id, 'event_date' => '2026-12-29',
        'starts_at' => '2026-12-29 10:00', 'ends_at' => '2026-12-30 10:00', 'delivery_at' => '2026-12-29 10:00', 'return_at' => '2026-12-30 10:00']);
    Livewire::test(PostponeWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->set('mode', 'new')->set('date', '05/01/2027')->set('start', '09:00')->set('returnDate', '06/01/2027')->set('returnTime', '09:00')
        ->call('save')->call('confirmAnswer');

    $b = $b->fresh();
    expect($b->list_at->format('Y-m-d H:i'))->toBe('2027-01-05 09:00')->and($b->event_date->toDateString())->toBe('2027-01-05')
        ->and($b->ends_at->format('Y-m-d H:i'))->toBe('2027-01-06 09:00');
});

it('US-030 QA a draft open twice: the second save is refused, and the team the first added stays', function () {
    $b = qaEvent(['status' => BookingStatus::Draft]);
    $role = FreelancerRole::create(['name' => 'مصوّر', 'sort' => 1, 'is_active' => true]);
    $first = Livewire::test(EventBookingForm::class, ['booking' => $b->fresh()]);
    $second = Livewire::test(EventBookingForm::class, ['booking' => $b->fresh()]);

    $first->set('team', [['id' => null, 'uid' => 'a', 'kind' => 'freelancer', 'person_id' => Freelancer::factory()->create()->id, 'role' => $role->name, 'amount' => '0', 'color_id' => null, 'note' => null]])->call('saveDraft');
    expect($b->assignments()->count())->toBe(1);
    $second->call('saveDraft')->assertDispatched('dania-toast', fn ($n, $p) => $p['text'] === msg('E-905'));
    expect($b->assignments()->count())->toBe(1);
});

it('US-035 QA the first payment of a draft whose product ran out names the product (E-109)', function () {
    $product = Product::factory()->create(['name' => 'شموع', 'quantity' => 1]);
    $b = qaEvent(['status' => BookingStatus::Draft, 'venue' => 'قاعة']);
    BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'ref_id' => $product->id, 'name_snapshot' => 'شموع', 'qty' => 5]);

    Livewire::test(PaymentForm::class, ['booking' => $b->id])
        ->set('amount', '10')->set('method', 'cash')->set('branch_id', (string) $this->souq->id)
        ->call('save')->assertDispatched('dania-toast', fn ($n, $p) => str_contains(json_encode($p, JSON_UNESCAPED_UNICODE), 'شموع'));
    expect($b->fresh()->status)->toBe(BookingStatus::Draft);
});

it('US-067 QA «حفظ» pressed twice records one entry', function () {
    $fill = fn () => Livewire::test(StandaloneEntryForm::class)->set('direction', 'out')->set('description', 'إيجار')->set('amount', '100')
        ->set('status', 'due')->set('dueDate', '30/12/2026');
    [$a, $b] = [$fill(), $fill()];
    $a->call('save')->assertHasNoErrors();
    $b->call('save');

    expect(Payable::count())->toBe(1);
});

it('US-053 QA the receipt of a payment dated before the price went down never shows a paid amount below zero', function () {
    $b = qaEvent(['final_price_fils' => 600_000]);
    qaPay($b, 600_000, at: '2026-12-28 09:00');
    CreditEntry::create(['customer_id' => $this->customer->id, 'booking_id' => $b->id, 'direction' => CreditDirection::In, 'amount_fils' => 538_000, 'is_difference' => true]);
    $b->forceFill(['final_price_fils' => 162_000])->save();
    $this->travel(5)->minutes();
    $old = qaPay($b, 20_000, at: '2026-12-27 09:00');

    expect(BookingBalance::paidUpTo($old->payment->load('booking')))->toBe(20_000);
});
