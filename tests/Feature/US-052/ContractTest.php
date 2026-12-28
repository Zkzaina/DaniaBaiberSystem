<?php

/*
 * US-052 · DOC-01 معاينة العقد وطباعته: the contract of a booking, previewed, printed or saved as PDF at any stage (BR-070).
 * The PDF tests make real files, so Chrome (or Edge or Chromium) must be on the machine (docs/SETUP.md).
 * How the pages fill and fit the screen: tests/Browser/US-052. Manual QA: where the watermark sits on paper, the real
 * print window, and the share menu of a phone.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\FineCollection;
use App\Enums\FineStatus;
use App\Enums\LineType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Documents\ContractPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingFine;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\BookingSecurity;
use App\Models\Branch;
use App\Models\ContractElement;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\BookingBalance;
use App\Support\ConfirmationEffects;
use App\Support\ContractTerms;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Smalot\PdfParser\Parser;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->travelTo(CarbonImmutable::parse('2026-12-25 14:30', 'Asia/Amman'));
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'address_ar' => 'إربد، شارع الهاشمي', 'whatsapp' => '962791230011']);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2, 'address_ar' => 'إربد سيتي سنتر', 'whatsapp' => '962791230022']);
});

afterEach(fn () => Settings::forget());

/** An event of «سلمى أحمد» on 10/01/2027, 7 to 10 in the evening, for 500 د.أ. */
function ctrBooking(array $attrs = []): Booking
{
    return Booking::factory()->create([
        'branch_id' => test()->souq->id, 'customer_id' => Customer::factory()->create(['name' => 'سلمى أحمد'])->id,
        'event_type_id' => EventType::factory()->create(['name' => 'خطبة '.EventType::count()])->id,
        'event_date' => '2027-01-10', 'starts_at' => '2027-01-10 19:00', 'ends_at' => '2027-01-10 22:00',
        'created_by' => test()->em->id, 'final_price_fils' => 500_000, ...$attrs,
    ]);
}

function ctrLine(Booking $b, LineType $type, string $name, array $attrs = []): BookingItem
{
    return BookingItem::factory()->ofType($type)->create(['booking_id' => $b->id, 'name_snapshot' => $name, 'sort_order' => $b->items()->count() + 1, ...$attrs]);
}

/** The contract inside the page, as the user gets it: one long page, before the browser deals it out to A4 pages. */
function ctrSheet(Booking $b): HTMLDocument
{
    $page = test()->actingAs(test()->em)->get(route('doc01', $b->id))->assertOk()->getContent();
    $frame = HTMLDocument::createFromString($page, LIBXML_NOERROR)->querySelector('[data-doc-page] iframe');

    return HTMLDocument::createFromString($frame->getAttribute('srcdoc'), LIBXML_NOERROR);
}

/** The text of one place in the contract, or null when it is not there. */
function ctrSays(HTMLDocument $sheet, string $where): ?string
{
    $el = $sheet->querySelector($where);

    return $el ? trim(preg_replace('/\s+/u', ' ', $el->textContent)) : null;
}

/** The rows of a table of the contract, each as the texts of its cells. */
function ctrRows(HTMLDocument $sheet, string $part): array
{
    $rows = [];
    foreach ($sheet->querySelectorAll("[data-part=$part] tbody tr") as $tr) {
        $cells = [];
        foreach ($tr->querySelectorAll('td') as $td) {
            $cells[] = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $td->textContent));
        }
        $rows[] = $cells;
    }

    return $rows;
}

/** «بيانات الحجز» as label => value. */
function ctrDetails(HTMLDocument $sheet): array
{
    $out = [];
    foreach ($sheet->querySelectorAll('[data-detail]') as $el) {
        $out[$el->getAttribute('data-detail')] = trim($el->textContent);
    }

    return $out;
}

/** Everything the customer can read in the contract: its text without the styles and the script. */
function ctrText(HTMLDocument $sheet): string
{
    foreach ([...$sheet->querySelectorAll('style, script, head')] as $el) {
        $el->remove();
    }

    return preg_replace('/\s+/u', ' ', $sheet->documentElement->textContent);
}

