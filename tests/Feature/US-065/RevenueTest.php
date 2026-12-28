<?php

/*
 * US-065 · FIN-01 الإيرادات.
 * AC-1 per the review: the entry becomes confirmed with confirmer, time, branch box and box date; the FIN-04
 * total is US-068 AC-1. Points (FSD AC-4 to AC-6, W-127) belong to US-083 and US-086-a.
 */

use App\Enums\CreditDirection;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Finance\RevenuePage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Navigation;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', 'Asia/Amman'));
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'دانيا']);
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
});

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/** A booking of 650 with a payment recorded through BKG-10 (US-035): the pending entry. */
function revPayment(int $amount = 100_000, PaymentMethod $method = PaymentMethod::Cash, array $bookingAttrs = [], ?CarbonImmutable $at = null): Transaction
{
    $b = Booking::factory()->create(array_merge(['final_price_fils' => 650_000, 'branch_id' => test()->souq->id, 'event_type_id' => EventType::factory()->create()->id], $bookingAttrs));
    PaymentRecorder::record($b->id, [
        'amount' => $amount, 'method' => $method, 'branch_id' => test()->souq->id,
        'paid_at' => $at ?? CarbonImmutable::now('Asia/Amman'), 'received_by' => test()->em->id, 'reference_no' => null, 'note' => null,
    ], test()->em);

    return Transaction::where('booking_id', $b->id)->latest('id')->first();
}

function revList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(RevenuePage::class);
}

function revIds($lw): array
{
    return $lw->instance()->listRows->pluck('id')->all();
}

function revClose(string $day): void
{
    CashClosing::create(['branch_id' => test()->souq->id, 'closing_date' => $day, 'closed_by' => test()->ad->id, 'closed_at' => now()]);
}

/* ---------- acceptance criteria ---------- */

