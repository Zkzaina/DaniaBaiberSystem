<?php

/*
 * US-035 · BKG-10 تسجيل دفعة.
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Bookings\PaymentForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Audit;
use App\Support\BookingBalance;
use App\Support\BookingConfirmation;
use App\Support\Msg;
use App\Support\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', 'Asia/Amman'));
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
});

/** A confirmed event booking (factory, US-036 builds confirming) with a final price and what was already paid. */
function payBooking(int $priceFils = 650_000, int $paidFils = 0, array $attrs = []): Booking
{
    $b = Booking::factory()->create(array_merge(['final_price_fils' => $priceFils, 'event_type_id' => EventType::factory()->create()->id], $attrs));
    if ($paidFils > 0) {
        BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => $paidFils, 'paid_at' => now()->subDays(3)]);
        Booking::whereKey($b->id)->update(['paid_fils' => $paidFils]);
    }

    return $b->fresh();
}

function payForm(Booking $b, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(PaymentForm::class, ['booking' => $b]);
}

/* ---------- acceptance criteria ---------- */

it('US-035 AC-1 with 300 remaining, 350 shows E-102 with the remaining 300', function () {
    $b = payBooking(650_000, 350_000);

    payForm($b)->set('amount', '350')->call('submit')
        ->assertHasErrors(['amount'])->assertSee(msg('E-102', ['المتبقي' => '300']));
    expect(BookingPayment::where('booking_id', $b->id)->count())->toBe(1);
});

it('US-035 AC-2 with 300 remaining, 300 in cash is «تكملة», a revenue entry waits for confirmation and the remaining is 0', function () {
    $b = payBooking(650_000, 350_000);

    payForm($b)->assertSee('300')->set('amount', '300')->assertSee('تكملة')->call('submit')
        ->assertHasNoErrors()->assertSee(msg('S-109', ['المبلغ' => '300']))->assertSee('طباعة الإيصال');

    $p = BookingPayment::where('booking_id', $b->id)->latest('id')->first();
    expect($p->kind)->toBe(PaymentKind::Completion)
        ->and($p->method)->toBe(PaymentMethod::Cash)
        ->and($p->amount_fils)->toBe(300_000)
        ->and($p->received_by)->toBe($this->em->id)
        ->and($p->transaction->status)->toBe(TransactionStatus::Pending)
        ->and($p->transaction->number)->toBe('RV-2026-00001')
        ->and($p->transaction->amount_fils)->toBe(300_000)
        ->and($p->transaction->box_date->toDateString())->toBe('2026-12-24')
        ->and($b->fresh()->paid_fils)->toBe(650_000)
        ->and($b->fresh()->remaining_fils)->toBe(0);
});

it('US-035 AC-3 a draft with no venue shows E-124 with the missing field and saves nothing', function () {
    $b = payBooking(500_000, 0, ['status' => BookingStatus::Draft, 'venue' => null]);

    payForm($b)->set('amount', '100')->call('submit')
        ->assertHasErrors(['booking'])
        ->assertSee(msg('E-124', ['الحقول' => 'المكان']))
        ->assertNotDispatched('payment-confirm-draft');

    expect(BookingPayment::count())->toBe(0)
        ->and($b->fresh()->status)->toBe(BookingStatus::Draft);
});

it('US-035 AC-4 a payment dated yesterday on the Souq box closed for yesterday shows E-401', function () {
    $b = payBooking(650_000);
    CashClosing::create(['branch_id' => $b->branch_id, 'closing_date' => '2026-12-23', 'closed_by' => $this->em->id, 'closed_at' => now()->subHours(20)]);

    payForm($b)->set('amount', '100')->set('paid_date', '23/12/2026')->set('paid_time', '6:00 م')->call('submit')
        ->assertHasErrors(['paid_date'])->assertSee(msg('E-401', ['الفرع' => Branch::find($b->branch_id)->name]));
    expect(BookingPayment::count())->toBe(0);

    // today is open
    payForm($b)->set('amount', '100')->call('submit')->assertHasNoErrors();
    expect(BookingPayment::count())->toBe(1);
});

