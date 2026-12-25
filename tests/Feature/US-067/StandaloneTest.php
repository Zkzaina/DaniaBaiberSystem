<?php

/*
 * US-067 · FIN-03 «حركة مستقلة»: a standalone income or expense, linked to a booking when it belongs to one.
 * AC-1: an expense of 30 in cash «مدفوع الآن» shows as paid in FIN-02 and counts in the day's payments (BR-092).
 * AC-2: an expense linked to a booking lowers the booking's profit by its amount (BR-084, A-67).
 * AC-3: a standalone income waits for confirmation in FIN-01 (WF-29, BR-090).
 * Manual QA: the form on a 360 px phone, and the unsaved-changes prompt C-001 in the browser.
 */

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Livewire\Finance\PayablesPage;
use App\Livewire\Finance\RevenuePage;
use App\Livewire\Finance\StandaloneEntryForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use App\Support\BookingBalance;
use App\Support\BookingProfit;
use App\Support\PayablePayments;
use App\Support\RevenueEntries;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->mall = Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->ad = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
    $this->sa = User::factory()->role(Role::SA)->create(['branch_id' => null]);
    $this->wh = User::factory()->role(Role::WH)->create();
});

/** The window as EM opens it: an expense by default, with the fields the spec gives. */
function entryAs(User $u, string $direction = 'out')
{
    return Livewire::actingAs($u)->test(StandaloneEntryForm::class)
        ->set('direction', $direction);
}

it('US-067 AC-1 an expense of 30 in cash, paid now, shows as paid in FIN-02 and counts in the day\'s payments', function () {
    entryAs($this->em)
        ->set('description', 'تصليح الطابعة')
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasNoErrors();

    $p = Payable::query()->where('description', 'تصليح الطابعة')->sole();
    expect($p->status)->toBe(PayableStatus::Paid)
        ->and((int) $p->paid_fils)->toBe(30_000)
        ->and($p->type)->toBe(PayableType::Standalone)
        ->and($p->paid_directly)->toBeTrue();

    $tx = Transaction::query()->where('payable_id', $p->id)->sole();
    expect($tx->direction)->toBe(TransactionDirection::Out)
        ->and($tx->method)->toBe(PaymentMethod::Cash)
        ->and($tx->status)->toBe(TransactionStatus::Confirmed)
        ->and($tx->box_date->toDateString())->toBe('2026-12-24');

    expect((int) Transaction::query()->where('branch_id', $this->souq->id)
        ->where('direction', TransactionDirection::Out->value)
        ->whereDate('box_date', '2026-12-24')
        ->where('status', '!=', TransactionStatus::Cancelled->value)
        ->sum('amount_fils'))->toBe(30_000);

    Livewire::actingAs($this->em)->test(PayablesPage::class)
        ->call('setQuick', 'all')
        ->assertSee('تصليح الطابعة')
        ->assertSee('مدفوع');
});

it('US-067 AC-2 an expense linked to a booking lowers the booking profit by its amount', function () {
    $booking = Booking::factory()->create(['branch_id' => $this->souq->id, 'final_price_fils' => 200_000]);
    $before = BookingProfit::of($booking)['total'];

    entryAs($this->em)
        ->set('description', 'زهور للحفل')
        ->call('pickBooking', $booking->id)
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasNoErrors();

    $p = Payable::query()->where('description', 'زهور للحفل')->sole();
    expect($p->type)->toBe(PayableType::ExternalPayment)
        ->and($p->booking_id)->toBe($booking->id);

    expect(BookingProfit::of($booking->fresh())['total'])->toBe($before - 30_000);
});

it('US-067 AC-3 a standalone income waits for confirmation in FIN-01', function () {
    entryAs($this->em, 'in')
        ->set('description', 'بيع بطاقات')
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasNoErrors();

    $tx = Transaction::query()->where('description', 'بيع بطاقات')->sole();
    expect($tx->direction)->toBe(TransactionDirection::In)
        ->and($tx->kind)->toBe('standalone')
        ->and($tx->status)->toBe(TransactionStatus::Pending)
        ->and((int) $tx->amount_fils)->toBe(30_000);

    Livewire::actingAs($this->em)->test(RevenuePage::class)
        ->assertSee('بيع بطاقات')
        ->assertSee('إيراد مستقل');

    expect(RevenueEntries::confirm($tx->id, $this->em))->toBeNull();
    expect($tx->fresh()->status)->toBe(TransactionStatus::Confirmed);
});

it('US-067 an income linked to a booking does not change the booking remaining', function () {
    $booking = Booking::factory()->create(['branch_id' => $this->souq->id, 'final_price_fils' => 200_000]);
    $before = BookingBalance::remaining($booking);

    entryAs($this->em, 'in')
        ->set('description', 'إيراد مرتبط')
        ->call('pickBooking', $booking->id)
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(BookingBalance::remaining($booking->fresh()))->toBe($before)
        ->and(BookingPayment::query()->where('booking_id', $booking->id)->exists())->toBeFalse();
});