/** «تنزيل PDF»: the text of each page of the file, as it is drawn (compare Arabic with ctrDrawn). */
function ctrPdf(Booking $b): array
{
    $lw = Livewire::actingAs(test()->em)->test(ContractPage::class, ['booking' => $b->id])->call('printPdf');
    $pages = (new Parser)->parseContent(base64_decode(data_get($lw->effects, 'download.content')))->getPages();

    return array_map(fn ($p) => preg_replace('/\s+/u', ' ', $p->getText()), $pages);
}

/** Arabic text as a PDF draws it: right to left, the digits kept. */
function ctrDrawn(string $text): string
{
    return preg_replace_callback('/\d+/', fn ($m) => strrev($m[0]), implode('', array_reverse(mb_str_split($text))));
}

/* ---------- the acceptance criteria ---------- */

it('US-052 AC-1 of a list of 10 elements, the 3 filled show their values and the other 7 read «لا ينطبق»', function () {
    $names = ['زفة', 'دبكة', 'تصوير', 'كوشة', 'ضيافة', 'كيك', 'إضاءة', 'ورد', 'دي جي', 'سيارة'];
    $list = collect($names)->map(fn ($name, $i) => ContractElement::create(['name' => $name, 'sort' => $i + 1]));
    $b = ctrBooking();
    foreach ([8 => 'ديجيه مع سماعتين', 0 => 'زفة أردنية', 5 => 'ثلاث طبقات'] as $i => $value) {   // entered in another order
        $b->contractElements()->create(['element_id' => $list[$i]->id, 'value' => $value, 'sort' => 10 - $i]);
    }

    expect(ctrRows(ctrSheet($b), 'elements'))->toBe([
        ['زفة', 'زفة أردنية'], ['دبكة', 'لا ينطبق'], ['تصوير', 'لا ينطبق'], ['كوشة', 'لا ينطبق'], ['ضيافة', 'لا ينطبق'],
        ['كيك', 'ثلاث طبقات'], ['إضاءة', 'لا ينطبق'], ['ورد', 'لا ينطبق'], ['دي جي', 'ديجيه مع سماعتين'], ['سيارة', 'لا ينطبق'],
    ]);
});

it('US-052 AC-2 neither the page nor the PDF holds the freelancer\'s 40, the supplier\'s 60 or any of their names', function () {
    $b = ctrBooking();
    BookingAssignment::factory()->create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'user_id' => null, 'amount_fils' => 40_000,
        'freelancer_id' => Freelancer::factory()->create(['name' => 'خالد المصور'])->id,
    ]);
    $supplier = Supplier::factory()->create(['name' => 'مؤسسة النور']);
    ctrLine($b, LineType::ExternalItem, 'شاشة عرض', ['qty' => 2, 'unit_price_fils' => 95_000, 'cost_fils' => 60_000, 'supplier_id' => $supplier->id, 'notes' => 'من مؤسسة النور']);
    ctrLine($b, LineType::OtherRequest, 'أجرة نقل', ['unit_price_fils' => 15_000, 'notes' => 'مع أبو سعيد']);
    Payable::factory()->externalPayment()->create(['booking_id' => $b->id, 'description' => 'أجرة القاعة', 'amount_fils' => 70_000]);

    $page = $this->actingAs($this->em)->get(route('doc01', $b->id))->getContent();
    $sheet = ctrSheet($b);
    expect(ctrRows($sheet, 'lines'))->toBe([['شاشة عرض', '2', '—'], ['أجرة نقل', '—', '—']]);   // by name only, no price

    $texts = ['the contract' => ctrText($sheet), 'the PDF' => implode(' ', ctrPdf($b))];
    expect($texts['the PDF'])->toContain(ctrDrawn('شاشة عرض'));   // the file is read, and its Arabic is readable
    foreach ($texts as $text) {
        expect($text)->toContain('500')->not->toMatch('/(?<!\d)(40|60|70|95|190|15)(?!\d)/');
        foreach (['مؤسسة النور', 'خالد المصور', 'أبو سعيد', 'أجرة القاعة'] as $secret) {
            expect($text)->not->toContain($secret)->not->toContain(ctrDrawn($secret));
            expect($page)->not->toContain($secret);   // nor anywhere else in what the server sends
        }
    }
});