it('US-035 AC-5 with a credit of 50, paying 40 by «رصيد العميل» leaves 10 and moves no box', function () {
    $customer = Customer::factory()->create();
    $b = payBooking(650_000, 0, ['customer_id' => $customer->id]);
    CreditEntry::create(['customer_id' => $customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 50_000, 'note' => 'رصيد تجريبي']);

    payForm($b)->assertSee('رصيد العميل (المتاح 50 د.أ)')
        ->set('method', 'customer_credit')->assertDontSee('الصندوق')
        ->set('amount', '40')->call('submit')->assertHasNoErrors();

    $p = BookingPayment::sole();
    expect(PaymentRecorder::creditOf($customer->id))->toBe(10_000)
        ->and($p->method)->toBe(PaymentMethod::CustomerCredit)
        ->and($p->transaction->method->movesBox())->toBeFalse()
        ->and($p->transaction->status)->toBe(TransactionStatus::Pending)   // UC-02: Pending as the FSD says
        ->and(CreditEntry::where('direction', CreditDirection::Out)->sole()->payment_id)->toBe($p->id);

    // no box movement: nothing in cash, CliQ or bank
    expect(Transaction::whereIn('method', ['cash', 'cliq', 'bank'])->count())->toBe(0);
});

it('US-035 AC-6 «طباعة الإيصال» opens DOC-02 for that payment', function () {
    $b = payBooking(650_000);

    payForm($b)->set('amount', '100')->call('submit')
        ->assertSeeHtml('href="'.route('doc02', BookingPayment::sole()->id).'"');

    $this->actingAs($this->em)->get(route('doc02', BookingPayment::sole()->id))->assertOk()->assertSee('إيصال قبض '.BookingPayment::sole()->transaction->number);   // built by US-053
});

/* ---------- the draft is confirmed by its first payment ---------- */

it('US-035 a complete draft asks C-103, then the payment confirms it as «عربون»', function () {
    $b = payBooking(500_000, 0, ['status' => BookingStatus::Draft]);
    $version = $b->version;

    payForm($b)->set('amount', '150')->call('submit')
        ->assertDispatched('payment-confirm-draft', amount: '150');
    expect(BookingPayment::count())->toBe(0);

    payForm($b)->set('amount', '150')->call('save')->assertHasNoErrors()->assertSee('تم تأكيد الحجز');

    $b->refresh();
    expect($b->status)->toBe(BookingStatus::Confirmed)
        ->and($b->version)->toBe($version + 1)
        ->and(BookingPayment::sole()->kind)->toBe(PaymentKind::Deposit)
        ->and(AuditLog::where('entity_id', $b->id)->where('action', Audit::UPDATE)->latest('id')->first()->changes[0])
        ->toMatchArray(['field' => 'الحالة']);
});

it('US-035 the C-103 text and buttons come from the FSD', function () {
    expect(msg('C-103', ['المبلغ' => '150']))->toBe('تأكيد الحجز بعربون 150 د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع.')
        ->and(Msg::buttons('C-103'))->toBe(['تأكيد', 'تراجع']);
});

it('US-035 E-124 lists every missing confirmation field in the form order', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::Draft, 'event_type_id' => EventType::factory()->create()->id, 'starts_at' => null, 'ends_at' => null, 'venue' => null, 'final_price_fils' => 0]);

    expect(BookingConfirmation::missing($b))->toBe(['وقت البداية', 'وقت النهاية', 'المكان', 'السعر النهائي']);
});

/* ---------- kinds, fields and rules ---------- */

it('US-035 the kind follows the amount: «عربون» first, then «دفعة», then «تكملة»', function () {
    $b = payBooking(600_000);

    payForm($b)->set('amount', '100')->assertSee('عربون')->call('submit');
    payForm($b)->set('amount', '200')->assertSeeHtml('data-kind>دفعة')->call('submit');
    payForm($b)->call('fillRemaining')->assertSet('amount', '300')->call('submit');

    expect(BookingPayment::orderBy('id')->get()->map(fn ($p) => $p->kind)->all())
        ->toBe([PaymentKind::Deposit, PaymentKind::Payment, PaymentKind::Completion])
        ->and($b->fresh()->remaining_fils)->toBe(0);
});

it('US-035 a cancelled payment does not count in the remaining (A-49)', function () {
    $b = payBooking(500_000);
    $p = BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 200_000]);
    $p->transaction->update(['status' => TransactionStatus::Cancelled]);

    payForm($b)->assertSee('500 د.أ');
    expect(BookingBalance::remaining($b))->toBe(500_000);
});

it('US-035 amount, date and receiver checks: E-001, E-003, E-116', function () {
    $b = payBooking(650_000);

    payForm($b)->set('amount', '')->call('submit')->assertHasErrors(['amount'])->assertSee(msg('E-001'));
    payForm($b)->set('amount', '0')->call('submit')->assertHasErrors(['amount'])->assertSee(msg('E-003'));
    payForm($b)->set('amount', '1.2345')->call('submit')->assertHasErrors(['amount']);
    payForm($b)->set('amount', '10')->set('paid_date', '25/12/2026')->call('submit')->assertHasErrors(['paid_date'])->assertSee(msg('E-116'));
    payForm($b)->set('amount', '10')->set('received_by', '')->call('submit')->assertHasErrors(['received_by']);
    payForm($b)->set('amount', '10')->set('note', str_repeat('م', 256))->call('submit')->assertSee(msg('E-009', ['الحد' => 255]));
    expect(BookingPayment::count())->toBe(0);
});

