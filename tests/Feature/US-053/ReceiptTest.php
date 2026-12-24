<?php

/*
 * US-053 · DOC-02 إيصال قبض: the receipt of one customer payment, printed or saved as PDF.
 * AC-2: a cancelled payment has no «إيصال» on any screen (BKG-07 #36, FIN-01 #9), so its receipt is opened by address.
 * The PDF tests make real files, so Chrome (or Edge or Chromium) must be on the machine (docs/SETUP.md).
 */

use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Documents\ReceiptPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\BookingBalance;
use App\Support\MoneyWords;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use Carbon\CarbonImmutable;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Smalot\PdfParser\Parser;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', 'Asia/Amman'));
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'address_ar' => 'إربد، شارع الهاشمي', 'whatsapp' => '962791230011']);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2, 'address_ar' => 'إربد سيتي سنتر', 'whatsapp' => '962791230022']);
});

/** A payment recorded through BKG-10 (US-035), with its pending revenue entry. */
function rcptPay(Booking $b, int $fils, string $at, array $more = []): BookingPayment
{
    return PaymentRecorder::record($b->id, array_merge([
        'amount' => $fils, 'method' => PaymentMethod::Cash, 'branch_id' => $b->branch_id,
        'paid_at' => CarbonImmutable::parse($at, 'Asia/Amman'), 'received_by' => test()->em->id, 'reference_no' => null, 'note' => null,
    ], $more), test()->em)[0];
}

function rcptBooking(array $attrs = []): Booking
{
    return Booking::factory()->create(['branch_id' => test()->souq->id, 'event_type_id' => EventType::factory()->create(['name' => 'خطبة'])->id, ...$attrs]);
}

/** The A4 sheet inside the page, as the user gets it. */
function rcptSheet(BookingPayment $p): HTMLDocument
{
    $page = test()->actingAs(test()->em)->get(route('doc02', $p->id))->assertOk()->getContent();
    $frame = HTMLDocument::createFromString($page, LIBXML_NOERROR)->querySelector('[data-doc-page] iframe');

    return HTMLDocument::createFromString($frame->getAttribute('srcdoc'), LIBXML_NOERROR);
}

/** What the receipt says in one place (data-paid, data-after …), or null when it is not there. */
function rcptSays(HTMLDocument $sheet, string $where): ?string
{
    $el = $sheet->querySelector("[data-$where]");

    return $el ? trim(preg_replace('/\s+/u', ' ', $el->textContent)) : null;
}

/* ---------- the acceptance criteria ---------- */

it('US-053 AC-1 the second receipt shows 250 paid up to it and 250 remaining', function () {
    $b = rcptBooking(['final_price_fils' => 500_000]);
    $first = rcptPay($b, 100_000, '2026-12-20 10:00');
    $second = rcptPay($b, 150_000, '2026-12-22 18:30');

    $sheet = rcptSheet($second);
    expect(rcptSays($sheet, 'amount'))->toBe('150 د.أ')
        ->and(rcptSays($sheet, 'price'))->toBe('500 د.أ')
        ->and(rcptSays($sheet, 'paid'))->toBe('250 د.أ')
        ->and(rcptSays($sheet, 'after'))->toBe('250 د.أ');

    // the first receipt stays as it was when it is printed again after the second payment
    $sheet = rcptSheet($first);
    expect(rcptSays($sheet, 'paid'))->toBe('100 د.أ')->and(rcptSays($sheet, 'after'))->toBe('400 د.أ');
});

it('US-053 AC-2 the receipt of a cancelled payment carries «ملغى»; pending and confirmed ones print as usual', function () {
    $b = rcptBooking(['final_price_fils' => 500_000]);
    $cancelled = rcptPay($b, 100_000, '2026-12-20 10:00');
    $confirmed = rcptPay($b, 50_000, '2026-12-21 10:00');
    $pending = rcptPay($b, 150_000, '2026-12-22 10:00');
    RevenueEntries::cancel($cancelled->transaction_id, 'سُجلت بالخطأ', $this->em);
    RevenueEntries::confirm($confirmed->transaction_id, $this->em);

    expect(rcptSays(rcptSheet($cancelled), 'cancelled'))->toBe('ملغى')
        ->and(rcptSays(rcptSheet($confirmed), 'cancelled'))->toBeNull();

    // the cancelled 100 is not counted on the later receipts
    $sheet = rcptSheet($pending);
    expect(rcptSays($sheet, 'cancelled'))->toBeNull()
        ->and(rcptSays($sheet, 'paid'))->toBe('200 د.أ')
        ->and(rcptSays($sheet, 'after'))->toBe('300 د.أ');
});

