<?php

/*
 * US-036a · BKG-03 #27 «حفظ وتأكيد» with the deposit (fields 22–25), C-103 and S-102.
 * Review changes: built as two PRs; this one covers AC-1, AC-2 and AC-5. The confirmation effects (AC-3, AC-4:
 * N-01, N-10, N-17, warehouse tasks, payables, commission) come in US-036b inside BookingConfirmation::confirm().
 * AC-1 asserts the revenue entry record (FIN-01 is US-065).
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Bookings\EventBookingForm;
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
use App\Support\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'ريم']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
});

function confForm(?Booking $b = null, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(EventBookingForm::class, $b ? ['booking' => $b] : []);
}

/** Every confirmation field filled, final price 500, no deposit yet. */
function confFilled(?User $as = null)
{
    return confForm(as: $as)->set('branch_id', (string) test()->souq->id)
        ->set('event_type_id', (string) test()->wedding->id)->set('event_date', '20/06/2027')
        ->set('start', '7:00 م')->set('end', '11:00 م')->set('venue', 'قاعة الياسمين')
        ->set('final_price', '500');
}

/* ---------- acceptance criteria ---------- */

it('US-036 AC-1 price 500 with a 100 cash deposit: confirmed with a new number, «عربون» 100 pending, remaining 400', function () {
    confFilled()->set('deposit', '100')
        ->assertSeeHtml('data-trem>400 د.أ')
        ->call('checkConfirm')->assertReturned('100')->assertHasNoErrors()
        ->call('saveConfirm')->assertHasNoErrors()
        ->assertRedirect(route('bkg07', Booking::sole()));

    $b = Booking::sole();
    expect($b->status)->toBe(BookingStatus::Confirmed)
        ->and($b->number)->toBe('DB-2026-0001')
        ->and($b->final_price_fils)->toBe(500_000)
        ->and($b->paid_fils)->toBe(100_000)
        ->and($b->remaining_fils)->toBe(400_000);

    $p = BookingPayment::sole();
    expect($p->kind)->toBe(PaymentKind::Deposit)
        ->and($p->amount_fils)->toBe(100_000)
        ->and($p->method)->toBe(PaymentMethod::Cash)
        ->and($p->branch_id)->toBe($this->souq->id)
        ->and($p->received_by)->toBe($this->em->id)
        ->and($p->transaction->status)->toBe(TransactionStatus::Pending)
        ->and($p->transaction->kind)->toBe('deposit')
        ->and($p->transaction->number)->toBe('RV-2026-00001');

    expect(session('toast'))->toBe(['text' => msg('S-102', ['الرقم' => 'DB-2026-0001']), 'kind' => 's']);
});

it('US-036 AC-2 with no deposit, «حفظ وتأكيد» shows E-101 and saves nothing', function () {
    confFilled()->call('checkConfirm')->assertHasErrors(['deposit'])->assertSee(msg('E-101'))->assertSet('step', 4);
    confFilled()->call('saveConfirm')->assertHasErrors(['deposit']);

    expect(Booking::count())->toBe(0)->and(BookingPayment::count())->toBe(0)->and(Transaction::count())->toBe(0);
});

it('US-036 AC-5 a booking with no team is confirmed', function () {
    confFilled()->set('deposit', '50')->call('saveConfirm')->assertHasNoErrors();

    $b = Booking::sole();
    expect($b->assignments()->count())->toBe(0)->and($b->status)->toBe(BookingStatus::Confirmed);
});

/* ---------- confirmation fields and deposit rules ---------- */

it('US-036 every confirmation field is required: start, end, venue and final price show E-001', function () {
    confForm()->set('branch_id', (string) $this->souq->id)->set('event_type_id', (string) $this->wedding->id)
        ->set('event_date', '20/06/2027')->set('deposit', '100')
        ->call('checkConfirm')
        ->assertHasErrors(['start', 'end', 'venue', 'final_price'])
        ->assertSet('step', 1);
    expect(Booking::count())->toBe(0);
});