it('US-035 «رصيد العميل» above the credit shows E-103; with no credit the method is not offered', function () {
    $customer = Customer::factory()->create();
    $b = payBooking(650_000, 0, ['customer_id' => $customer->id]);

    payForm($b)->assertDontSee('رصيد العميل')
        ->set('method', 'customer_credit')->set('amount', '10')->call('submit')->assertHasErrors(['method']);

    CreditEntry::create(['customer_id' => $customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 20_000]);
    payForm($b)->set('method', 'customer_credit')->set('amount', '30')->call('submit')
        ->assertHasErrors(['method'])->assertSee(msg('E-103', ['الرصيد' => '20']));
});

it('US-035 «رقم المرجع» shows for CliQ and bank transfer and is kept', function () {
    $b = payBooking(650_000);

    payForm($b)->assertDontSee('رقم المرجع')->set('method', 'cliq')->assertSee('رقم المرجع')
        ->set('reference_no', 'CLQ-778')->set('amount', '25')->call('submit')->assertHasNoErrors();

    expect(BookingPayment::sole()->reference_no)->toBe('CLQ-778')
        ->and(BookingPayment::sole()->transaction->method)->toBe(PaymentMethod::Cliq);
});

it('US-035 «المستلم» defaults to the current AD or EM, and starts empty for SA', function () {
    $b = payBooking(650_000);
    $sa = User::factory()->role(Role::SA)->create();

    payForm($b)->assertSet('received_by', (string) $this->em->id);
    payForm($b, $sa)->assertSet('received_by', '')->set('amount', '10')->call('submit')->assertHasErrors(['received_by']);
});

it('US-035 the payment is written to the booking audit trail as «إنشاء دفعة» with its values', function () {
    $b = payBooking(650_000);

    payForm($b)->set('amount', '100')->set('note', 'دفعة نقدية')->call('submit');

    $log = AuditLog::where('action', Audit::PAYMENT)->sole();
    expect($log->entity_id)->toBe($b->id)
        ->and(collect($log->changes)->pluck('to', 'field')->all())->toMatchArray([
            'النوع' => 'عربون', 'المبلغ' => '100 د.أ', 'طريقة الدفع' => 'نقداً', 'المستلم' => 'ريم', 'ملاحظة' => 'دفعة نقدية',
        ])
        ->and(__('audit.actions.payment'))->toBe('إنشاء دفعة');
});

it('US-035 the same payment sent again within 10 seconds is saved once', function () {
    $b = payBooking(650_000);

    $lw = payForm($b)->set('amount', '50');
    $lw->call('save');
    payForm($b)->set('amount', '50')->call('save');

    expect(BookingPayment::count())->toBe(1);
});

it('US-035 two payments together cannot pass the remaining: the second sees the locked total', function () {
    $b = payBooking(300_000);

    PaymentRecorder::record($b->id, [
        'amount' => 200_000, 'method' => PaymentMethod::Cash, 'branch_id' => $b->branch_id,
        'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => $this->em->id, 'reference_no' => null, 'note' => null,
    ], $this->em);

    expect(fn () => PaymentRecorder::record($b->id, [
        'amount' => 200_000, 'method' => PaymentMethod::Bank, 'branch_id' => $b->branch_id,
        'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => $this->em->id, 'reference_no' => null, 'note' => null,
    ], $this->em))->toThrow(ValidationException::class);
    expect(BookingPayment::count())->toBe(1);
});

/* ---------- who may open it ---------- */

it('US-035 SA, AD and EM may open the window; WH is refused on the server', function () {
    $b = payBooking(650_000);
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('bkg10', $b->id))->assertOk()->assertSee('تسجيل دفعة');
    }
    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh)->get(route('bkg10', $b->id))->assertForbidden();
    Livewire::actingAs($wh)->test(PaymentForm::class, ['booking' => $b])->assertForbidden();
});

it('US-035 a cancelled booking or one with nothing left goes back to the booking page', function () {
    $cancelled = payBooking(650_000, 0, ['status' => BookingStatus::Cancelled]);
    $paid = payBooking(100_000, 100_000);

    payForm($cancelled)->assertRedirect(route('bkg07', $cancelled->id));
    payForm($paid)->assertRedirect(route('bkg07', $paid->id));
});