it('US-053 AC-3 the receipt number is the number of the payment\'s revenue entry', function () {
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-24 12:00');
    $number = $p->transaction->number;

    expect($number)->toMatch('/^RV-2026-\d{5}$/')
        ->and(rcptSays(rcptSheet($p), 'number'))->toBe($number);
    $this->get(route('doc02', $p->id))->assertSee('إيصال قبض '.$number);
});

/* ---------- what the receipt shows (FSD DOC-02) ---------- */

it('US-053 the receipt has the logo, the booking\'s branch, and every detail of the payment', function () {
    $b = rcptBooking([
        'branch_id' => $this->mall->id, 'customer_id' => Customer::factory()->create(['name' => 'سلمى أحمد'])->id,
        'event_date' => '2027-01-10', 'starts_at' => '2027-01-10 19:00', 'ends_at' => '2027-01-10 22:00', 'final_price_fils' => 850_500,
    ]);
    $sheet = rcptSheet(rcptPay($b, 150_250, '2026-12-23 20:15', ['method' => PaymentMethod::Bank, 'reference_no' => 'TRX-5521']));

    expect($sheet->querySelector('.ph1 img')->getAttribute('src'))->toStartWith('data:image/jpeg;base64,')
        ->and(rcptSays($sheet, 'branch'))->toBe('فرع المول · إربد سيتي سنتر · 079 123 0022')
        ->and(rcptSays($sheet, 'at'))->toBe('23/12/2026 8:15 م')
        ->and(rcptSays($sheet, 'from'))->toBe('سلمى أحمد')
        ->and(rcptSays($sheet, 'kind'))->toBe('عربون')
        ->and(rcptSays($sheet, 'method'))->toBe('تحويل بنكي · TRX-5521')
        ->and(rcptSays($sheet, 'amount'))->toBe('150.250 د.أ')
        ->and(rcptSays($sheet, 'words'))->toBe('مئة وخمسون ديناراً أردنياً ومئتان وخمسون فلساً فقط لا غير')
        ->and(rcptSays($sheet, 'booking'))->toBe($b->number)
        ->and(rcptSays($sheet, 'type'))->toBe('مناسبة · خطبة')
        ->and(rcptSays($sheet, 'day'))->toBe('10/01/2027')
        ->and(rcptSays($sheet, 'price'))->toBe('850.500 د.أ')
        ->and(rcptSays($sheet, 'after'))->toBe('700.250 د.أ')
        ->and(rcptSays($sheet, 'receiver'))->toStartWith('المستلِمة: ريم')->toEndWith('التوقيع')
        ->and($sheet->body->textContent)->toContain('إيصال قبض')->toContain('تاريخ الإصدار 24/12/2026')->toContain('ختم الفرع');
});

it('US-053 a payment without a customer name says «—» for «استلمنا من»', function (?array $customer) {
    $b = Booking::factory()->henna()->create(['branch_id' => $this->souq->id, 'customer_id' => $customer ? Customer::factory()->create($customer)->id : null]);

    $sheet = rcptSheet(BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 5_000]));
    expect(rcptSays($sheet, 'from'))->toBe('—')->and(rcptSays($sheet, 'type'))->toBe('رسم حنة');
})->with(['no customer (BR-022)' => [null], 'a customer known by phone only' => [['name' => null]]]);

it('US-053 a booking with no date yet says «—» for «تاريخ الحجز»', function () {
    $b = rcptBooking(['event_date' => null, 'starts_at' => null, 'ends_at' => null]);

    expect(rcptSays(rcptSheet(BookingPayment::factory()->create(['booking_id' => $b->id])), 'day'))->toBe('—');
});

it('US-053 every payment kind and method prints its name', function () {
    $b = rcptBooking(['final_price_fils' => 9_000_000]);
    foreach (PaymentKind::cases() as $kind) {
        expect(rcptSays(rcptSheet(BookingPayment::factory()->kind($kind)->create(['booking_id' => $b->id])), 'kind'))->toBe($kind->label());
    }
    foreach (PaymentMethod::cases() as $method) {
        expect(rcptSays(rcptSheet(BookingPayment::factory()->method($method)->create(['booking_id' => $b->id])), 'method'))->toBe($method->label());
    }
});

