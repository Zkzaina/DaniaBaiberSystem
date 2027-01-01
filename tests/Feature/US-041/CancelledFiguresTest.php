<?php

/*
 * A cancelled booking shows no «المتبقي» and no «الربح» (Zeina, 01-01-2027). Nothing is owed on it and it did not take
 * place: what was paid became the customer's credit or stayed as revenue (BookingCancellation), and the reports
 * already leave it out (BookingAgenda::counted).
 * - «المتبقي»: BKG-01, BKG-07, CUS-03 and the contract print «—», the phone card of BKG-01 leaves the figure out, and
 *   the Excel cell is empty. BookingBalance::showsRemaining() is the one rule. The stored remaining_fils is not changed
 *   (BKG-01 still sorts by it, US-049).
 * - «الربح»: BKG-07 prints «—» in «الملخص» (with no «التفاصيل») and in «البنود والأسعار», and the Excel cell is empty.
 *   BookingProfit::shown() is the one rule. The formula is not changed.
 * A booking that stands shows its amounts as before.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Customers\CustomerPage;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\User;
use App\Support\BookingBalance;
use App\Support\BookingCancellation;
use App\Support\BookingProfit;
use App\Support\PaymentRecorder;
use Carbon\CarbonImmutable;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'المديرة']);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
});

/** A confirmed event of 650 JOD whose customer paid a 100 JOD deposit: 550 JOD is left on it, and its profit is 650. */
function cfStanding(array $attrs = []): Booking
{
    $b = Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'final_price_fils' => 650_000, 'paid_fils' => 100_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
    BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 100_000]);

    return $b->fresh();
}

/** The same booking, cancelled the way BKG-14 cancels it. */
function cfCancelled(array $attrs = []): Booking
{
    $b = cfStanding($attrs);
    expect(BookingCancellation::cancel($b, (int) $b->version, 'طلب العميل', test()->em))->toBeTrue();

    return $b->fresh();
}

/** A second booking a day later, so that the two sit side by side in a list. */
function cfNextDay(): array
{
    return ['event_date' => '2027-06-21', 'starts_at' => '2027-06-21 19:00', 'ends_at' => '2027-06-21 23:00'];
}

/** BKG-07 opened on a tab, as its first render. */
function cfPage(Booking $b, string $tab = 'summary'): string
{
    return Livewire::withQueryParams(['tab' => $tab])->actingAs(test()->em)
        ->test(BookingPage::class, ['booking' => $b->id])->assertSet('tab', $tab)->html();
}

/** What the element carrying this attribute says, wherever its other attributes are. */
function cfSays(string $html, string $attribute): array
{
    preg_match_all('/<[a-z]+[^>]*\s'.preg_quote($attribute, '/').'(?=[\s>])[^>]*>([^<]*)</u', $html, $found);

    return array_map('trim', $found[1]);
}

/** The contract as the user gets it: the sheet inside the page's frame (as ContractTest reads it). */
function cfContract(Booking $b): string
{
    $page = test()->actingAs(test()->em)->get(route('doc01', $b->id))->assertOk()->getContent();

    return HTMLDocument::createFromString($page, LIBXML_NOERROR)->querySelector('[data-doc-page] iframe')->getAttribute('srcdoc');
}

/** The rows of the Excel file of BKG-01 with every booking in it, and its head row. */
function cfExport(): array
{
    $lw = Livewire::actingAs(test()->em)->test(BookingsPage::class)->call('clearSearchAndFilters')->call('setQuick', 'all')->call('export');
    $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
    file_put_contents($path, base64_decode(data_get($lw->effects, 'download.content')));
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    unlink($path);

    return [collect($rows)->skip(1)->keyBy(fn (array $r) => $r[0]), $rows[0]];
}

/* ---------- المتبقي ---------- */