it('US-065 AC-1 a deposit recorded today is under «بانتظار التأكيد»; «تأكيد» makes it «مؤكد» with confirmer, time, box and day', function () use ($toast) {
    $tx = revPayment();

    expect(revIds(revList()))->toBe([$tx->id]);
    revList()->assertSee('بانتظار التأكيد')->call('confirm', $tx->id)->assertDispatched('dania-toast', $toast('S-401'));

    $tx->refresh();
    expect($tx->status)->toBe(TransactionStatus::Confirmed)
        ->and($tx->confirmed_by)->toBe($this->em->id)
        ->and($tx->confirmed_at->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($tx->branch_id)->toBe($this->souq->id)
        ->and($tx->box_date->toDateString())->toBe('2026-12-24')
        ->and(revIds(revList()))->toBe([])
        ->and(AuditLog::where('action', 'confirm')->where('entity_id', $tx->id)->exists())->toBeTrue();
});

it('US-065 AC-2 a confirmed entry cancelled with a reason stays listed as «ملغى» with who and when; the remaining grows', function () use ($toast) {
    $tx = revPayment(100_000);
    RevenueEntries::confirm($tx->id, $this->em);
    $b = $tx->booking;
    expect((int) $b->fresh()->remaining_fils)->toBe(550_000);

    revList($this->ad)->call('cancel', $tx->id, 'دفعة مكررة')->assertDispatched('dania-toast', $toast('S-403'));

    $tx->refresh();
    expect($tx->status)->toBe(TransactionStatus::Cancelled)
        ->and($tx->cancelled_by)->toBe($this->ad->id)
        ->and($tx->cancel_reason)->toBe('دفعة مكررة')
        ->and((int) $b->fresh()->remaining_fils)->toBe(650_000);
    revList()->call('setQuick', 'all')->assertSee('ملغى')->assertSee('دانيا')->assertSee('دفعة مكررة')->assertSeeHtml('strike');
});

it('US-065 AC-3 on a closed day, cancelling an entry of that day shows E-401', function () use ($toast) {
    $tx = revPayment(at: CarbonImmutable::parse('2026-12-22 11:00', 'Asia/Amman'));
    revClose('2026-12-22');

    revList()->call('cancel', $tx->id, 'خطأ')->assertDispatched('dania-toast', $toast('E-401', ['الفرع' => 'فرع السوق']));
    revList()->call('confirm', $tx->id)->assertDispatched('dania-toast', $toast('E-401', ['الفرع' => 'فرع السوق']));
    expect($tx->fresh()->status)->toBe(TransactionStatus::Pending);

    // the entry's own day counts, not today: another day of the same box stays open
    $today = revPayment();
    revList()->call('cancel', $today->id, 'خطأ')->assertDispatched('dania-toast', $toast('S-403'));
});

it('US-065 AC-4 several pending entries selected: «تأكيد المحدد» confirms all of them', function () use ($toast) {
    $a = revPayment(100_000);
    $b = revPayment(50_000);
    $c = revPayment(25_000);

    $lw = revList()->set('selected', [$a->id, $b->id, $c->id]);
    expect($lw->instance()->selectionSummary())->toBe([3, '175']);
    $lw->call('confirmSelected')->assertDispatched('dania-toast', $toast('S-407', ['العدد' => 3]));
    expect(Transaction::where('status', 'confirmed')->count())->toBe(3);
});

/* ---------- the rest of the story ---------- */

it('US-065 «تأكيد المحدد» skips entries of a closed day: S-407 then E-401 «(n متجاوزة)»', function () {
    $old = revPayment(at: CarbonImmutable::parse('2026-12-22 11:00', 'Asia/Amman'));
    $new = revPayment();
    revClose('2026-12-22');

    $lw = revList()->set('selected', [$old->id, $new->id])->call('confirmSelected');
    expect(array_column(array_column($lw->effects['dispatches'], 'params'), 'text'))
        ->toBe([msg('S-407', ['العدد' => 1]), msg('E-401', ['الفرع' => 'فرع السوق']).' (1 متجاوزة)']);
    expect($old->fresh()->status)->toBe(TransactionStatus::Pending)->and($new->fresh()->status)->toBe(TransactionStatus::Confirmed);
});

it('US-065 cancelling needs a reason (E-001) and a cancelled entry cannot be cancelled or confirmed again (E-905)', function () use ($toast) {
    $tx = revPayment();
    revList()->call('cancel', $tx->id, '  ')->assertDispatched('dania-toast', $toast('E-001'));
    expect($tx->fresh()->status)->toBe(TransactionStatus::Pending);

    RevenueEntries::cancel($tx->id, 'خطأ', $this->em);
    revList()->call('cancel', $tx->id, 'مرة أخرى')->assertDispatched('dania-toast', $toast('E-905'));
    revList()->call('confirm', $tx->id)->assertDispatched('dania-toast', $toast('E-905'));
});

it('US-065 cancelling a «رصيد العميل» payment gives the amount back to the customer credit', function () {
    $customer = Customer::factory()->create();
    CreditEntry::create(['customer_id' => $customer->id, 'direction' => CreditDirection::In, 'amount_fils' => 80_000, 'note' => 'رصيد']);
    $tx = revPayment(50_000, PaymentMethod::CustomerCredit, ['customer_id' => $customer->id]);
    expect(PaymentRecorder::creditOf($customer->id))->toBe(30_000);

    RevenueEntries::cancel($tx->id, 'خطأ', $this->em);
    expect(PaymentRecorder::creditOf($customer->id))->toBe(80_000)
        ->and(CreditEntry::latest('id')->first()->note)->toBe('إعادة بعد إلغاء دفعة');
});

it('US-065 cancellation writes an audit line with the reason', function () {
    $tx = revPayment();
    RevenueEntries::cancel($tx->id, 'دفعة مكررة', $this->em);
    $line = AuditLog::where('action', 'cancel')->where('entity_id', $tx->id)->sole();
    expect(collect($line->changes)->pluck('to')->all())->toContain('ملغى', 'دفعة مكررة');
});

it('US-065 the quick chips, the totals of the current filter and the empty texts', function () {
    revList()->assertSee('لا توجد حركات بانتظار التأكيد.');
    $old = revPayment(100_000, at: CarbonImmutable::parse('2026-11-10 10:00', 'Asia/Amman'));
    $today = revPayment(40_000);
    RevenueEntries::confirm($old->id, $this->em);

    expect(revIds(revList()))->toBe([$today->id])
        ->and(revIds(revList()->call('setQuick', 'today')))->toBe([$today->id])
        ->and(revIds(revList()->call('setQuick', 'month')))->toBe([$today->id])
        ->and(revIds(revList()->call('setQuick', 'all')))->toBe([$today->id, $old->id]);
    expect(revList()->call('setQuick', 'all')->instance()->totals())->toBe(['confirmed' => 100_000, 'pending' => 40_000]);
});

it('US-065 search by booking number and filters (method, status), with E-016 for a wrong period', function () {
    $a = revPayment(100_000, PaymentMethod::Cash);
    $b = revPayment(50_000, PaymentMethod::Bank);
    $f = fn (string $key, $v) => revIds(revList()->call('setQuick', 'all')->call('clearSearchAndFilters')->call('openFilters')->set("draft.$key", $v)->call('applyFilters'));

    expect(revIds(revList()->call('setQuick', 'all')->set('search', $a->booking->number)))->toBe([$a->id])
        ->and($f('m', ['bank']))->toBe([$b->id])
        ->and($f('st', ['pending']))->toEqualCanonicalizing([$a->id, $b->id]);
    revList()->call('openFilters')->set('draft.per', ['from' => '24/12/2026', 'to' => '20/12/2026'])->call('applyFilters')->assertSee(msg('E-016'));
});

it('US-065 FIN-04 opens FIN-01 with the filters in the address', function () {
    $a = revPayment(at: CarbonImmutable::parse('2026-12-22 11:00', 'Asia/Amman'));
    revPayment();

    $lw = Livewire::actingAs($this->em)->withQueryParams(['from' => '2026-12-22', 'to' => '2026-12-22', 'branch' => $this->souq->id, 'status' => 'pending'])
        ->test(RevenuePage::class);
    expect(revIds($lw))->toBe([$a->id]);
});

it('US-065 export «الإيرادات» with the reference number and the cancel reason', function () use ($toast) {
    revPayment();
    revList()->call('export')->assertDispatched('dania-toast', $toast('S-003'));
    $names = array_map(fn ($c) => $c->label, (fn () => $this->listExportColumns())->call(revList()->instance()));
    expect($names)->toContain('رقم المرجع', 'سبب الإلغاء');
});

it('US-065 the row menu: «فتح الحجز» and «إيصال» for a booking entry; no «إلغاء» once cancelled', function () {
    $tx = revPayment();
    revList()->assertSeeHtml(e(route('bkg07', $tx->booking_id)))->assertSeeHtml(e(route('doc02', $tx->payment->id)))->assertSeeHtml('data-cancel-tx');
    RevenueEntries::cancel($tx->id, 'خطأ', $this->em);
    revList()->call('setQuick', 'all')->assertDontSeeHtml('data-cancel-tx')->assertDontSeeHtml('data-receipt');
});

it('US-065 WH is refused FIN-01 on the server', function () {
    $this->actingAs(User::factory()->role(Role::WH)->create())->get(route(Navigation::routeName('FIN-01')))->assertForbidden();
    $this->actingAs($this->em)->get(route(Navigation::routeName('FIN-01')))->assertOk()->assertSee('الإيرادات');
});

it('US-065 «تحديد الكل» ticks the pending entries of the page, and one the search hides is not ticked any more', function () {
    $done = revPayment(10_000);
    RevenueEntries::confirm($done->id, $this->em);
    $a = revPayment(20_000);
    $b = revPayment(30_000);

    $lw = revList()->call('setQuick', 'all')->assertSeeHtml('data-pick-all')->call('togglePage');
    expect(collect($lw->get('selected'))->map(fn ($id) => (int) $id)->sort()->values()->all())->toBe([$a->id, $b->id]);

    $lw->call('togglePage')->assertSet('selected', [])
        ->call('togglePage')->set('search', $a->booking->number)->assertSet('selected', [(string) $a->id])
        ->call('confirmSelected');
    expect($a->fresh()->status)->toBe(TransactionStatus::Confirmed)
        ->and($b->fresh()->status)->toBe(TransactionStatus::Pending);

    RevenueEntries::confirm($b->id, $this->em);   // nothing left to tick: no box in the title
    revList()->set('search', '')->call('setQuick', 'all')->assertSee($b->booking->number)->assertDontSeeHtml('data-pick-all');
});
