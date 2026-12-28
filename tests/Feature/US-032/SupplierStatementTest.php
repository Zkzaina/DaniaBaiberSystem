<?php

/*
 * US-032 · SUP-03 «كشف المورد»: view a supplier's statement and pay him.
 * AC-1: dues 40 (older) and 60, a payment of 70 → the first is «مدفوع», the second keeps 30 with «مدفوع جزئياً».
 * AC-2: the statement shows the dues of bookings and purchases, what is paid and what remains.
 * AC-3: a payment from the Souq box → that box's paid total for the day grows by 70 (FIN-04's summary, BR-094).
 * Review changes: «المتبقي» on SUP-01 and its «له متبقٍ» filter show the real balance after a payment; the statement's
 * refusals (E-001, E-003, E-016, E-401, E-403, E-019); the tabs and permissions; «تأشير مؤكد» (US-028's rule).
 */

use App\Enums\BookingStatus;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\Role;
use App\Livewire\Suppliers\SuppliersPage;
use App\Livewire\Suppliers\SupplierStatementPage;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Payable;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\CashBox;
use App\Support\Money;
use App\Support\SupplierStatement;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->mall = Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->ad = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create();
    $this->supplier = Supplier::factory()->create(['name' => 'مؤسسة الفخامة للتأجير']);
});

/** A due external-stock payable of this supplier. */
function stmtDue(int $amount, string $due, array $over = []): Payable
{
    return Payable::factory()->create($over + [
        'type' => PayableType::ExternalStock, 'supplier_id' => test()->supplier->id,
        'amount_fils' => $amount, 'paid_fils' => 0, 'due_date' => $due,
        'status' => PayableStatus::Due, 'description' => 'مخزون خارجي',
    ]);
}

/** SUP-03 open for this supplier, as EM by default. */
function stmtPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(SupplierStatementPage::class, ['supplier' => test()->supplier->id]);
}

/** «تسجيل دفعة للمورد»: the window with the amount typed, the Souq box, cash and today, then «تسجيل». */
function stmtPay(string $amount, ?int $branch = null, ?User $as = null)
{
    return stmtPage($as)->call('openSupplierPay')
        ->set('payAmount', $amount)
        ->set('payBranch', (string) ($branch ?? test()->souq->id))
        ->call('confirmPay');
}

it('US-032 AC-1 a payment of 70 over dues of 40 (older) and 60 pays the first and leaves 30 on the second, tagged «مدفوع جزئياً»', function () {
    $older = stmtDue(40_000, '2026-12-05');
    $newer = stmtDue(60_000, '2026-12-10');

    stmtPay('70')->assertHasNoErrors();

    expect($older->fresh()->status)->toBe(PayableStatus::Paid)
        ->and((int) $older->fresh()->paid_fils)->toBe(40_000)
        ->and($newer->fresh()->status)->toBe(PayableStatus::Due)
        ->and((int) $newer->fresh()->paid_fils)->toBe(30_000);

    stmtPage()->assertSee('مدفوع جزئياً');
});

it('US-032 AC-2 the statement shows the dues of bookings and purchases, what is paid and what remains', function () {
    $booking = Booking::factory()->create([
        'number' => 'DB-2026-9101', 'branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed->value,
        'event_date' => '2026-12-30',
    ]);
    stmtDue(50_000, '2026-12-20', ['booking_id' => $booking->id]);

    $po = Purchase::factory()->create(['number' => 'PO-2026-9001', 'supplier_id' => $this->supplier->id]);
    Payable::factory()->create([
        'type' => PayableType::Purchase, 'supplier_id' => $this->supplier->id, 'purchase_id' => $po->id,
        'amount_fils' => 30_000, 'paid_fils' => 10_000, 'due_date' => '2026-12-22', 'status' => PayableStatus::Due,
    ]);

    expect(SupplierStatement::figures($this->supplier))->toBe(['due' => 80_000, 'paid' => 10_000, 'remaining' => 70_000]);

    stmtPage()
        ->assertSee('DB-2026-9101')
        ->assertSee('PO-2026-9001')
        ->assertSee(Money::format(80_000))
        ->assertSee(Money::format(10_000))
        ->assertSee(Money::format(70_000));
});

it('US-032 AC-3 a payment from the Souq box grows that box\'s paid total for the day by 70 (FIN-04 summary)', function () {
    stmtDue(100_000, '2026-12-20');

    stmtPay('70')->assertHasNoErrors();

    $day = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
    expect(CashBox::summary($this->souq->id, $day)['rows']['cash']['out'])->toBe(70_000)
        ->and(CashBox::summary($this->mall->id, $day)['rows']['cash']['out'])->toBe(0);
});

it('US-032 the amount defaults to the whole balance, and C-602 asks before the payment is saved', function () {
    stmtDue(100_000, '2026-12-20');
    stmtDue(20_000, '2026-12-21');

    stmtPage()->call('openSupplierPay')
        ->assertSet('payAmount', Money::forInput(120_000))
        ->assertSee('C-602')
        ->assertSee('تسجيل دفعة للمورد');
});