it('a cancelled booking owes nothing: the rule says no «المتبقي», while the stored amount and the customer\'s credit stay', function () {
    $standing = cfStanding();
    $cancelled = cfCancelled();

    expect(BookingBalance::showsRemaining($standing))->toBeTrue()
        ->and(BookingBalance::remainingText($standing))->toBe(money(550_000))
        ->and(BookingBalance::remainingText($standing, 200_000))->toBe(money(200_000));

    expect($cancelled->status)->toBe(BookingStatus::Cancelled)
        ->and(BookingBalance::showsRemaining($cancelled))->toBeFalse()
        ->and(BookingBalance::remainingText($cancelled))->toBe('—')
        ->and(BookingBalance::remainingText($cancelled, 550_000))->toBe('—')
        ->and($cancelled->remaining_fils)->toBe(550_000)                       // stored as before: BKG-01 sorts by it
        ->and(PaymentRecorder::creditOf($this->customer->id))->toBe(100_000);   // her 100 JOD became credit (BR-080)
});

it('BKG-07 of a cancelled booking: «—» for «المتبقي» in the strip, in «المبالغ» and in «الدفعات»; the other figures stay', function () {
    $b = cfCancelled();

    $summary = cfPage($b);
    expect(cfSays($summary, 'data-fig="remaining"'))->toBe(['—'])
        ->and(cfSays($summary, 'data-fig="due"'))->toBe([money(650_000)])
        ->and(cfSays($summary, 'data-fig="paid"'))->toBe([money(100_000)])
        ->and(cfSays($summary, 'data-amount="remaining"'))->toBe(['—'])
        ->and(cfSays($summary, 'data-amount="final"'))->toBe([money(650_000)])
        ->and($summary)->not->toContain(money(550_000))
        ->and($summary)->not->toMatch('/data-fig="remaining"[^>]*err-t/');   // not in red: nothing is owed

    $payments = cfPage($b, 'payments');
    expect(cfSays($payments, 'data-after'))->toBe(['—'])
        ->and(cfSays($payments, 'data-amount="remaining"'))->toBe(['—'])
        ->and(cfSays($payments, 'data-amount="paid"'))->toBe([money(100_000)])
        ->and($payments)->not->toContain(money(550_000));
});

it('BKG-07 of a booking that stands shows what is left, in red, as before', function () {
    $b = cfStanding();

    $summary = cfPage($b);
    expect(cfSays($summary, 'data-fig="remaining"'))->toBe([money(550_000)])
        ->and(cfSays($summary, 'data-amount="remaining"'))->toBe([money(550_000)])
        ->and($summary)->toMatch('/data-fig="remaining"[^>]*err-t/');

    $payments = cfPage($b, 'payments');
    expect(cfSays($payments, 'data-after'))->toBe([money(550_000)])
        ->and(cfSays($payments, 'data-amount="remaining"'))->toBe([money(550_000)]);
});

it('BKG-01: the cancelled row reads «—», its phone card has no «المتبقي», and the standing one keeps its amount', function () {
    $standing = cfStanding();
    $cancelled = cfCancelled(cfNextDay());

    $lw = Livewire::actingAs($this->em)->test(BookingsPage::class)->call('clearSearchAndFilters')->call('setQuick', 'all');
    expect($lw->instance()->listRows->pluck('number')->all())->toEqualCanonicalizing([$standing->number, $cancelled->number]);

    $html = $lw->html();
    expect(cfSays($html, 'data-remaining'))->toEqualCanonicalizing(['—', money(550_000)])
        ->and(substr_count($html, 'data-card-remaining'))->toBe(1)                  // the standing booking's card only
        ->and(substr_count($html, money(550_000)))->toBe(2);                        // its table row and its card

    // «الملغاة» alone: no amount left on the screen
    $only = Livewire::actingAs($this->em)->test(BookingsPage::class)->call('clearSearchAndFilters')
        ->call('setQuick', 'cancel')->assertSet('quick', 'cancel')->html();
    expect(cfSays($only, 'data-remaining'))->toBe(['—'])
        ->and($only)->not->toContain('data-card-remaining')
        ->and($only)->not->toContain(money(550_000));
});

it('CUS-03 «الحجوزات»: her cancelled booking reads «—» and is not in «المتبقي عليه»', function () {
    cfStanding();
    cfCancelled(cfNextDay());

    $html = Livewire::actingAs($this->ad)->test(CustomerPage::class, ['customer' => $this->customer->id])->html();

    expect(cfSays($html, 'data-remaining'))->toEqualCanonicalizing(['—', money(550_000)])
        ->and(cfSays($html, 'data-fig="remaining"'))->toBe([money(550_000)]);   // the standing booking alone (CustomerStats)
});

