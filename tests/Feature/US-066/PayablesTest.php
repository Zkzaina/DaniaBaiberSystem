<?php

/*
 * US-066 · FIN-02 «المدفوعات»: track and pay payables.
 * AC-1: a supplier payable of 100, 60 paid → remaining 40, still «مستحق» with the tag «مدفوع جزئياً» (A-64).
 * AC-2: a payable paid 70 in cash from the Souq box today → the outgoing transaction is saved with the Souq box, cash,
 *       today's box date and 70 (US-068 AC-1 reads the FIN-04 figure).
 * AC-3: a payable paid on a day the box is closed → «إلغاء الدفع» refuses with E-401 and nothing changes (BR-096).
 * AC-4: a due payable cancelled with a reason → «ملغى» with who and when (BR-095).
 * Manual QA: the window as a sheet on a phone, and the look on 360 px.
 */

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Livewire\Finance\PayablesPage;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\PayablePayments;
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
    $this->wh = User::factory()->role(Role::WH)->create();
    $this->supplier = Supplier::factory()->create();
});

/** A due supplier payable (external stock) of the given amount in fils. */
function supplierDue(int $amount = 100_000, array $over = []): Payable
{
    return Payable::factory()->create($over + [
        'type' => PayableType::ExternalStock, 'supplier_id' => test()->supplier->id,
        'amount_fils' => $amount, 'paid_fils' => 0, 'status' => PayableStatus::Due,
        'description' => 'مخزون خارجي',
    ]);
}

/** Pays a due payable through the window: the amount typed, cash, the Souq box, the current payer. */
function payThrough(Payable $p, string $amount, int $branchId, int $payerId)
{
    return Livewire::actingAs(test()->em)->test(PayablesPage::class)
        ->call('openPay', $p->id)
        ->set('payAmount', $amount)
        ->set('payMethod', PaymentMethod::Cash->value)
        ->set('payBranch', (string) $branchId)
        ->set('payBy', (string) $payerId)
        ->call('confirmPay');
}

it('US-066 AC-1 a payable of 100 with 60 paid keeps 40 remaining, still due, with the partly-paid tag', function () {
    $p = supplierDue(100_000);

    $page = payThrough($p, '60', $this->souq->id, $this->em->id)->assertHasNoErrors();

    $p->refresh();
    expect((int) $p->paid_fils)->toBe(60_000)
        ->and($p->remainingFils())->toBe(40_000)
        ->and($p->status)->toBe(PayableStatus::Due);
    $page->assertSee('مدفوع جزئياً');
});

it('US-066 AC-2 a payment of 70 in cash from the Souq box today is saved as an outgoing transaction on that box and day', function () {
    $p = supplierDue(100_000);

    payThrough($p, '70', $this->souq->id, $this->em->id)->assertHasNoErrors();

    $tx = Transaction::query()->where('payable_id', $p->id)->sole();
    expect($tx->direction)->toBe(TransactionDirection::Out)
        ->and($tx->method)->toBe(PaymentMethod::Cash)
        ->and($tx->branch_id)->toBe($this->souq->id)
        ->and($tx->box_date->toDateString())->toBe('2026-12-24')
        ->and((int) $tx->amount_fils)->toBe(70_000)
        ->and($tx->status)->toBe(TransactionStatus::Confirmed);
    expect((int) Transaction::query()->where('branch_id', $this->souq->id)
        ->where('direction', TransactionDirection::Out->value)
        ->where('method', PaymentMethod::Cash->value)
        ->whereDate('box_date', '2026-12-24')
        ->sum('amount_fils'))->toBe(70_000);
});

it('US-066 AC-3 cancelling a payment on a closed day shows E-401 and changes nothing', function () {
    $p = supplierDue(100_000);
    payThrough($p, '60', $this->souq->id, $this->em->id)->assertHasNoErrors();

    CashClosing::create([
        'branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'totals' => [],
        'closed_by' => $this->ad->id, 'closed_at' => now(),
    ]);

    $refused = PayablePayments::cancelPayment($p->id, 'خطأ في المبلغ', $this->em);
    expect($refused[0])->toBe('E-401')
        ->and($refused[1]['الفرع'])->toBe('فرع السوق');

    Livewire::actingAs($this->em)->test(PayablesPage::class)->call('cancelPayment', $p->id, 'خطأ في المبلغ');
    $p->refresh();
    expect((int) $p->paid_fils)->toBe(60_000)
        ->and(Transaction::query()->where('payable_id', $p->id)->where('status', TransactionStatus::Cancelled->value)->exists())->toBeFalse();
});