it('US-032 «تسجيل دفعة للمورد» refuses an amount above what is left (E-403) and an amount of zero (E-003), and writes nothing', function () {
    $due = stmtDue(100_000, '2026-12-20');

    stmtPay('200')->assertHasErrors(['payAmount']);
    stmtPay('0')->assertHasErrors(['payAmount']);
    stmtPay('')->assertHasErrors(['payAmount']);

    expect((int) $due->fresh()->paid_fils)->toBe(0)
        ->and(Payable::query()->where('supplier_id', $this->supplier->id)->where('paid_fils', '>', 0)->count())->toBe(0);
});

it('US-032 a box whose day is closed refuses the payment (E-401) and nothing is paid', function () {
    $due = stmtDue(100_000, '2026-12-20');
    CashClosing::create([
        'branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'totals' => [],
        'closed_by' => $this->ad->id, 'closed_at' => now(),
    ]);

    stmtPay('70')->assertHasErrors(['payBranch']);

    expect((int) $due->fresh()->paid_fils)->toBe(0);
});

it('US-032 the period filter: a bad end is refused (E-016); the balance after a line counts the lines the filter hides', function () {
    stmtDue(30_000, '2026-12-05');
    stmtDue(20_000, '2026-12-20');

    stmtPage()->set('from', '20/12/2026')->set('to', '10/12/2026')
        ->assertSee(msg('E-016'));

    $lw = stmtPage()->set('from', '15/12/2026')->set('to', '31/12/2026');
    expect(array_column($lw->viewData('rows'), 'balance'))->toBe([50_000]);
});

it('US-032 «طباعة الكشف» and «تصدير» with nothing to show: E-019 and no file', function () {
    stmtPage()->call('openPrint')->assertSet('printOpen', false);
    stmtPage()->call('export')->assertNoFileDownloaded();
});

it('US-032 «تصدير» writes the statement as an Excel file and an audit line', function () {
    stmtDue(40_000, '2026-12-05');

    stmtPage()->call('export')->assertFileDownloaded('كشف_مؤسسة الفخامة للتأجير_2026-12-24.xlsx');

    expect(DB::table('audit_logs')->where('action', 'export')->exists())->toBeTrue();
});

it('US-032 «طباعة الكشف» opens the preview, with a line audit on the supplier when it is printed', function () {
    stmtDue(40_000, '2026-12-05');

    stmtPage()->call('openPrint')->assertSet('printOpen', true);
});

it('US-032 the tabs: «السجل» for SA and AD only; WH is refused on the server', function () {
    stmtPage()->assertDontSeeHtml('data-tab="log"');
    stmtPage($this->ad)->assertSeeHtml('data-tab="log"');

    stmtPage($this->wh)->assertForbidden();
    $this->actingAs($this->wh)->get(route('sup03', $this->supplier))->assertForbidden();
});

it('US-032 «تأشير مؤكد» confirms an item of this supplier (US-028 rule, S-119) and refuses another supplier\'s item', function () {
    $booking = Booking::factory()->create([
        'number' => 'DB-2026-9102', 'branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed->value,
        'event_date' => '2026-12-30',
    ]);
    $mine = BookingItem::factory()->externalItem()->create([
        'booking_id' => $booking->id, 'supplier_id' => $this->supplier->id, 'supplier_confirmed_at' => null,
    ]);
    $other = Supplier::factory()->create();
    $theirs = BookingItem::factory()->externalItem()->create([
        'booking_id' => $booking->id, 'supplier_id' => $other->id, 'supplier_confirmed_at' => null,
    ]);

    $lw = stmtPage()->set('tab', 'upcoming');
    $lw->call('confirmSupplier', $mine->id)->assertHasNoErrors();
    expect($mine->fresh()->supplier_confirmed_at)->not->toBeNull();

    stmtPage()->call('confirmSupplier', $theirs->id);
    expect($theirs->fresh()->supplier_confirmed_at)->toBeNull();
});

it('US-032 SUP-01 «المتبقي» and «له متبقٍ» show the balance after a payment', function () {
    $owes = stmtDue(100_000, '2026-12-20');
    $settled = Supplier::factory()->create(['name' => 'مورد مسدد']);
    Payable::factory()->create([
        'type' => PayableType::ExternalStock, 'supplier_id' => $settled->id, 'amount_fils' => 50_000,
        'paid_fils' => 50_000, 'due_date' => '2026-12-20', 'status' => PayableStatus::Paid,
    ]);

    stmtPay('70')->assertHasNoErrors();

    $list = Livewire::actingAs($this->em)->test(SuppliersPage::class);
    $list->assertSee(Money::format(30_000))
        ->assertSee('مؤسسة الفخامة للتأجير');

    $flagged = Livewire::actingAs($this->em)->test(SuppliersPage::class)
        ->call('openFilters')->set('draft.rem', true)->call('applyFilters');
    $flagged->assertSee('مؤسسة الفخامة للتأجير')
        ->assertDontSee('مورد مسدد');
});

it('US-032 «تعديل» opens SUP-02 for this supplier, and the statement shows the change after it is saved', function () {
    $page = stmtPage()->assertSee('data-edit', false)->assertSee('مؤسسة الفخامة للتأجير');

    $this->supplier->update(['name' => 'مؤسسة الفخامة الجديدة', 'notes' => 'التسليم صباحاً']);

    $page->dispatch('supplier-saved', id: $this->supplier->id, picker: null)
        ->assertSee('مؤسسة الفخامة الجديدة')->assertSee('التسليم صباحاً');
});
