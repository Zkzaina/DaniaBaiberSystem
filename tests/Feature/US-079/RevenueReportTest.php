<?php

/*
 * US-079 · RPT-04 «تقرير الإيرادات والمدفوعات» (from FIN-01 «تقرير الفترة»).
 * AC-1: confirmed receipts 900, payments 400 and a pending 100 → the default report nets 500 and shows W-760.
 * AC-2: a cancelled payment of 50 → it shows in section 5 only, not in the numbers.
 * AC-3: the branch filter «فرع السوق» → every section counts the Souq's movements and bookings only.
 * Also: the period messages E-001, E-005, E-016 and E-760; WH is refused; «يشمل بانتظار التأكيد» adds pending entries to
 * section 2 only; the Excel file has one sheet per section.
 * Points (section 4 and the points column) are shown here from the data BookingProfit already has (US-084, BR-198).
 */

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Livewire\Reports\RevenueReportPage;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\Reports\RevenueReport;
use App\Support\Xlsx;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->mall = Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);
    $this->ad = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create();
    $this->from = CarbonImmutable::parse('2026-12-01', 'Asia/Amman');
    $this->to = CarbonImmutable::parse('2026-12-24', 'Asia/Amman');
});

/** A movement inside the period (direct rows: how the money gets here is tested in the other stories). */
function rptTx(string $direction, string $method, int $amount, string $status, array $over = []): Transaction
{
    static $n = 0;
    $n++;

    return Transaction::create($over + [
        'number' => 'RPT-'.$n,
        'direction' => $direction === 'in' ? TransactionDirection::In : TransactionDirection::Out,
        'kind' => $direction === 'in' ? 'deposit' : 'payable',
        'method' => PaymentMethod::from($method),
        'amount_fils' => $amount,
        'branch_id' => test()->souq->id,
        'tx_at' => test()->to,
        'box_date' => test()->to->startOfDay(),
        'status' => TransactionStatus::from($status),
        'created_by' => test()->ad->id,
    ]);
}

/** A confirmed event of the period at the given branch, with its final price. */
function rptBooking(Branch $branch, int $price): Booking
{
    $start = CarbonImmutable::parse('2026-12-20 19:00', 'Asia/Amman');

    return Booking::factory()->create([
        'branch_id' => $branch->id, 'status' => BookingStatus::Confirmed,
        'starts_at' => $start, 'ends_at' => $start->addHours(3), 'event_date' => $start->toDateString(),
        'final_price_fils' => $price, 'paid_fils' => 0,
    ]);
}

/** The report for the period, with the filters given. */
function rptBuild(?int $branch = null, bool $withPending = false, array $methods = []): array
{
    return RevenueReport::build(test()->from, test()->to, $branch, $withPending, $methods);
}

it('US-079 AC-1 the default report nets 500 from 900 received and 400 paid, and shows W-760 for the pending 100', function () {
    rptTx('in', 'cash', 900_000, 'confirmed', ['kind' => 'deposit']);
    rptTx('out', 'cash', 400_000, 'confirmed');
    rptTx('in', 'cash', 100_000, 'pending', ['kind' => 'payment']);

    $r = rptBuild();

    expect($r['cards']['received'])->toBe(900_000)
        ->and($r['cards']['paid'])->toBe(400_000)
        ->and($r['cards']['net'])->toBe(500_000)
        ->and($r['cards']['pending'])->toBe(100_000)
        ->and($r['pendingCount'])->toBe(1);

    Livewire::actingAs(test()->ad)->test(RevenueReportPage::class)
        ->assertSee(msg('W-760', ['العدد' => 1]))
        ->assertSee(Money::format(500_000));
});

it('US-079 AC-2 a cancelled payment of 50 shows in section 5 only, not in the numbers', function () {
    rptTx('in', 'cash', 900_000, 'confirmed', ['kind' => 'deposit']);
    rptTx('out', 'cash', 50_000, 'cancelled');

    $r = rptBuild();

    expect($r['sections']['cancelled']['count'])->toBe(1)
        ->and($r['sections']['cancelled']['fils'])->toBe(50_000)
        ->and($r['cards']['paid'])->toBe(0)
        ->and($r['cards']['net'])->toBe(900_000)
        ->and(collect($r['sections']['payables']['groups'])->sum('total'))->toBe(0);
});