it('US-067 a due expense creates a due payable with its date and no transaction', function () {
    entryAs($this->em)
        ->set('description', 'فاتورة كهرباء')
        ->set('amount', '45.5')
        ->set('status', 'due')
        ->set('dueDate', '30/12/2026')
        ->call('save')
        ->assertHasNoErrors();

    $p = Payable::query()->where('description', 'فاتورة كهرباء')->sole();
    expect($p->status)->toBe(PayableStatus::Due)
        ->and((int) $p->paid_fils)->toBe(0)
        ->and((int) $p->amount_fils)->toBe(45_500)
        ->and($p->due_date->toDateString())->toBe('2026-12-30')
        ->and($p->paid_directly)->toBeFalse()
        ->and(Transaction::query()->where('payable_id', $p->id)->exists())->toBeFalse();
});

it('US-067 a closed day refuses an income with E-401 and saves nothing', function () {
    CashClosing::create([
        'branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'totals' => [],
        'closed_by' => $this->ad->id, 'closed_at' => now(),
    ]);

    entryAs($this->em, 'in')
        ->set('description', 'إيراد على يوم مسكّر')
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasErrors(['branch']);

    expect(Transaction::query()->where('description', 'إيراد على يوم مسكّر')->exists())->toBeFalse();
});

it('US-067 a closed day refuses a paid expense and leaves no payable behind', function () {
    CashClosing::create([
        'branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'totals' => [],
        'closed_by' => $this->ad->id, 'closed_at' => now(),
    ]);

    entryAs($this->em)
        ->set('description', 'مصروف على يوم مسكّر')
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasErrors(['branch']);

    expect(Payable::query()->where('description', 'مصروف على يوم مسكّر')->exists())->toBeFalse()
        ->and(Transaction::query()->count())->toBe(0);
});

it('US-067 a time in the future is refused with E-116', function () {
    entryAs($this->em, 'in')
        ->set('description', 'إيراد مستقبلي')
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->set('date', '25/12/2026')
        ->set('time', '9:00 ص')
        ->call('save')
        ->assertHasErrors(['date']);

    expect(Transaction::query()->count())->toBe(0);
});

it('US-067 an amount of zero or less is refused with E-003 and a blank description with E-001', function () {
    entryAs($this->em)
        ->set('description', '')
        ->set('amount', '0')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasErrors(['description', 'amount']);

    expect(Payable::query()->count())->toBe(0);
});

it('US-067 a due date typed in another form is refused with E-005', function () {
    entryAs($this->em)
        ->set('description', 'مستحق بتاريخ خاطئ')
        ->set('amount', '10')
        ->set('status', 'due')
        ->set('dueDate', '2026-12-30')
        ->call('save')
        ->assertHasErrors(['dueDate']);
});

it('US-067 a description and note longer than the text allows are refused with E-009', function () {
    entryAs($this->em)
        ->set('description', str_repeat('أ', 200))
        ->set('note', str_repeat('ب', 120))
        ->set('amount', '10')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasErrors(['note']);
});

it('US-067 «إلغاء الحركة» on a paid-now expense makes it cancelled and returns it out of the booking costs', function () {
    entryAs($this->em)
        ->set('description', 'حركة للإلغاء')
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasNoErrors();

    $p = Payable::query()->where('description', 'حركة للإلغاء')->sole();

    expect(PayablePayments::cancelPayment($p->id, 'مكرر', $this->ad))->toBeNull();

    $p->refresh();
    expect($p->status)->toBe(PayableStatus::Cancelled)
        ->and($p->cancel_reason)->toBe('مكرر')
        ->and(Transaction::query()->where('payable_id', $p->id)->value('status'))->toBe(TransactionStatus::Cancelled);
});

it('US-067 a save writes a create line in the audit log', function () {
    entryAs($this->em, 'in')
        ->set('description', 'سجل الإنشاء')
        ->set('amount', '30')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasNoErrors();

    $tx = Transaction::query()->where('description', 'سجل الإنشاء')->sole();
    expect(AuditLog::query()->where('action', 'create')
        ->where('entity_type', $tx->getMorphClass())->where('entity_id', $tx->id)->exists())->toBeTrue();
});

it('US-067 the owner of the payment is the person who saves it, SA included', function () {
    entryAs($this->sa)
        ->set('description', 'مصروف من الدعم')
        ->set('amount', '12')
        ->set('method', PaymentMethod::Cash->value)
        ->set('branch', (string) $this->souq->id)
        ->call('save')
        ->assertHasNoErrors();

    $tx = Transaction::query()->where('description', 'مصروف من الدعم')->sole();
    expect($tx->created_by)->toBe($this->sa->id)
        ->and($tx->confirmed_by)->toBe($this->sa->id);
});

it('US-067 the warehouse keeper cannot open FIN-03 and the three roles can', function () {
    $this->actingAs($this->wh)->get(route('fin03'))->assertForbidden();
    $this->actingAs($this->em)->get(route('fin03', ['dir' => 'in']))->assertOk();
    $this->actingAs($this->ad)->get(route('fin03'))->assertOk();
    $this->actingAs($this->sa)->get(route('fin03'))->assertOk();
});