it('US-036 a deposit above the final price shows E-102; E-003 for a zero deposit or price', function () {
    confFilled()->set('deposit', '600')->call('checkConfirm')
        ->assertHasErrors(['deposit'])->assertSee(msg('E-102', ['المتبقي' => '500']));
    confFilled()->set('deposit', '0')->call('checkConfirm')->assertHasErrors(['deposit'])->assertSee(msg('E-003'));
    confFilled()->set('final_price', '0')->set('deposit', '10')->call('checkConfirm')->assertHasErrors(['final_price'])->assertSet('step', 2);
    expect(Booking::count())->toBe(0);
});

it('US-036 the box day closed shows E-401 on «الصندوق»', function () {
    CashClosing::create(['branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'closed_by' => $this->em->id, 'closed_at' => now()]);

    confFilled()->set('deposit', '100')->call('checkConfirm')
        ->assertHasErrors(['cash_branch_id'])->assertSee(msg('E-401', ['الفرع' => 'فرع السوق']));

    // another box that is open
    confFilled()->set('deposit', '100')->set('cash_branch_id', (string) $this->mall->id)->call('saveConfirm')->assertHasNoErrors();
    expect(BookingPayment::sole()->branch_id)->toBe($this->mall->id)
        ->and(Booking::sole()->branch_id)->toBe($this->souq->id);
});

it('US-036 «الصندوق» follows the booking branch until it is changed', function () {
    confForm()->assertSet('cash_branch_id', (string) $this->souq->id)
        ->set('branch_id', (string) $this->mall->id)->assertSet('cash_branch_id', (string) $this->mall->id)
        ->set('cash_branch_id', (string) $this->souq->id)            // changed by hand
        ->set('branch_id', (string) Branch::create(['name' => 'فرع ثالث', 'sort' => 3])->id)
        ->assertSet('cash_branch_id', (string) $this->souq->id);
});

it('US-036 «رصيد العميل» shows only with credit, has no box, and above the credit shows E-103', function () {
    $c = Customer::factory()->create();
    confFilled()->set('customer_id', $c->id)->assertDontSee('رصيد العميل');

    CreditEntry::create(['customer_id' => $c->id, 'direction' => CreditDirection::In, 'amount_fils' => 80_000]);
    confFilled()->set('customer_id', $c->id)->assertSee('رصيد العميل (المتاح 80 د.أ)')
        ->set('pay_method', 'customer_credit')->assertDontSee('الصندوق')
        ->set('deposit', '90')->call('checkConfirm')->assertHasErrors(['pay_method'])->assertSee(msg('E-103', ['الرصيد' => '80']));

    confFilled()->set('customer_id', $c->id)->set('pay_method', 'customer_credit')->set('deposit', '80')
        ->call('saveConfirm')->assertHasNoErrors();
    expect(PaymentRecorder::creditOf($c->id))->toBe(0)
        ->and(BookingPayment::sole()->method)->toBe(PaymentMethod::CustomerCredit);
});

it('US-036 «رقم المرجع» shows for CliQ and bank transfer and is kept on the deposit', function () {
    confFilled()->assertDontSee('رقم المرجع')->set('pay_method', 'bank')->assertSee('رقم المرجع')
        ->set('reference_no', 'TRF-55')->set('deposit', '100')->call('saveConfirm')->assertHasNoErrors();

    expect(BookingPayment::sole()->reference_no)->toBe('TRF-55')
        ->and(BookingPayment::sole()->method)->toBe(PaymentMethod::Bank);
});

it('US-036 «نقاط الولاء» is not offered yet (US-084)', function () {
    confFilled()->assertDontSee('نقاط الولاء')
        ->set('pay_method', 'loyalty_points')->set('deposit', '10')->call('checkConfirm')->assertHasErrors(['pay_method']);
});

it('US-036 the C-103 and S-102 texts come from the FSD', function () {
    expect(msg('E-101'))->toBe('أدخل مبلغ العربون لتأكيد الحجز.')
        ->and(msg('S-102', ['الرقم' => 'DB-2026-0007']))->toBe('تم تأكيد الحجز DB-2026-0007.')
        ->and(msg('C-103', ['المبلغ' => '100']))->toStartWith('تأكيد الحجز بعربون 100 د.أ؟');
});

/* ---------- a draft confirmed from its form ---------- */

it('US-036 an existing draft is confirmed from its form with the changes saved and the status audited', function () {
    $draft = Booking::factory()->create([
        'status' => BookingStatus::Draft, 'branch_id' => $this->souq->id, 'event_type_id' => $this->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'venue' => null, 'final_price_fils' => 0, 'paid_fils' => 0, 'created_by' => $this->em->id,
    ]);

    confForm($draft)->assertSet('final_price', '')
        ->set('venue', 'قاعة الياسمين')->set('final_price', '700')->set('deposit', '200')
        ->call('saveConfirm')->assertHasNoErrors()->assertRedirect(route('bkg07', $draft));

    $draft->refresh();
    expect($draft->status)->toBe(BookingStatus::Confirmed)
        ->and($draft->venue)->toBe('قاعة الياسمين')
        ->and($draft->final_price_fils)->toBe(700_000)
        ->and($draft->remaining_fils)->toBe(500_000)
        ->and(AuditLog::where('entity_id', $draft->id)->where('action', Audit::PAYMENT)->count())->toBe(1)
        ->and(AuditLog::where('entity_id', $draft->id)->where('action', Audit::UPDATE)->get()
            ->flatMap(fn ($l) => collect($l->changes)->pluck('field'))->all())->toContain('الحالة', 'السعر النهائي', 'المكان');
});

it('US-036 the final price is kept with a draft and the deposit is not', function () {
    confFilled()->set('deposit', '100')->call('saveDraft')->assertHasNoErrors();

    expect(Booking::sole()->status)->toBe(BookingStatus::Draft)
        ->and(Booking::sole()->final_price_fils)->toBe(500_000)
        ->and(BookingPayment::count())->toBe(0);
});

it('US-036 a failure while recording the deposit leaves nothing saved', function () {
    // the box closes between the check and the save: the locked check refuses, and the new booking is rolled back
    $lw = confFilled()->set('deposit', '100');
    $lw->call('checkConfirm')->assertHasNoErrors();
    CashClosing::create(['branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'closed_by' => $this->em->id, 'closed_at' => now()]);
    $lw->call('saveConfirm')->assertHasErrors(['cash_branch_id']);

    expect(Booking::count())->toBe(0)->and(Transaction::count())->toBe(0);
});

it('US-036 the same «حفظ وتأكيد» sent twice within 10 seconds makes one booking', function () {
    confFilled()->set('deposit', '100')->call('saveConfirm');
    confFilled()->set('deposit', '100')->call('saveConfirm');

    expect(Booking::count())->toBe(1)->and(BookingPayment::count())->toBe(1);
});

it('US-036 the summary and the bottom bar show the price and the remaining after the deposit', function () {
    confFilled()->set('deposit', '120.5')->set('step', 4)
        ->assertSeeHtml('data-tfinal>500 د.أ')
        ->assertSeeHtml('data-trem>379.500 د.أ')
        ->assertSee('عرس')->assertSee('بدون عميل')->assertSee('حفظ وتأكيد');
});

/* ---------- who may confirm ---------- */

it('US-036 SA, AD and EM may confirm; WH is refused on the server', function () {
    foreach ([Role::SA, Role::AD] as $role) {
        confFilled(User::factory()->role($role)->create())->set('deposit', '10')->call('saveConfirm')->assertHasNoErrors();
    }
    expect(Booking::where('status', BookingStatus::Confirmed)->count())->toBe(2);

    Livewire::actingAs(User::factory()->role(Role::WH)->create())->test(EventBookingForm::class)->assertForbidden();
});
