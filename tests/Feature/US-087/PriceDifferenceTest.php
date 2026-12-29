<?php

/*
 * US-087 · BR-080: a booking's price goes down below what was paid (a wedding of 600 becomes a graduation of 62): the
 * difference is the customer's credit. No criterion covers it: decided by Leen, 28-12-2026 (App\Support\BookingDifference).
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\FineCollection;
use App\Enums\FineStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\HennaBookingForm;
use App\Livewire\Customers\CustomerPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingFine;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\BookingBalance;
use App\Support\BookingCancellation;
use App\Support\BookingContract;
use App\Support\BookingFines;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->graduation = EventType::factory()->create(['name' => 'تخرج']);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
});

/** A confirmed wedding of 1000 with the payments given (in dinars). */
function diffEvent(array $paid = [600], array $attrs = []): Booking
{
    $b = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'venue' => 'قاعة الياسمين', 'final_price_fils' => 1_000_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id, ...$attrs,
    ]);
    foreach ($paid as $jod) {
        diffPay($b, $jod);
    }

    return $b->fresh();
}

function diffPay(Booking $b, int $jod, PaymentMethod $method = PaymentMethod::Cash): BookingPayment
{
    return PaymentRecorder::record($b->id, [
        'amount' => $jod * 1000, 'method' => $method, 'branch_id' => test()->souq->id, 'paid_at' => CarbonImmutable::now('Asia/Amman'),
        'received_by' => test()->em->id, 'reference_no' => null, 'note' => null,
    ], test()->em)[0];
}

/** «حفظ التعديلات» in BKG-03 with a new price, a minute later. */
function diffPrice(Booking $b, string $price)
{
    test()->travel(1)->minutes();

    return Livewire::actingAs(test()->em)->test(EventBookingForm::class, ['booking' => Booking::find($b->id)])
        ->set('event_type_id', (string) test()->graduation->id)->set('final_price', $price)
        ->call('saveChanges')->assertHasNoErrors();
}

function diffCredit(): int
{
    return PaymentRecorder::creditOf(test()->customer->id);
}

it('US-087 BR-080 a wedding with 600 paid becomes a graduation of 62: 538 is her credit, and nothing remains', function () {
    $b = diffEvent();

    Livewire::actingAs($this->em)->test(EventBookingForm::class, ['booking' => $b])->set('final_price', '62')
        ->assertSee('+ 538 د.أ');   // «مراجعة التغييرات» says it before saving
    diffPrice($b, '62');

    $fresh = $b->fresh();
    expect(diffCredit())->toBe(538_000)
        ->and($fresh->final_price_fils)->toBe(62_000)
        ->and($fresh->paid_fils)->toBe(62_000)
        ->and(BookingBalance::remaining($fresh))->toBe(0)
        ->and(BookingPayment::sole()->amount_fils)->toBe(600_000)   // the payment and its entry stay as they were
        ->and(BookingPayment::sole()->transaction->amount_fils)->toBe(600_000);

    $row = AuditLog::where('action', 'update')->where('entity_type', Booking::class)->where('entity_id', $b->id)->sole();
    expect(collect($row->changes)->firstWhere('field', 'رصيد العميل')['to'])->toBe('+ '.money(538_000));

    Livewire::actingAs($this->em)->test(CustomerPage::class, ['customer' => $this->customer->id])->call('show', 'credit')
        ->assertSee('فرق سعر الحجز '.$b->number);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])->call('show', 'payments')
        ->assertSee('فرق سعر الحجز '.$b->number);
    $sheet = BookingContract::data($fresh);
    expect([$sheet['moved'], $sheet['paid'], $sheet['remaining']])->toBe([538_000, 62_000, 0]);
});

it('US-087 BR-080 saving again moves nothing more, and a price still above what was paid moves nothing', function () {
    $b = diffEvent();
    diffPrice($b, '700');
    expect(diffCredit())->toBe(0)->and(BookingBalance::remaining($b->fresh()))->toBe(100_000);

    diffPrice($b, '62');
    diffPrice($b, '62');
    diffPrice($b, '50');
    expect(diffCredit())->toBe(550_000)->and(CreditEntry::count())->toBe(2);
});

it('US-087 BR-080 a booking overpaid before this fix gets its credit at the next save, with no other change', function () {
    $b = diffEvent([600]);
    $b->forceFill(['final_price_fils' => 62_000, 'event_type_id' => $this->graduation->id])->saveQuietly();

    diffPrice($b, '62');
    expect(diffCredit())->toBe(538_000);
});

it('US-087 BR-080 cancelling the booking afterwards gives only the 62 left: 600 in all, never twice', function () {
    $b = diffEvent();
    diffPrice($b, '62');

    BookingCancellation::cancel($b->fresh(), (int) $b->fresh()->version, 'طلب العميل', $this->em);
    expect(diffCredit())->toBe(600_000);
});