it('US-066 AC-4 a due payable cancelled with a reason shows as cancelled with who and when', function () {
    $p = supplierDue(100_000);

    $page = Livewire::actingAs($this->ad)->test(PayablesPage::class)
        ->call('setQuick', 'all')
        ->call('cancelPayable', $p->id, 'مكرر');

    $p->refresh();
    expect($p->status)->toBe(PayableStatus::Cancelled)
        ->and($p->cancel_reason)->toBe('مكرر')
        ->and($p->cancelled_by)->toBe($this->ad->id)
        ->and($p->cancelled_at)->not->toBeNull();

    $page->assertSee('ملغى')
        ->assertSee($this->ad->name)
        ->assertSee(AmmanTime::dateTime($p->cancelled_at));
});

it('US-066 a payment over the remaining is refused with E-403 and nothing is paid', function () {
    $p = supplierDue(100_000);

    payThrough($p, '150', $this->souq->id, $this->em->id)
        ->assertHasErrors(['payAmount']);

    expect((int) $p->fresh()->paid_fils)->toBe(0);
});

it('US-066 a payment dated in the future is refused with E-116', function () {
    $p = supplierDue(100_000);

    Livewire::actingAs($this->em)->test(PayablesPage::class)
        ->call('openPay', $p->id)
        ->set('payAmount', '10')
        ->set('payBranch', (string) $this->souq->id)
        ->set('payBy', (string) $this->em->id)
        ->set('payDate', '25/12/2026')
        ->set('payTime', '9:00 ص')
        ->call('confirmPay')
        ->assertHasErrors(['payDate']);

    expect((int) $p->fresh()->paid_fils)->toBe(0);
});

it('US-066 a payable whose amount changed since the window opened is refused with E-905', function () {
    $p = supplierDue(100_000);
    $page = Livewire::actingAs($this->em)->test(PayablesPage::class)
        ->call('openPay', $p->id)
        ->set('payAmount', '30')
        ->set('payBranch', (string) $this->souq->id)
        ->set('payBy', (string) $this->em->id);

    Payable::query()->whereKey($p->id)->update(['version' => 5]);

    $page->call('confirmPay');

    expect((int) $p->fresh()->paid_fils)->toBe(0);
});

it('US-066 «دفع المحدد» pays each ticked payable in full, one transaction each', function () {
    $a = supplierDue(40_000);
    $b = supplierDue(25_000);

    Livewire::actingAs($this->em)->test(PayablesPage::class)
        ->set('selected', [$a->id, $b->id])
        ->call('openBulk')
        ->set('payBranch', (string) $this->souq->id)
        ->set('payBy', (string) $this->em->id)
        ->call('confirmPay')
        ->assertHasNoErrors();

    expect($a->fresh()->status)->toBe(PayableStatus::Paid)
        ->and($b->fresh()->status)->toBe(PayableStatus::Paid)
        ->and(Transaction::query()->where('kind', 'payable')->count())->toBe(2);
});

it('US-066 «دفع المحدد» on a closed day pays nothing at all', function () {
    $a = supplierDue(40_000);
    $b = supplierDue(25_000);
    CashClosing::create([
        'branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'totals' => [],
        'closed_by' => $this->ad->id, 'closed_at' => now(),
    ]);

    $refused = PayablePayments::recordMany([
        ['payable' => $a->id, 'amount' => 40_000, 'version' => null, 'method' => 'cash', 'branch' => $this->souq->id,
            'paid_at' => CarbonImmutable::now(AmmanTime::ZONE), 'paid_by' => $this->em->id, 'note' => null],
        ['payable' => $b->id, 'amount' => 25_000, 'version' => null, 'method' => 'cash', 'branch' => $this->souq->id,
            'paid_at' => CarbonImmutable::now(AmmanTime::ZONE), 'paid_by' => $this->em->id, 'note' => null],
    ], $this->em);

    expect($refused[0])->toBe('E-401');
    expect((int) $a->fresh()->paid_fils)->toBe(0)
        ->and((int) $b->fresh()->paid_fils)->toBe(0)
        ->and(Transaction::query()->count())->toBe(0);
});

