<?php

/*
 * US-068 · FIN-04 «الصندوق اليومي والتسكير»: review the box of a day and close it.
 * AC-1: confirmed receipts of 200 cash and 100 CliQ, and 50 paid in cash → net cash 150, net CliQ 100, total 250 (BR-093).
 * AC-2: two entries still pending → «تسكير اليوم» refuses with E-402 and the number 2 (A-17).
 * AC-3: a closed day, opened by EM → «إعادة فتح اليوم» is not shown (A-10).
 * AC-4: a closed day, reopened by AD with a reason → open again, the reason in the log (A-10).
 * Also the FIN-04 checks left open in US-065 AC-1 and US-066 AC-2.
 * Manual QA: the summary and the day's list on a 360 px phone; the C-401 and C-402 dialogs in the browser.
 */

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Livewire\Finance\CashBoxPage;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\CashBox;
use App\Support\Money;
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
    $this->sa = User::factory()->role(Role::SA)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create();
    $this->today = CarbonImmutable::now(AmmanTime::ZONE);
});

/** A box movement of today at the Souq branch (direct rows: the receipts and payments themselves are tested elsewhere). */
function boxTx(string $direction, string $method, int $amount, string $status, array $over = []): Transaction
{
    static $n = 0;
    $n++;

    return Transaction::create($over + [
        'number' => 'T-'.$n,
        'direction' => $direction === 'in' ? TransactionDirection::In : TransactionDirection::Out,
        'kind' => $direction === 'in' ? 'deposit' : 'payable',
        'method' => PaymentMethod::from($method),
        'amount_fils' => $amount,
        'branch_id' => test()->souq->id,
        'tx_at' => test()->today,
        'box_date' => test()->today->startOfDay(),
        'status' => TransactionStatus::from($status),
        'created_by' => test()->em->id,
    ]);
}

/** FIN-04 as EM opens it: the Souq branch, today. */
function boxAs(User $u)
{
    return Livewire::actingAs($u)->test(CashBoxPage::class);
}

it('US-068 AC-1 the day shows net cash 150, net CliQ 100 and the total 250', function () {
    boxTx('in', 'cash', 200_000, 'confirmed');
    boxTx('in', 'cliq', 100_000, 'confirmed');
    boxTx('out', 'cash', 50_000, 'confirmed');

    $summary = CashBox::summary($this->souq->id, $this->today);
    expect($summary['rows']['cash']['net'])->toBe(150_000)
        ->and($summary['rows']['cliq']['net'])->toBe(100_000)
        ->and($summary['total']['net'])->toBe(250_000);

    boxAs($this->em)
        ->assertSee(Money::format(150_000))
        ->assertSee(Money::format(100_000))
        ->assertSee(Money::format(250_000));
});

it('US-068 AC-2 «تسكير اليوم» with two pending entries refuses with E-402 and the number 2', function () {
    boxTx('in', 'cash', 30_000, 'pending');
    boxTx('in', 'cliq', 20_000, 'pending');

    expect(CashBox::close($this->souq->id, $this->today, $this->em))->toBe(['E-402', ['العدد' => '2']]);
    expect(CashBox::row($this->souq->id, $this->today))->toBeNull();

    boxAs($this->em)->call('closeDay')->assertDispatched('dania-toast');
    expect(CashBox::row($this->souq->id, $this->today))->toBeNull();
});

it('US-068 AC-3 an EM opening a closed day does not see «إعادة فتح اليوم»', function () {
    expect(CashBox::close($this->souq->id, $this->today, $this->ad))->toBeNull();

    boxAs($this->em)->assertDontSee('إعادة فتح اليوم')->assertSee('مسكّر');
    boxAs($this->ad)->assertSee('إعادة فتح اليوم');
});

it('US-068 AC-4 AD reopens a closed day with a reason, and the reason is logged', function () {
    CashBox::close($this->souq->id, $this->today, $this->ad);

    boxAs($this->ad)->call('reopenDay', 'جرد ناقص لنقطة بيع');

    $row = CashBox::row($this->souq->id, $this->today);
    expect($row->isClosedDay())->toBeFalse()
        ->and($row->reopened_by)->toBe($this->ad->id)
        ->and($row->reopen_reason)->toBe('جرد ناقص لنقطة بيع');

    expect(AuditLog::query()->where('action', 'reopen')
        ->where('entity_type', $row->getMorphClass())->where('entity_id', $row->id)->exists())->toBeTrue();
});

it('US-068 an EM cannot reopen a closed day, even by calling the page directly', function () {
    CashBox::close($this->souq->id, $this->today, $this->ad);

    // The page refuses with 403 (abort); the day must stay closed whatever the response.
    boxAs($this->em)->call('reopenDay', 'محاولة');

    expect(CashBox::row($this->souq->id, $this->today)->isClosedDay())->toBeTrue();
});