it('US-052 AC-3 a draft of several pages carries «مسودة», its page number and the issue time on every page', function () {
    $b = ctrBooking(['status' => BookingStatus::Draft]);
    foreach (range(1, 45) as $i) {
        ctrLine($b, LineType::Service, "خدمة $i");
    }

    $pages = ctrPdf($b);
    expect(count($pages))->toBeGreaterThanOrEqual(2);
    foreach ($pages as $i => $text) {
        expect($text)->toContain(ctrDrawn('مسودة'))
            ->toContain(ctrDrawn('صفحة '.($i + 1).' من '.count($pages)))
            ->toContain('25/12/2026')->toContain('2:30')
            ->toContain($b->number)->toContain(ctrDrawn('عقد حجز'))->toContain(ctrDrawn('فرع السوق'));   // and the head
    }

    // every line is printed once, and the table says on the next page that it goes on
    $all = implode(' ', $pages);
    foreach (range(1, 45) as $i) {
        expect(preg_match_all('/(?<!\d)'.$i.' '.ctrDrawn('خدمة').'/u', $all))->toBe(1);
    }
    expect($pages[0])->not->toContain(ctrDrawn('تابع'))->and($pages[1])->toContain(ctrDrawn('تابع'));
});

it('US-052 AC-4 a draft, a cancelled booking and one postponed with no date are marked; any other is not', function (array $attrs, ?string $mark) {
    expect(ctrSays(ctrSheet(ctrBooking($attrs)), '[data-watermark]'))->toBe($mark);
})->with([
    'draft' => [['status' => BookingStatus::Draft], 'مسودة'],
    'cancelled' => [['status' => BookingStatus::Cancelled], 'ملغى'],
    'postponed with no date' => [['status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'event_date' => null, 'starts_at' => null, 'ends_at' => null], 'مؤجل'],
    'postponed to a new date' => [['status' => BookingStatus::Postponed], null],
    'confirmed' => [['status' => BookingStatus::Confirmed], null],
    'completed' => [['status' => BookingStatus::Completed], null],
]);

it('US-052 AC-4 the PDF carries the mark too', function () {
    $cancelled = ctrPdf(ctrBooking(['status' => BookingStatus::Cancelled]));
    $postponed = ctrPdf(ctrBooking(['status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'event_date' => null, 'starts_at' => null, 'ends_at' => null]));

    expect($cancelled)->each->toContain(ctrDrawn('ملغى'))
        ->and($postponed)->each->toContain(ctrDrawn('مؤجل'))
        ->and(implode($cancelled))->not->toContain(ctrDrawn('مسودة'));
});

/* ---------- BR-071: what is never read ---------- */

it('US-052 BR-071 the contract names the columns it reads: no cost, payable, supplier, team, commission or profit', function () {
    $b = ctrBooking();
    ctrLine($b, LineType::ExternalItem, 'شاشة عرض', ['cost_fils' => 60_000]);
    BookingPayment::factory()->create(['booking_id' => $b->id]);
    $page = Livewire::actingAs($this->em)->test(ContractPage::class, ['booking' => $b->id]);

    DB::enableQueryLog();
    $page->call('printPreview');
    $sql = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    expect($sql->filter(fn ($q) => str_contains($q, 'booking_items')))->not->toBeEmpty()
        ->and($sql->implode("\n"))->not->toMatch('/cost|supplier|payable|assignment|freelancer|commission|profit|unit_price|total_fils/i')
        ->and($sql->filter(fn ($q) => preg_match('/^select \* from `(bookings|booking_items|customers|booking_payments)`/', $q)))->toBeEmpty();
});

/* ---------- what the contract shows (FSD DOC-01) ---------- */

it('US-052 the head has the logo, the booking\'s branch, the number and the issue date; then the customer and the event', function () {
    $b = ctrBooking([
        'branch_id' => $this->mall->id, 'customer_id' => Customer::factory()->create(['name' => 'هبة الزعبي', 'phone' => '962795551234'])->id,
        'event_type_id' => EventType::factory()->create(['name' => 'حفل حناء'])->id, 'venue' => 'قاعة الربيع', 'map_url' => 'https://maps.app.goo.gl/abc',
    ]);
    $sheet = ctrSheet($b);

    expect($sheet->querySelector('.ph1 img')->getAttribute('src'))->toStartWith('data:image/jpeg;base64,')
        ->and(ctrSays($sheet, '[data-branch]'))->toBe('فرع المول · إربد سيتي سنتر · 079 123 0022')
        ->and(ctrSays($sheet, '.ph1 .tt'))->toBe('عقد حجز '.$b->number.' تاريخ الإصدار 25/12/2026')
        ->and(ctrSays($sheet, '[data-issued]'))->toBe('أُصدر 25/12/2026 2:30 م')
        ->and(ctrSays($sheet, '[data-customer]'))->toBe('هبة الزعبي')
        ->and(ctrSays($sheet, '[data-phone]'))->toBe('079 555 1234')
        ->and(ctrDetails($sheet))->toBe([
            'نوع الحجز' => 'مناسبة', 'نوع المناسبة' => 'حفل حناء', 'التاريخ' => 'الأحد 10/01/2027', 'الوقت' => '7:00 م – 10:00 م',
            'المكان' => 'قاعة الربيع', 'رابط الموقع' => 'https://maps.app.goo.gl/abc',
        ])
        ->and(ctrSays($sheet, '[data-part=signatures]'))->toStartWith('توقيع العميل عن دانيا بيبرس')
        ->and(ctrSays($sheet, '[data-responsible]'))->toBe('ريم');
    $this->get(route('doc01', $b->id))->assertSee('عقد الحجز '.$b->number)->assertSee('A4 عمودي');
});

it('US-052 what was not entered reads «—»', function () {
    $sheet = ctrSheet(ctrBooking(['customer_id' => null, 'event_type_id' => null, 'event_date' => null, 'starts_at' => null, 'ends_at' => null, 'venue' => null, 'status' => BookingStatus::Draft]));

    expect(ctrSays($sheet, '[data-customer]'))->toBe('—')->and(ctrSays($sheet, '[data-phone]'))->toBe('—')
        ->and(ctrDetails($sheet))->toBe(['نوع الحجز' => 'مناسبة', 'نوع المناسبة' => '—', 'التاريخ' => '—', 'الوقت' => '—']);
});

it('US-052 a rental shows its hand-over, return and delivery; a sale its date and delivery', function () {
    $rental = Booking::factory()->rental()->create([
        'branch_id' => $this->souq->id, 'delivery_at' => '2027-01-05 12:00', 'starts_at' => '2027-01-05 12:00', 'return_at' => '2027-01-07 10:30',
        'delivery_method' => 'delivery', 'delivery_address' => 'إربد، حي الورود',
    ]);
    $sale = Booking::factory()->sale()->create(['branch_id' => $this->souq->id, 'delivery_method' => 'pickup']);

    expect(ctrDetails(ctrSheet($rental)))->toBe([
        'نوع الحجز' => 'تأجير أغراض', 'نوع المناسبة' => '—', 'التسليم' => '05/01/2027 12:00 م', 'الإرجاع' => '07/01/2027 10:30 ص', 'طريقة التسليم' => 'توصيل — إربد، حي الورود',
    ])->and(ctrDetails(ctrSheet($sale)))->toBe([
        'نوع الحجز' => 'بيع منتجات', 'نوع المناسبة' => '—', 'التاريخ' => '25/12/2026', 'طريقة التسليم' => 'استلام من الفرع',
    ]);
});

it('US-052 each type shows its parts: elements for events only, lines for all but henna, security for events and rentals', function (string $type, array $parts) {
    ContractElement::factory()->create();
    $sheet = ctrSheet(Booking::factory()->{$type}()->create(['branch_id' => $this->souq->id]));

    $shown = [];
    foreach ($sheet->querySelectorAll('[data-part]') as $el) {
        $shown[] = $el->getAttribute('data-part');
    }
    expect($shown)->toBe($parts);
    if (in_array('security', $parts, true)) {
        expect(ctrSays($sheet, '[data-part=security]'))->toBe('التأمين لا يوجد تأمين.');
    }
})->with([
    ['event', ['customer', 'booking', 'elements', 'lines', 'amounts', 'payments', 'security', 'terms', 'signatures']],
    ['rental', ['customer', 'booking', 'lines', 'amounts', 'payments', 'security', 'terms', 'signatures']],
    ['henna', ['customer', 'booking', 'amounts', 'payments', 'terms', 'signatures']],
    ['sale', ['customer', 'booking', 'lines', 'amounts', 'payments', 'terms', 'signatures']],
]);

it('US-052 every active fine has its line «غرامة: {النوع}» and adds to the total; a cancelled one is not shown', function () {
    $b = ctrBooking();
    $fine = fn (string $type, int $fils, FineCollection $how) => BookingFine::create([
        'booking_id' => $b->id, 'violation_type_id' => ViolationType::create(['name' => $type, 'sort' => 1])->id,
        'amount_fils' => $fils, 'collection' => $how, 'status' => FineStatus::Active, 'created_by' => test()->em->id,
    ]);
    $fine('تأخير الإرجاع', 20_000, FineCollection::Later);
    $fine('كسر', 5_000, FineCollection::Later);
    $fine('تنظيف', 7_000, FineCollection::Later)->update(['status' => FineStatus::Cancelled]);
    BookingBalance::refresh($b);

    $sheet = ctrSheet($b);
    expect(ctrSays($sheet, '[data-part=amounts]'))->toBe('المبالغ السعر النهائي'.money(500_000).' غرامة: تأخير الإرجاع'.money(20_000).' غرامة: كسر'.money(5_000).' الإجمالي المستحق'.money(525_000))
        ->and(ctrSays($sheet, '[data-remaining]'))->toBe(money(525_000));
});

it('US-052 the security deposit shows its amount, type and state: held, reduced by a fine, then returned', function () {
    $b = ctrBooking();
    $deposit = BookingSecurity::create(['booking_id' => $b->id, 'amount_fils' => 50_000, 'type' => SecurityType::Refundable]);
    $shown = function () use ($b): array {
        $out = [];
        foreach (ctrSheet($b)->querySelectorAll('[data-part=security] [data-deposit]') as $el) {
            $out[$el->getAttribute('data-deposit')] = trim($el->textContent);
        }

        return $out;
    };
    expect($shown())->toBe(['المبلغ' => money(50_000), 'النوع' => 'مسترد', 'الحالة' => 'محتجز']);

    BookingFine::create([
        'booking_id' => $b->id, 'violation_type_id' => ViolationType::create(['name' => 'كسر', 'sort' => 1])->id,
        'amount_fils' => 10_000, 'collection' => FineCollection::FromSecurity, 'status' => FineStatus::Active, 'created_by' => $this->em->id,
    ]);
    expect($shown()['الحالة'])->toBe('مخصوم منه '.money(10_000));

    $deposit->update(['refunded_at' => now()]);
    expect($shown()['الحالة'])->toBe('مُرجَع');

    $deposit->update(['cancelled_at' => now()]);   // its entry was cancelled (A-53): no deposit any more
    expect(ctrSays(ctrSheet($b), '[data-part=security]'))->toBe('التأمين لا يوجد تأمين.');
});

it('US-052 an element added with no details reads «✓»; one disabled since stays only on the booking that holds it', function () {
    $cake = ContractElement::create(['name' => 'كيك', 'sort' => 1]);
    $old = ContractElement::create(['name' => 'ألعاب نارية', 'sort' => 2]);
    $b = ctrBooking();
    $b->contractElements()->createMany([['element_id' => $cake->id, 'value' => null, 'sort' => 1], ['element_id' => $old->id, 'value' => 'عند الدخول', 'sort' => 2]]);
    $old->update(['is_active' => false]);

    expect(ctrRows(ctrSheet($b), 'elements'))->toBe([['كيك', '✓'], ['ألعاب نارية', 'عند الدخول']])
        ->and(ctrRows(ctrSheet(ctrBooking()), 'elements'))->toBe([['كيك', 'لا ينطبق']]);
});

it('US-052 the lines keep their order, with a package\'s contents under it, the kosha\'s choices and the delivery date', function () {
    $b = ctrBooking();
    $kosha = ctrLine($b, LineType::Kosha, 'كوشة الياسمين', ['kosha_options' => 'الثيمة: زفاف، الألوان: أبيض، ذهبي']);
    $package = ctrLine($b, LineType::Package, 'باقة الخطبة');
    ctrLine($b, LineType::InventoryItem, 'كراسي ذهبية', ['qty' => 120]);
    ctrLine($b, LineType::Service, 'تنسيق الطاولات', ['parent_line_id' => $package->id, 'unit_price_fils' => 0]);
    ctrLine($b, LineType::Product, 'علب ضيافة', ['qty' => 80, 'delivery_due_at' => '2027-01-08 00:00:00']);
    ctrLine($b, LineType::Product, 'شموع', ['qty' => 3]);
    ctrLine($b, LineType::Service, 'خدمة محذوفة')->delete();

    expect(ctrRows(ctrSheet($b), 'lines'))->toBe([
        ['كوشة الياسمين', '1', 'الثيمة: زفاف، الألوان: أبيض، ذهبي'],
        ['باقة الخطبة', '1', 'باقة'],
        ['↳ تنسيق الطاولات', '1', 'ضمن الباقة'],
        ['كراسي ذهبية', '120', '—'],
        ['علب ضيافة', '80', 'حسب الطلب، التسليم 08/01/2027'],
        ['شموع', '3', '—'],
    ])->and($kosha->exists)->toBeTrue()
        ->and(ctrRows(ctrSheet(ctrBooking()), 'lines'))->toBe([['لا توجد بنود.']]);
});

it('US-052 the amounts and payments: pending ones are marked, cancelled ones left out, and the total is the final price', function () {
    $b = ctrBooking(['final_price_fils' => 850_000]);
    $pay = fn (int $fils, string $at, PaymentKind $kind, PaymentMethod $method) => BookingPayment::factory()->kind($kind)->method($method)
        ->create(['booking_id' => $b->id, 'amount_fils' => $fils, 'paid_at' => CarbonImmutable::parse($at, 'Asia/Amman')]);
    $pay(150_500, '2026-12-22 18:00', PaymentKind::Payment, PaymentMethod::Cliq);
    $confirmed = $pay(200_000, '2026-12-20 10:00', PaymentKind::Deposit, PaymentMethod::Cash);
    $cancelled = $pay(77_000, '2026-12-21 10:00', PaymentKind::Payment, PaymentMethod::Bank);
    RevenueEntries::confirm($confirmed->transaction_id, $this->em);
    RevenueEntries::cancel($cancelled->transaction_id, 'سُجلت بالخطأ', $this->em);

    $sheet = ctrSheet($b);
    expect(ctrRows($sheet, 'payments'))->toBe([
        ['20/12/2026', 'عربون', 'نقداً', '200 د.أ'],
        ['22/12/2026', 'دفعة (بانتظار التأكيد)', 'كليك', '150.500 د.أ'],
    ])
        ->and(ctrSays($sheet, '[data-price]'))->toBe('850 د.أ')->and(ctrSays($sheet, '[data-due]'))->toBe('850 د.أ')
        ->and(ctrSays($sheet, '[data-paid]'))->toBe('350.500 د.أ')->and(ctrSays($sheet, '[data-remaining]'))->toBe('499.500 د.أ')
        ->and(ctrRows(ctrSheet(ctrBooking()), 'payments'))->toBe([['لا توجد دفعات.']]);
});

/* ---------- «شروط التعامل» (team decision 2) and W-701 ---------- */

it('US-052 a confirmed booking prints the terms of the day it was confirmed; a draft prints the terms saved now', function () {
    Settings::put('terms_cancellation', '<p>الشروط <b>الأولى</b></p>');
    $draft = ctrBooking(['status' => BookingStatus::Draft]);
    $confirmed = ctrBooking(['status' => BookingStatus::Draft]);
    PaymentRecorder::record($confirmed->id, [
        'amount' => 100_000, 'method' => PaymentMethod::Cash, 'branch_id' => $this->souq->id, 'paid_at' => now(),
        'received_by' => $this->em->id, 'reference_no' => null, 'note' => null,
    ], $this->em);   // the first payment confirms a draft (BKG-10)
    Settings::put('terms_cancellation', '<p>الشروط الجديدة</p>');
    Settings::put('footer_note', 'شكراً لثقتكم');

    expect($confirmed->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and(ctrSays(ctrSheet($confirmed), '[data-terms]'))->toEndWith('شروط التعامل الإلغاء: الشروط الأولى')
        ->and(ctrSheet($confirmed)->querySelector('[data-term] p b')?->textContent)->toBe('الأولى')
        ->and(ctrSays(ctrSheet($draft), '[data-terms]'))->toEndWith('شروط التعامل الإلغاء: الشروط الجديدة شكراً لثقتكم');
});

it('US-052 an imported booking keeps the terms too, and keeping them is not an edit of the booking', function () {
    Settings::put('terms_deposit', '<p>العربون لا يُسترد</p>');
    $b = ctrBooking(['is_imported' => true]);
    [$version, $lines] = [$b->fresh()->version, AuditLog::count()];
    ConfirmationEffects::apply($b, $this->em);
    Settings::put('terms_deposit', '<p>نص آخر</p>');

    expect(ctrSays(ctrSheet($b), '[data-term=terms_deposit]'))->toBe('العربون: العربون لا يُسترد')
        ->and($b->fresh()->contract_terms_snapshot_at->toDateString())->toBe('2026-12-25')
        ->and($b->fresh()->version)->toBe($version)
        ->and($b->isDirty())->toBeFalse()
        ->and(AuditLog::count())->toBe($lines);
});

it('US-052 a booking confirmed before any term was written prints the terms saved now', function () {
    Settings::put('footer_note', 'ملاحظة قديمة');
    $b = ctrBooking();
    ContractTerms::keep($b);
    Settings::put('terms_security', '<p>يُعاد التأمين خلال أسبوع</p>');

    expect(ctrSays(ctrSheet($b), '[data-term=terms_security]'))->toBe('التأمين: يُعاد التأمين خلال أسبوع');
});

it('US-052 with no terms W-701 shows above the preview and is not printed; the title of the part stays', function () {
    $b = ctrBooking();
    Settings::put('footer_note', 'شكراً لثقتكم');   // the footer note is not a term
    $this->actingAs($this->em)->get(route('doc01', $b->id))->assertSeeInOrder(['data-pdf', msg('W-701'), '<iframe'], false);
    $sheet = ctrSheet($b);
    expect(ctrText($sheet))->toContain('شروط التعامل')->not->toContain('لم تُضف شروط التعامل');

    Settings::put('terms_fines', '<p>التأخير عليه غرامة</p>');
    $this->get(route('doc01', $b->id))->assertDontSee(msg('W-701'));
    expect(msg('W-701'))->toBe('لم تُضف شروط التعامل بعد من الإعدادات.');
});

/* ---------- «تنزيل PDF» and «طباعة» ---------- */

it('US-052 «تنزيل PDF» downloads {رقم الحجز}-عقد.pdf on A4, says S-003 and writes «تنزيل العقد» on the booking', function () {
    $b = ctrBooking();
    $name = $b->number.'-عقد.pdf';

    $lw = Livewire::actingAs($this->em)->test(ContractPage::class, ['booking' => $b->id])->call('printPdf')
        ->assertFileDownloaded($name, contentType: 'application/pdf')
        ->assertDispatched('dania-toast', text: msg('S-003'));
    $pages = (new Parser)->parseContent(base64_decode(data_get($lw->effects, 'download.content')))->getPages();
    expect($pages[0]->getDetails()['MediaBox'])->toEqualWithDelta([0, 0, 595, 842], 1.5);

    $line = AuditLog::where('action', 'download_contract')->sole();
    expect($line->entity_type)->toBe(Booking::class)->and($line->entity_id)->toBe($b->id)->and($line->user_id)->toBe($this->em->id)
        ->and($line->changes)->toEqual([['field' => '—', 'from' => '—', 'to' => $name]])
        ->and(__('audit.actions.download_contract'))->toBe('تنزيل العقد');
});

it('US-052 «طباعة» writes «طباعة العقد» with the booking number', function () {
    $b = ctrBooking();
    Livewire::actingAs($this->em)->test(ContractPage::class, ['booking' => $b->id])->call('logPrint');

    $line = AuditLog::where('action', 'print_contract')->sole();
    expect($line->entity_id)->toBe($b->id)->and($line->user_id)->toBe($this->em->id)
        ->and($line->changes)->toEqual([['field' => '—', 'from' => '—', 'to' => $b->number]])
        ->and(__('audit.actions.print_contract'))->toBe('طباعة العقد');
});

it('US-052 a file that cannot be made says E-701, with no download and no audit line', function () {
    config(['services.chrome.path' => base_path('artisan')]);   // not a browser

    Livewire::actingAs($this->em)->test(ContractPage::class, ['booking' => ctrBooking()->id])->call('printPdf')
        ->assertNoFileDownloaded()
        ->assertDispatched('dania-toast', text: msg('E-701'), kind: 'e');
    expect(AuditLog::where('action', 'download_contract')->count())->toBe(0);
});

/* ---------- who opens it, and from where ---------- */

it('US-052 the contract opens for every type and status', function (BookingType $type) {
    foreach (BookingStatus::cases() as $status) {
        $b = Booking::factory()->create(['type' => $type, 'status' => $status, 'branch_id' => $this->souq->id]);
        expect(ctrSays(ctrSheet($b), '[data-number]'))->toBe($b->number);
    }
})->with(BookingType::cases());

it('US-052 «طباعة العقد» in BKG-07 and in the «⋮» of BKG-01 opens the contract', function () {
    $event = ctrBooking();
    $henna = Booking::factory()->henna()->create(['branch_id' => $this->souq->id]);

    foreach ([[$event, 'data-more-item="contract"'], [$henna, 'data-act="contract"']] as [$b, $button]) {
        Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])->assertSeeHtml($button)->assertSeeHtml('href="'.route('doc01', $b->id).'"');
    }
    Livewire::actingAs($this->em)->test(BookingsPage::class)->call('setQuick', 'all')
        ->assertSeeHtml('data-contract href="'.route('doc01', $event->id).'"');
    $this->get(route('doc01', $event->id))->assertDontSee('قيد البناء');
});

it('US-052 SA, AD and EM open the contract; WH and guests do not', function () {
    $b = ctrBooking();

    $this->get(route('doc01', $b->id))->assertRedirect(route('login'));
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('doc01', $b->id))->assertOk()->assertSeeHtml('data-print')->assertSeeHtml('data-pdf');
    }

    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh)->get(route('doc01', $b->id))->assertForbidden()->assertDontSee('سلمى أحمد');
    Livewire::actingAs($wh)->test(ContractPage::class, ['booking' => $b->id])->assertForbidden();
});

it('US-052 the role is checked again on every button', function () {
    $b = ctrBooking();

    foreach (['printPdf', 'printShare', 'logPrint', 'printPreview'] as $button) {
        $page = Livewire::actingAs($this->em)->test(ContractPage::class, ['booking' => $b->id]);
        $this->actingAs(User::factory()->role(Role::WH)->create());
        $page->call($button)->assertForbidden();
    }
    expect(AuditLog::whereIn('action', ['print_contract', 'download_contract'])->count())->toBe(0);
});

it('US-052 a booking that does not exist or was deleted says E-904', function () {
    $b = ctrBooking(['status' => BookingStatus::Draft]);
    $b->delete();

    foreach ([$b->id, 999_999] as $id) {
        $this->actingAs($this->em)->get(route('doc01', $id))->assertSee(msg('E-904'))->assertDontSeeHtml('data-doc-page')->assertDontSee('سلمى أحمد');
        Livewire::actingAs($this->em)->test(ContractPage::class, ['booking' => $id])->call('printPdf')->assertNotFound();
    }
});