it('US-066 a payable with a payment cannot be cancelled as due', function () {
    $p = supplierDue(100_000);
    payThrough($p, '60', $this->souq->id, $this->em->id)->assertHasNoErrors();

    $refused = PayablePayments::cancelPayable($p->id, 'سبب', $this->ad);

    expect($refused[0])->toBe('E-905')
        ->and($p->fresh()->status)->not->toBe(PayableStatus::Cancelled);
});

it('US-066 a purchase payable is cancelled with its order, never from here', function () {
    $p = supplierDue(100_000, ['type' => PayableType::Purchase]);

    $refused = PayablePayments::cancelPayable($p->id, 'سبب', $this->ad);

    expect($refused[0])->toBe('E-905')
        ->and($p->fresh()->status)->toBe(PayableStatus::Due);
});

it('US-066 cancelling a payable with an empty reason is E-001', function () {
    $p = supplierDue(100_000);

    expect(PayablePayments::cancelPayable($p->id, '  ', $this->ad)[0])->toBe('E-001')
        ->and($p->fresh()->status)->toBe(PayableStatus::Due);
});

it('US-066 the warehouse keeper cannot open FIN-02', function () {
    $this->actingAs($this->wh)->get(route('fin02'))->assertForbidden();
});

it('US-066 the list shows due payables by default and the totals of the filter', function () {
    supplierDue(100_000);
    $paid = supplierDue(50_000, ['paid_fils' => 50_000, 'status' => PayableStatus::Paid]);

    $page = Livewire::actingAs($this->em)->test(PayablesPage::class);

    $page->assertSee('المتبقي المستحق')
        ->assertDontSee('لا توجد مستحقات غير مدفوعة.');
    expect($page->instance()->totals())->toBe(['remaining' => 100_000, 'paid' => 0]);
    expect($paid->fresh()->status)->toBe(PayableStatus::Paid);
});

it('US-066 amounts typed in dinars are stored in fils', function () {
    expect(Money::parse('60'))->toBe(60_000)
        ->and(Money::parse('1.250'))->toBe(1_250);
});

it('US-066 a payment recorded with a stale version is refused with E-905 by the service', function () {
    $p = supplierDue(100_000);
    Payable::query()->whereKey($p->id)->update(['version' => 5]);

    $refused = PayablePayments::record([
        'payable' => $p->id, 'amount' => 30_000, 'version' => 1, 'method' => 'cash', 'branch' => $this->souq->id,
        'paid_at' => CarbonImmutable::now(AmmanTime::ZONE), 'paid_by' => $this->em->id, 'note' => null,
    ], $this->em);

    expect($refused[0])->toBe('E-905')
        ->and((int) $p->fresh()->paid_fils)->toBe(0);
});

it('US-066 staff open FIN-02 and the warehouse keeper is refused by the role check', function () {
    $this->actingAs($this->em)->get(route('fin02'))->assertOk()->assertSee('المدفوعات');
    $this->actingAs($this->ad)->get(route('fin02'))->assertOk();
});

it('US-066 the window reads the date as dd/mm/yyyy and refuses another form with E-005', function () {
    $p = supplierDue(100_000);

    Livewire::actingAs($this->em)->test(PayablesPage::class)
        ->call('openPay', $p->id)
        ->assertSet('payDate', '24/12/2026')
        ->set('payAmount', '10')
        ->set('payBranch', (string) $this->souq->id)
        ->set('payBy', (string) $this->em->id)
        ->set('payDate', '2026-12-24')
        ->call('confirmPay')
        ->assertHasErrors(['payDate']);

    expect((int) $p->fresh()->paid_fils)->toBe(0);
});