it('US-053 «المدفوع حتى هذه الدفعة» counts payments of the same minute in the order they were recorded, as BKG-07 does', function () {
    $b = rcptBooking(['final_price_fils' => 500_000]);
    $same = [];
    foreach ([100_000, 50_000, 25_000] as $fils) {
        $same[] = rcptPay($b, $fils, '2026-12-22 12:00');
    }
    $earlier = rcptPay($b, 40_000, '2026-12-20 12:00');   // recorded last, paid first
    RevenueEntries::cancel($same[1]->transaction_id, 'سُجلت بالخطأ', $this->em);

    expect(BookingBalance::paidUpTo($earlier->fresh()))->toBe(40_000)
        ->and(BookingBalance::paidUpTo($same[0]->fresh()))->toBe(140_000)
        ->and(BookingBalance::paidUpTo($same[2]->fresh()))->toBe(165_000);

    $tab = BookingPage::paymentsData($b->fresh(), BookingBalance::due($b->fresh()))['remainingAfter'];
    foreach ([$earlier, ...$same] as $p) {
        expect(rcptSays(rcptSheet($p), 'after'))->toBe(money($tab[$p->id]));
    }
});

it('US-053 «المتبقي بعدها» is never below 0', function () {
    $b = rcptBooking(['final_price_fils' => 100_000]);
    $p = rcptPay($b, 100_000, '2026-12-22 12:00');
    $b->update(['final_price_fils' => 80_000]);   // the price went down after the payment

    expect(rcptSays(rcptSheet($p), 'after'))->toBe('0 د.أ');
});

it('US-053 the amount in words follows the prototype', function (int $fils, string $words) {
    expect(MoneyWords::of($fils))->toBe($words.' فقط لا غير');
})->with([
    '1' => [1_000, 'دينار أردني واحد'],
    '2' => [2_000, 'ديناران أردنيان'],
    '5' => [5_000, 'خمسة دنانير أردنية'],
    '11' => [11_000, 'أحد عشر ديناراً أردنياً'],
    '50 (FSD example)' => [50_000, 'خمسون ديناراً أردنياً'],
    '100' => [100_000, 'مئة ديناراً أردنياً'],
    '101' => [101_000, 'مئة وواحد دينار أردني'],
    '105' => [105_000, 'مئة وخمسة دنانير أردنية'],
    '150' => [150_000, 'مئة وخمسون ديناراً أردنياً'],
    '1000' => [1_000_000, 'ألف ديناراً أردنياً'],
    '2375' => [2_375_000, 'ألفان وثلاثمئة وخمسة وسبعون ديناراً أردنياً'],
    '12000' => [12_000_000, 'اثنا عشر ألفاً ديناراً أردنياً'],
    '150.250' => [150_250, 'مئة وخمسون ديناراً أردنياً ومئتان وخمسون فلساً'],
    '0.500' => [500, 'خمسمئة فلساً'],
    '3,000,000 (more than the prototype handles)' => [3_000_000_000, 'ثلاثة ملايين ديناراً أردنياً'],
]);

/* ---------- «تنزيل PDF» and «طباعة» ---------- */

it('US-053 «تنزيل PDF» downloads one A4 page named after the booking and the entry, says S-003 and is audited', function () {
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-22 12:00');
    $name = $p->booking->number.'-إيصال-'.$p->transaction->number.'.pdf';

    $lw = Livewire::actingAs($this->em)->test(ReceiptPage::class, ['payment' => $p->id])
        ->call('printPdf')
        ->assertFileDownloaded($name, contentType: 'application/pdf')
        ->assertDispatched('dania-toast', text: msg('S-003'));

    $pages = (new Parser)->parseContent(base64_decode(data_get($lw->effects, 'download.content')))->getPages();
    expect($pages)->toHaveCount(1)
        ->and($pages[0]->getDetails()['MediaBox'])->toEqualWithDelta([0, 0, 595, 842], 1.5)
        ->and($pages[0]->getText())->toContain($p->transaction->number)->toContain($p->booking->number);

    $line = AuditLog::where('action', 'download_receipt')->sole();
    expect($line->entity_type)->toBe(Booking::class)->and($line->entity_id)->toBe($p->booking_id)
        ->and($line->changes)->toEqual([['field' => '—', 'from' => '—', 'to' => $name]])
        ->and(__('audit.actions.download_receipt'))->toBe('تنزيل إيصال');
});

it('US-053 on a phone «تنزيل PDF» gives the same file to the share menu', function () {
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-22 12:00');

    $lw = Livewire::actingAs($this->em)->test(ReceiptPage::class, ['payment' => $p->id])->call('printShare')
        ->assertDispatched('dania-toast', text: msg('S-003'));
    $file = data_get($lw->effects, 'returns.0');

    expect($file['name'])->toBe($p->booking->number.'-إيصال-'.$p->transaction->number.'.pdf')
        ->and($file['type'])->toBe('application/pdf')
        ->and(substr(base64_decode($file['data']), 0, 5))->toBe('%PDF-')
        ->and(AuditLog::where('action', 'download_receipt')->count())->toBe(1);
});