it('US-087 BR-080 a price that goes up again takes nothing from the credit; she pays the rest with it', function () {
    $b = diffEvent();
    diffPrice($b, '62');
    diffPrice($b, '100');
    expect(diffCredit())->toBe(538_000)->and(BookingBalance::remaining($b->fresh()))->toBe(38_000);

    $p = diffPay($b, 20, PaymentMethod::CustomerCredit);
    expect(diffCredit())->toBe(518_000)
        ->and(BookingBalance::remaining($b->fresh()))->toBe(18_000)
        ->and(BookingBalance::paidUpTo($p))->toBe(82_000);

    RevenueEntries::cancel($p->transaction_id, 'خطأ', $this->em);   // made after the move: only its own 20 comes back
    expect(diffCredit())->toBe(538_000)->and(BookingBalance::remaining($b->fresh()))->toBe(38_000);
});

it('US-087 BR-080 the payment itself cancelled in FIN-01: its money leaves the credit too', function () {
    $b = diffEvent();
    diffPrice($b, '62');

    RevenueEntries::cancel(BookingPayment::sole()->transaction_id, 'سُجلت بالخطأ', $this->em);
    expect(diffCredit())->toBe(0)
        ->and($b->fresh()->paid_fils)->toBe(0)
        ->and(BookingBalance::remaining($b->fresh()))->toBe(62_000)
        ->and(CreditEntry::latest('id')->first()->direction)->toBe(CreditDirection::Out);
});

it('US-087 BR-080 the customer changed between two lower prices: a cancelled payment takes from each only what she got', function () {
    $b = diffEvent([100, 200]);
    diffPrice($b, '250');                                                      // 50 to ليلى
    $other = Customer::factory()->create(['name' => 'هبة', 'phone' => '962795550002']);
    $b->fresh()->update(['customer_id' => $other->id]);
    diffPrice($b, '100');                                             // 150 to هبة
    expect(PaymentRecorder::creditOf($this->customer->id))->toBe(50_000)->and(PaymentRecorder::creditOf($other->id))->toBe(150_000);

    expect(RevenueEntries::cancel($b->payments()->latest('id')->first()->transaction_id, 'لم تصل', $this->em))->toBeNull();
    $signed = fn (Customer $c) => (int) CreditEntry::where('customer_id', $c->id)->get()->sum(fn ($e) => $e->signedFils());
    expect($signed($other))->toBe(0)->and($signed($this->customer))->toBe(0)
        ->and(BookingBalance::paid($b->fresh()))->toBe(100_000);
});

it('US-087 A-13 with no customer the money stays as revenue; money paid with points never becomes credit', function () {
    $b = diffEvent([], ['customer_id' => null]);
    diffPay($b, 600);
    diffPrice($b, '62');
    expect(CreditEntry::count())->toBe(0);

    $c = diffEvent([500]);
    BookingPayment::factory()->create(['booking_id' => $c->id, 'amount_fils' => 100_000, 'method' => PaymentMethod::LoyaltyPoints]);
    diffPrice($c, '62');
    expect(diffCredit())->toBe(500_000);
});

it('US-087 BR-080 the active fines count in the total; a paid fine that is cancelled goes to her credit', function () {
    $b = diffEvent();
    $fine = BookingFine::create([
        'booking_id' => $b->id, 'violation_type_id' => ViolationType::create(['name' => 'كسر', 'sort' => 1])->id,
        'amount_fils' => 20_000, 'collection' => FineCollection::Later, 'status' => FineStatus::Active, 'created_by' => $this->em->id,
    ]);
    diffPrice($b, '62');
    expect(diffCredit())->toBe(518_000);

    BookingFines::cancel($fine, 'خطأ', $this->em);
    expect(diffCredit())->toBe(538_000)->and($b->fresh()->paid_fils)->toBe(62_000);
});

it('US-087 BR-080 a henna drawing whose price goes down gives the difference too', function () {
    $b = Booking::factory()->create([
        'type' => 'henna', 'status' => BookingStatus::Confirmed, 'branch_id' => $this->souq->id, 'customer_id' => $this->customer->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'final_price_fils' => 40_000, 'created_by' => $this->em->id,
    ]);
    diffPay($b, 40);
    $this->travel(1)->minutes();

    Livewire::actingAs($this->em)->test(HennaBookingForm::class, ['booking' => $b->id])->set('final_price', '25')->call('save')->assertHasNoErrors();
    expect(diffCredit())->toBe(15_000)->and($b->fresh()->paid_fils)->toBe(25_000);
});