it('US-068 a day with no entries closes with zero totals', function () {
    expect(CashBox::close($this->souq->id, $this->today, $this->em))->toBeNull();

    $row = CashBox::row($this->souq->id, $this->today);
    expect($row->isClosedDay())->toBeTrue()
        ->and($row->totals['total'])->toEqual(['in' => 0, 'pending' => 0, 'out' => 0, 'net' => 0])
        ->and($row->closed_by)->toBe($this->em->id);
});

it('US-068 a future day cannot be closed (E-405)', function () {
    expect(CashBox::close($this->souq->id, $this->today->addDay(), $this->em))->toBe(['E-405', []]);
    expect(CashBox::row($this->souq->id, $this->today->addDay()))->toBeNull();
});

it('US-068 a re-closing keeps the first closing, the reopening and its reason, and writes the re-closing time', function () {
    CashBox::close($this->souq->id, $this->today, $this->em);
    CashBox::reopen($this->souq->id, $this->today, 'تصحيح', $this->ad);

    $late = boxTx('in', 'cash', 10_000, 'confirmed');
    expect(CashBox::close($this->souq->id, $this->today, $this->sa))->toBeNull();

    $row = CashBox::row($this->souq->id, $this->today)->fresh();
    expect($row->isClosedDay())->toBeTrue()
        ->and($row->closed_by)->toBe($this->em->id)
        ->and($row->reopen_reason)->toBe('تصحيح')
        ->and($row->reopened_by)->toBe($this->ad->id)
        ->and($row->reclosed_by)->toBe($this->sa->id)
        ->and($row->reclosed_at)->not->toBeNull()
        ->and($row->totals['total']['in'])->toBe(10_000)
        ->and($late->fresh()->status)->toBe(TransactionStatus::Confirmed);
});

it('US-068 a closed day blocks confirming a pending entry on it (E-401, US-065 guard)', function () {
    $pending = boxTx('in', 'cash', 40_000, 'pending');
    expect(RevenueEntries::confirm($pending->id, $this->em))->toBeNull();
    expect(CashBox::close($this->souq->id, $this->today, $this->ad))->toBeNull();

    $after = boxTx('in', 'cash', 5_000, 'pending');
    expect(RevenueEntries::confirm($after->id, $this->em))->toBe(['E-401', ['الفرع' => 'فرع السوق']]);
    expect($after->fresh()->status)->toBe(TransactionStatus::Pending);
});

it('US-068 the warehouse keeper cannot open FIN-04', function () {
    $this->actingAs($this->wh)->get(route('fin04'))->assertForbidden();
    $this->actingAs($this->em)->get(route('fin04'))->assertOk();
});

it('US-068 the log period refuses an end before its start (E-016)', function () {
    boxAs($this->em)->set('tab', 'log')
        ->set('logFrom', '24/12/2026')
        ->set('logTo', '20/12/2026')
        ->assertHasErrors(['logTo']);
});

it('US-068 the day field refuses a date that is not a date (E-005)', function () {
    boxAs($this->em)->set('day', '2026-12-24')->call('closeDay')->assertHasErrors(['day']);
    expect(CashBox::row($this->souq->id, $this->today))->toBeNull();
});

it('US-068 «طباعة الملخص» shows the summary sheet', function () {
    boxTx('in', 'cash', 200_000, 'confirmed');

    boxAs($this->em)->set('showPrint', true)->assertSee('ملخص الصندوق');
});

it('US-065 AC-1 FIN-04 counts a confirmed receipt in the cash total', function () {
    $tx = boxTx('in', 'cash', 40_000, 'pending');
    expect(RevenueEntries::confirm($tx->id, $this->em))->toBeNull();

    expect(CashBox::summary($this->souq->id, $this->today)['rows']['cash']['in'])->toBe(40_000);
});

it('US-066 AC-2 FIN-04 counts a payment of 70 cash as paid out of the Souq box today', function () {
    $p = Payable::factory()->create([
        'type' => PayableType::Standalone, 'amount_fils' => 100_000, 'paid_fils' => 0,
        'status' => PayableStatus::Due, 'description' => 'مستحق لفحص الصندوق',
    ]);

    expect(PayablePayments::record([
        'payable' => $p->id, 'amount' => 70_000, 'version' => null, 'method' => 'cash', 'branch' => $this->souq->id,
        'paid_at' => $this->today, 'paid_by' => $this->em->id, 'note' => null,
    ], $this->em))->toBeNull();

    expect(CashBox::summary($this->souq->id, $this->today)['rows']['cash']['out'])->toBe(70_000);
});
