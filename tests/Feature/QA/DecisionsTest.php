<?php

/*
 * The four decisions of 29-12-2026 (Leen): 1) an entry cancelled after its booking takes its money out of the credit, once;
 * 2) a paid fine is not given back by a cancellation; 3) no booking has a price of zero; 4) the staff member on the team hears
 * of a postponement and a cancellation.
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\FineCollection;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\Role;
use App\Livewire\Bookings\CancelWindow;
use App\Livewire\Bookings\SaleBookingForm;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Notification;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\AmmanTime;
use App\Support\BookingCancellation;
use App\Support\BookingDifference;
use App\Support\BookingFines;
use App\Support\BookingPostponement;
use App\Support\BookingTeam;
use App\Support\LoyaltyPoints;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ليان', 'phone' => '962790000031', 'branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create(['name' => 'سارة']);
    $this->actingAs($this->ad);
});
afterEach(fn () => Settings::forget());

function dcEvent(int $price = 100_000): Booking
{
    return Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => $price, 'paid_fils' => 0,
        'customer_id' => test()->customer->id, 'created_by' => test()->ad->id, 'responsible_user_id' => test()->ad->id,
        'event_type_id' => EventType::factory()->create()->id, 'event_date' => '2027-02-10', 'starts_at' => '2027-02-10 19:00', 'ends_at' => '2027-02-10 23:00',
    ]);
}

function dcPay(Booking $b, int $fils, PaymentMethod $method = PaymentMethod::Cash): Transaction
{
    [$payment] = PaymentRecorder::record($b->id, [
        'amount' => $fils, 'method' => $method, 'branch_id' => $method->movesBox() ? test()->souq->id : null,
        'paid_at' => CarbonImmutable::parse('2026-12-29 09:00', AmmanTime::ZONE), 'received_by' => test()->ad->id, 'reference_no' => null, 'note' => null,
    ], test()->ad);

    return $payment->transaction;
}

function dcFine(Booking $b, int $fils, ?PaymentMethod $method = PaymentMethod::Cash): void
{
    $type = ViolationType::firstOrCreate(['name' => 'تأخير'], ['sort' => 1, 'is_active' => true]);
    BookingFines::add($b->fresh(), ['violation_type_id' => $type->id, 'amount' => $fils, 'note' => null, 'collection' => $method ? FineCollection::Now : FineCollection::Later,
        'method' => $method, 'branch_id' => test()->souq->id], test()->ad);
}

function dcCancel(Booking $b): void
{
    test()->travel(1)->minutes();
    expect(BookingCancellation::cancel($b->fresh(), (int) $b->fresh()->version, 'سبب', test()->ad))->toBeTrue();
    test()->travel(1)->minutes();
}

function dcCredit(): int
{
    return CreditEntry::query()->where('customer_id', test()->customer->id)->get()->sum(fn ($e) => $e->signedFils());
}

/* ---------- 1. the credit ---------- */

it('decision 1: a payment cancelled after its booking leaves the credit, and the other payments stay in it', function () {
    $b = dcEvent();
    $first = dcPay($b, 30_000);
    dcPay($b, 20_000);
    dcCancel($b);
    expect(dcCredit())->toBe(50_000);

    expect(RevenueEntries::cancel($first->id, 'لم تصل', $this->ad))->toBeNull();
    expect(dcCredit())->toBe(20_000);
});

it('decision 1: a «رصيد العميل» payment gives its amount back once, whichever is cancelled first', function (bool $bookingFirst) {
    CreditEntry::create(['customer_id' => $this->customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 30_000]);
    $b = dcEvent();
    $tx = dcPay($b, 30_000, PaymentMethod::CustomerCredit);
    $cash = dcPay($b, 10_000);
    $bookingFirst ? dcCancel($b) : RevenueEntries::cancel($tx->id, 'خطأ', $this->ad);
    $bookingFirst ? RevenueEntries::cancel($tx->id, 'خطأ', $this->ad) : dcCancel($b);
    expect(dcCredit())->toBe(40_000);

    RevenueEntries::cancel($cash->id, 'لم تصل', $this->ad);
    expect(dcCredit())->toBe(30_000);
})->with([true, false]);

it('decision 1: with a price that went down before the cancellation the money still leaves the credit once', function (array $order) {
    CreditEntry::create(['customer_id' => $this->customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 300_000]);
    $b = dcEvent(600_000);
    $tx = [dcPay($b, 300_000, PaymentMethod::CustomerCredit), dcPay($b, 300_000)];
    Booking::whereKey($b->id)->update(['final_price_fils' => 62_000]);
    BookingDifference::move($b->fresh(), $this->ad);
    dcCancel($b);
    expect(dcCredit())->toBe(600_000);

    foreach ($order as $i) {
        RevenueEntries::cancel($tx[$i]->id, 'خطأ', $this->ad);
    }
    expect(dcCredit())->toBe(300_000);   // only what she had before the booking
})->with([[[0, 1]], [[1, 0]]]);