it('US-053 «طباعة» writes «طباعة إيصال» with the receipt number on the booking', function () {
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-22 12:00');

    Livewire::actingAs($this->em)->test(ReceiptPage::class, ['payment' => $p->id])->call('logPrint');

    $line = AuditLog::where('action', 'print_receipt')->sole();
    expect($line->entity_type)->toBe(Booking::class)->and($line->entity_id)->toBe($p->booking_id)
        ->and($line->user_id)->toBe($this->em->id)
        ->and($line->changes)->toEqual([['field' => '—', 'from' => '—', 'to' => $p->transaction->number]])
        ->and(__('audit.actions.print_receipt'))->toBe('طباعة إيصال');
});

it('US-053 a file that cannot be made says E-701, with no download and no audit line', function () {
    config(['services.chrome.path' => base_path('artisan')]); // not a browser
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-22 12:00');

    foreach (['printPdf', 'printShare'] as $button) {
        Livewire::actingAs($this->em)->test(ReceiptPage::class, ['payment' => $p->id])->call($button)
            ->assertNoFileDownloaded()
            ->assertDispatched('dania-toast', text: msg('E-701'), kind: 'e')
            ->assertNotDispatched('dania-toast', text: msg('S-003'));
    }
    expect(AuditLog::where('action', 'download_receipt')->count())->toBe(0);
});

/* ---------- who opens it, and what has no receipt ---------- */

it('US-053 SA, AD and EM open the receipt; WH and guests do not', function () {
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-22 12:00');

    $this->get(route('doc02', $p->id))->assertRedirect(route('login'));
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('doc02', $p->id))->assertOk()
            ->assertSeeHtml('data-print')->assertSeeHtml('data-pdf')->assertSee('نصف A4 أفقي على ورقة A4');
    }

    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh)->get(route('doc02', $p->id))->assertForbidden()->assertDontSee($p->transaction->number);
    Livewire::actingAs($wh)->test(ReceiptPage::class, ['payment' => $p->id])->assertForbidden();
});

it('US-053 the role is checked again on every button', function () {
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-22 12:00');

    foreach (['printPdf', 'printShare', 'logPrint', 'printPreview'] as $button) {
        $page = Livewire::actingAs($this->em)->test(ReceiptPage::class, ['payment' => $p->id]);
        $this->actingAs(User::factory()->role(Role::WH)->create());
        $page->call($button)->assertForbidden();
    }
    expect(AuditLog::whereIn('action', ['print_receipt', 'download_receipt'])->count())->toBe(0);
});

it('US-053 money going out has no receipt: E-904, and the buttons are refused', function () {
    $b = rcptBooking();
    $p = BookingPayment::factory()->create([
        'booking_id' => $b->id, 'transaction_id' => Transaction::factory()->out()->forBooking($b)->create()->id,
    ]);

    $this->actingAs($this->em)->get(route('doc02', $p->id))->assertSee(msg('E-904'))->assertDontSeeHtml('data-doc-page');
    foreach (['printPdf', 'printShare', 'logPrint'] as $button) {
        Livewire::actingAs($this->em)->test(ReceiptPage::class, ['payment' => $p->id])->call($button)->assertNotFound();
    }
});

it('US-053 a payment that does not exist, or whose booking was deleted, says E-904', function () {
    $p = rcptPay(rcptBooking(), 100_000, '2026-12-22 12:00');
    $p->booking->delete();

    foreach ([$p->id, 999_999] as $id) {
        $this->actingAs($this->em)->get(route('doc02', $id))->assertSee(msg('E-904'))->assertDontSee($p->transaction->number);
    }
});

it('US-053 «إيصال» in BKG-07 opens the receipt, and a cancelled payment has no «إيصال»', function () {
    $b = rcptBooking();
    $p = rcptPay($b, 100_000, '2026-12-22 12:00');
    $cancelled = rcptPay($b, 50_000, '2026-12-23 12:00');
    RevenueEntries::cancel($cancelled->transaction_id, 'سُجلت بالخطأ', $this->em);

    $this->actingAs($this->em)->get(route('bkg07', ['booking' => $b->id, 'tab' => 'payments']))
        ->assertSeeHtml('href="'.route('doc02', $p->id).'"')->assertDontSeeHtml('href="'.route('doc02', $cancelled->id).'"');
});