it('US-079 AC-3 the Souq filter counts only the Souq movements and bookings in every section', function () {
    rptTx('in', 'cash', 100_000, 'confirmed', ['kind' => 'deposit']);
    rptTx('in', 'cash', 70_000, 'confirmed', ['kind' => 'deposit', 'branch_id' => test()->mall->id]);
    rptTx('out', 'cash', 30_000, 'confirmed', ['branch_id' => test()->mall->id]);
    rptBooking(test()->souq, 100_000);
    rptBooking(test()->mall, 500_000);

    $souq = rptBuild(test()->souq->id);
    $all = rptBuild();

    expect($souq['cards']['received'])->toBe(100_000)
        ->and($souq['cards']['paid'])->toBe(0)
        ->and($all['cards']['received'])->toBe(170_000)
        ->and($all['cards']['paid'])->toBe(30_000);

    $deposits = collect($souq['sections']['revenue']['groups'])->firstWhere('label', 'عربون');
    expect($deposits['total'])->toBe(100_000);

    expect(collect($souq['sections']['methods']['rows'])->every(fn ($r) => str_ends_with($r['label'], 'فرع السوق')))->toBeTrue()
        ->and($souq['sections']['profit']['rows'])->toHaveCount(1)
        ->and($souq['sections']['profit']['rows'][0]['price'])->toBe(100_000)
        ->and($all['sections']['profit']['rows'])->toHaveCount(2);
});

it('US-079 the period messages: E-001 when empty, E-005 when not a date, E-016 when the end is before the start, E-760 above one year', function () {
    $page = Livewire::actingAs(test()->ad)->test(RevenueReportPage::class);

    $page->set('from', '')->assertSee(msg('E-001'));
    expect($page->instance()->getErrorBag()->first('from'))->toBe(msg('E-001'));

    $page->set('from', 'abc');
    expect($page->instance()->getErrorBag()->first('from'))->toBe(msg('E-005'));

    $page->set('from', '01/01/2026')->set('to', '31/12/2025');
    expect($page->instance()->getErrorBag()->first('to'))->toBe(msg('E-016'));

    $page->set('from', '01/01/2025')->set('to', '24/12/2026');
    expect($page->instance()->getErrorBag()->first('to'))->toBe(msg('E-760'));
});

it('US-079 pending entries join section 2 only when «يشمل بانتظار التأكيد» is chosen', function () {
    rptTx('in', 'cash', 900_000, 'confirmed', ['kind' => 'deposit']);
    rptTx('in', 'cash', 100_000, 'pending', ['kind' => 'deposit']);

    $confirmed = rptBuild(null, false);
    $withPending = rptBuild(null, true);

    expect(collect($confirmed['sections']['revenue']['groups'])->firstWhere('label', 'عربون')['total'])->toBe(900_000)
        ->and(collect($withPending['sections']['revenue']['groups'])->firstWhere('label', 'عربون')['total'])->toBe(1_000_000)
        ->and($withPending['cards']['received'])->toBe(900_000);
});

it('US-079 the warehouse user is refused the report', function () {
    $this->actingAs($this->wh)->get(route('rpt04'))->assertForbidden();
});

it('US-079 the page opens for AD and the print preview carries the six parts', function () {
    rptBooking(test()->souq, 100_000);

    $this->actingAs($this->ad)->get(route('rpt04'))->assertOk()->assertSee('الإيرادات والمدفوعات');

    Livewire::actingAs(test()->ad)->test(RevenueReportPage::class)
        ->set('showPrint', true)
        ->assertSee('ربح الحجوزات')
        ->assertSee('المقبوض حسب النوع');
});

it('US-079 the Excel file has one sheet per section', function () {
    rptTx('in', 'cash', 900_000, 'confirmed', ['kind' => 'deposit']);
    rptBooking(test()->souq, 100_000);

    $path = tempnam(sys_get_temp_dir(), 'us079-xlsx');
    Xlsx::writeSheets($path, RevenueReport::sheets(rptBuild()));

    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $workbook = $zip->getFromName('xl/workbook.xml');
    $zip->close();
    unlink($path);

    expect(substr_count($workbook, '<sheet '))->toBe(6)
        ->and($workbook)->toContain('ربح الحجوزات')
        ->and($workbook)->toContain('حسب طريقة الدفع');
});