it('DOC-01: the contract of a cancelled booking reads «—» for «المتبقي»; a standing one prints the amount', function () {
    $cancelled = cfCancelled();
    $standing = cfStanding(cfNextDay());

    $sheet = cfContract($cancelled);
    expect(cfSays($sheet, 'data-remaining'))->toBe(['—'])
        ->and(cfSays($sheet, 'data-paid'))->toBe([money(100_000)])
        ->and($sheet)->not->toContain(money(550_000));

    expect(cfSays(cfContract($standing), 'data-remaining'))->toBe([money(550_000)]);
});

/* ---------- الربح ---------- */

it('a cancelled booking has no profit to show: the rule says no «الربح», and the formula is not changed', function () {
    $standing = cfStanding();
    $cancelled = cfCancelled();

    expect(BookingProfit::shown($standing))->toBeTrue()
        ->and(BookingProfit::text($standing, BookingProfit::of($standing)['total']))->toBe(money(650_000))
        ->and(BookingProfit::text($standing, 0))->toBe(money(0));

    expect(BookingProfit::shown($cancelled))->toBeFalse()
        ->and(BookingProfit::of($cancelled)['total'])->toBe(650_000)   // what the formula still gives: never printed
        ->and(BookingProfit::text($cancelled, 650_000))->toBe('—');
});

it('BKG-07 of a cancelled booking: «—» for «الربح» in «الملخص» and in «البنود والأسعار», with no «التفاصيل»', function () {
    $b = cfCancelled();

    $summary = cfPage($b);
    expect(cfSays($summary, 'data-amount="profit"'))->toBe(['—'])
        ->and($summary)->not->toContain('data-act="profit"')
        ->and($summary)->not->toContain('data-profit')
        ->and($summary)->not->toContain('تفصيل الربح')
        ->and(cfSays($summary, 'data-amount="fines"'))->toBe([money(0)]);   // the line above it is still there

    $lines = cfPage($b, 'lines');
    expect(cfSays($lines, 'data-amount="profit"'))->toBe(['—'])
        ->and(cfSays($lines, 'data-amount="final"'))->toBe([money(650_000)]);
});

it('BKG-07 of a booking that stands shows its profit with «التفاصيل», as before', function () {
    $b = cfStanding();

    $summary = cfPage($b);
    expect(cfSays($summary, 'data-amount="profit"'))->toBe([money(650_000)])
        ->and($summary)->toContain('data-act="profit"')
        ->and($summary)->toContain('data-profit')
        ->and($summary)->toContain('تفصيل الربح');

    expect(cfSays(cfPage($b, 'lines'), 'data-amount="profit"'))->toBe([money(650_000)]);
});

/* ---------- تصدير ---------- */

it('BKG-01 «تصدير»: the «المتبقي» and «الربح» cells of a cancelled booking are empty, and the standing one holds both', function () {
    $standing = cfStanding();
    $cancelled = cfCancelled(cfNextDay());

    [$rows, $head] = cfExport();
    $at = fn (string $column) => array_search($column, $head, true);

    expect($rows)->toHaveCount(2)
        ->and($at('المتبقي'))->toBe(16)
        ->and($at('الربح'))->toBe(19)
        ->and((float) $rows[$standing->number][$at('المتبقي')])->toEqual(550.0)
        ->and((float) $rows[$standing->number][$at('الربح')])->toEqual(650.0)
        ->and((string) $rows[$cancelled->number][$at('المتبقي')])->toBe('')
        ->and((string) $rows[$cancelled->number][$at('الربح')])->toBe('')
        ->and($rows[$cancelled->number][$at('الحالة')])->toBe('ملغى')
        ->and((float) $rows[$cancelled->number][$at('السعر النهائي')])->toEqual(650.0)
        ->and((float) $rows[$cancelled->number][$at('المدفوع')])->toEqual(100.0)
        ->and($rows[$cancelled->number][$at('سبب الإلغاء')])->toBe('طلب العميل');
});