/* ---------- 2. the fines ---------- */

it('decision 2: a paid fine is not credit, and BKG-14 says the amount that will be', function () {
    $b = dcEvent();
    dcPay($b, 50_000);
    dcFine($b, 15_000);
    Livewire::test(CancelWindow::class, ['bookingId' => $b->id, 'version' => $b->fresh()->version])->assertSeeHtml('المدفوع 50 د.أ');

    dcCancel($b);
    expect(dcCredit())->toBe(50_000);

    // the entry of the fine cancelled later: it was never in the credit
    $fine = Transaction::query()->where('amount_fils', 15_000)->sole();
    RevenueEntries::cancel($fine->id, 'خطأ', $this->ad);
    expect(dcCredit())->toBe(50_000);
});

it('decision 2: a fine still unpaid takes nothing from the credit', function () {
    $b = dcEvent();
    dcPay($b, 50_000);
    dcFine($b, 15_000, null);
    dcCancel($b);
    expect(dcCredit())->toBe(50_000);
});

it('decision 2: a fine paid from the credit stays paid; its entry cancelled later gives it back', function () {
    CreditEntry::create(['customer_id' => $this->customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 15_000]);
    $b = dcEvent();
    dcFine($b, 15_000, PaymentMethod::CustomerCredit);
    dcCancel($b);
    expect(dcCredit())->toBe(0);

    RevenueEntries::cancel(Transaction::query()->sole()->id, 'خطأ', $this->ad);
    expect(dcCredit())->toBe(15_000);
});

it('decision 2: points used for a fine do not come back, points used for the booking do', function () {
    PointsEntry::create(['customer_id' => $this->customer->id, 'kind' => PointsKind::Earned, 'points' => 500, 'note' => 'x']);
    $b = dcEvent();
    dcPay($b, 20_000, PaymentMethod::LoyaltyPoints);
    dcFine($b, 10_000, PaymentMethod::LoyaltyPoints);
    $used = 500 - LoyaltyPoints::balanceOf($this->customer->id);
    $forFine = LoyaltyPoints::pointsFor(10_000, LoyaltyPoints::pointsPerJod());
    expect($used)->toBeGreaterThan($forFine);

    dcCancel($b);
    expect(LoyaltyPoints::balanceOf($this->customer->id))->toBe(500 - $forFine)->and(dcCredit())->toBe(0);
});

/* ---------- 3. the price ---------- */

it('decision 3: a sale with a price of zero is refused with E-003', function () {
    Livewire::test(SaleBookingForm::class)->set('final_price', '0')->call('save')->assertHasErrors('final_price')->assertSee(msg('E-003'));
    expect(Booking::count())->toBe(0);
});

/* ---------- 4. the team ---------- */

it('decision 4: the staff member on the team hears of the postponement and the cancellation, in the app and by WhatsApp', function () {
    $b = dcEvent();
    BookingTeam::save($b, null, ['kind' => 'user', 'person_id' => $this->em->id, 'role' => 'منسقة', 'amount' => '0', 'color_id' => null, 'note' => null], $this->ad);
    BookingPostponement::postpone($b->fresh(), (int) $b->fresh()->version, null, null, $this->ad);

    $notice = Notification::query()->where('user_id', $this->em->id)->where('code', 'N-06')->sole();
    expect($notice->text)->toBe('تم تأجيل مناسبة يوم 10/02/2027، وسنبلغكم بالموعد الجديد.')->and($notice->link)->toBe(route('bkg07', $b->id))
        ->and(Message::query()->where('recipient_type', 'user')->where('recipient_id', $this->em->id)->where('template_code', 'N-06')->sole()->body)->toBe($notice->text);

    Livewire::test(CancelWindow::class, ['bookingId' => $b->id, 'version' => $b->fresh()->version])->assertSeeInOrder(['ستصل رسائل إلغاء إلى', 'ليان']);
    dcCancel($b);
    expect(Notification::query()->where('user_id', $this->em->id)->where('code', 'N-05')->sole()->text)->toStartWith('تم إلغاء مناسبة يوم 10/02/2027')
        ->and(Message::query()->where('recipient_type', 'user')->where('template_code', 'N-05')->count())->toBe(1);
});
