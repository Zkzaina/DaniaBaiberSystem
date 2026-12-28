<?php

/*
 * US-077 · Print the daily organisation report (RPT-02, RPT-01, BKG-01 #18).
 * AC-1: three confirmed bookings tomorrow and a draft: three cards in time order.
 * AC-2: «إظهار المتبقي» off: the PDF holds no amount (and no «د.أ»); on: the remaining amount shows.
 * AC-3: «اليوم التالي» and «اليوم السابق» move the report one day.
 * AC-4: an employee opens RPT-01: the seven cards show, and the commission card opens COM-01.
 * AC-5: a warehouse keeper opens RPT-01 and RPT-02: no permission.
 * Also: cancelled and postponed-without-a-date bookings are left out; an employee starts on her own branch; the type
 * chips; the card's details, the preparation task and «معدّلة»; the date errors (E-001, E-005); the audit lines of a
 * print and a download; BKG-01 «تقرير اليوم» takes a one-day period filter.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Reports\DayReportPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\OrganizationCategory;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\Organisation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Smalot\PdfParser\Parser;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));

    $this->souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->mall = Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);
    $this->ad = User::factory()->role(Role::AD)->create(['is_active' => true, 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['is_active' => true]);
    $this->role = FreelancerRole::create(['name' => 'طبالة', 'sort' => 1, 'is_active' => true]);
});

/** A booking on the day (Y-m-d) from the given hour, at the Amman time, unless $over changes it. */
function reportBooking(string $day, string $from = '19:00', array $over = []): Booking
{
    $start = CarbonImmutable::parse($day.' '.$from, 'Asia/Amman');

    return Booking::factory()->create($over + [
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id,
        'venue' => 'قاعة النخيل', 'starts_at' => $start, 'ends_at' => $start->addHours(4),
        'event_date' => $start->toDateString(), 'final_price_fils' => 10_000_000, 'paid_fils' => 0,
    ]);
}

/** The RPT-02 page for a day (dd/mm/yyyy) and branch ('' = all). */
function reportPage(User $user, string $day = '27/12/2026', string $branch = '')
{
    return Livewire::actingAs($user)->test(DayReportPage::class)->set('date', $day)->set('branch', $branch);
}

/** The booking ids of the page's cards, in order. */
function reportIds($lw): array
{
    return collect($lw->viewData('report')['cards'])->pluck('bookingId')->all();
}

/** The text of a PDF, in the order the parser reads it. */
function reportPdfText(string $pdf): string
{
    return implode(' ', array_map(fn ($p) => $p->getText(), (new Parser)->parseContent($pdf)->getPages()));
}

/** The bytes of the file the last download sent. */
function reportDownloaded($lw): string
{
    return base64_decode(data_get($lw->effects, 'download.content'));
}

/** A member of the team, confirmed or not. */
function reportMember(Booking $b, string $name, bool $confirmed = false): BookingAssignment
{
    $f = Freelancer::factory()->create(['name' => $name]);

    return BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $f->id,
        'role_id' => test()->role->id, 'amount_fils' => 0,
        'confirmed_by' => $confirmed ? test()->ad->id : null, 'confirmed_at' => $confirmed ? now() : null,
    ]);
}

/* ---------- the day's cards ---------- */

it('US-077 AC-1 three confirmed bookings tomorrow and a draft: three cards, in time order', function () {
    $late = reportBooking('2026-12-27', '20:00');
    $early = reportBooking('2026-12-27', '17:00');
    $mid = reportBooking('2026-12-27', '19:00');
    reportBooking('2026-12-27', '18:00', ['status' => BookingStatus::Draft]);

    $lw = reportPage($this->ad, '27/12/2026');

    expect(reportIds($lw))->toBe([$early->id, $mid->id, $late->id])
        ->and(substr_count($lw->html(), 'data-day-card='))->toBe(3);
});

it('US-077 leaves out cancelled bookings and bookings postponed without a date', function () {
    reportBooking('2026-12-27', '19:00', ['status' => BookingStatus::Cancelled]);
    reportBooking('2026-12-27', '19:00', ['status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'starts_at' => null, 'ends_at' => null]);
    $kept = reportBooking('2026-12-27', '20:00');

    expect(reportIds(reportPage($this->ad, '27/12/2026')))->toBe([$kept->id]);
});

it('US-077 an employee starts on her own branch, an AD on all branches', function () {
    $souqB = reportBooking('2026-12-27', '19:00');
    $mallB = reportBooking('2026-12-27', '20:00', ['branch_id' => $this->mall->id]);

    $em = Livewire::actingAs($this->em)->test(DayReportPage::class)->set('date', '27/12/2026');
    $ad = Livewire::actingAs($this->ad)->test(DayReportPage::class)->set('date', '27/12/2026');

    expect(reportIds($em))->toBe([$souqB->id])
        ->and(reportIds($ad))->toBe([$souqB->id, $mallB->id]);
});

it('US-077 the type chips keep only the chosen types', function () {
    reportBooking('2026-12-27', '19:00');
    $henna = reportBooking('2026-12-27', '21:00', ['type' => BookingType::Henna, 'event_type_id' => null]);

    expect(reportIds(reportPage($this->ad, '27/12/2026')->set('types', ['henna'])))->toBe([$henna->id]);
});

it('US-077 a card shows its lines, team, arrangements, task and notes, and no price', function () {
    $b = reportBooking('2026-12-27', '19:00', ['map_url' => 'https://maps.example/nakhil', 'notes' => 'ملاحظة تجريبية']);

    BookingItem::factory()->ofType(LineType::Kosha)->create([
        'booking_id' => $b->id, 'name_snapshot' => 'كوشة الورد', 'kosha_options' => 'الثيمة: زفاف', 'unit_price_fils' => 0,
    ]);
    BookingItem::factory()->ofType(LineType::Product)->create([
        'booking_id' => $b->id, 'name_snapshot' => 'تورتة', 'qty' => 2, 'delivery_due_at' => CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Amman'),
    ]);
    $supplier = Supplier::factory()->create(['name' => 'مورد الزهور']);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'name_snapshot' => 'باقة ورد', 'supplier_id' => $supplier->id, 'supplier_confirmed_at' => null]);

    reportMember($b, 'سارة تجريبية', confirmed: true);
    reportMember($b, 'ليلى تجريبية');

    $category = OrganizationCategory::create(['name' => 'المطلوب', 'auto_fill' => null, 'sort' => 2, 'is_active' => true]);
    Organisation::save($b, null, [['category_id' => $category->id, 'value' => 'عازفة']], 0, $this->ad);

    WarehouseTask::create([
        'number' => 'T-9001', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Prep,
        'status' => WarehouseTaskStatus::New, 'is_modified' => true, 'due_at' => CarbonImmutable::parse('2026-12-26 10:00', 'Asia/Amman'),
    ]);

    $lw = reportPage($this->ad, '27/12/2026');
    $html = $lw->set('showPrint', true)->viewData('sheet');

    expect($html)->toContain('كوشة الورد (الثيمة: زفاف)')
        ->toContain('تورتة × 2 (تسليم 28/12/2026)')
        ->toContain('باقة ورد × 1')
        ->toContain('مورد الزهور')
        ->toContain('غير مؤكد')
        ->toContain('سارة تجريبية')
        ->toContain('ليلى تجريبية')
        ->toContain('المطلوب')
        ->toContain('عازفة')
        ->toContain(WarehouseTaskStatus::New->label().' · معدّلة')
        ->toContain('ملاحظة تجريبية')
        ->toContain('قاعة النخيل')
        ->toContain('https://maps.example/nakhil')
        ->not->toContain('د.أ')
        ->not->toContain('10,000');
});

/* ---------- AC-2 and AC-3 ---------- */

it('US-077 AC-2 «إظهار المتبقي» off: the PDF holds no amount; on: the remaining amount shows', function () {
    reportBooking('2026-12-27', '19:00');   // final price 10,000.000 د.أ, nothing paid

    $lw = reportPage($this->ad, '27/12/2026')->call('printPdf')
        ->assertFileDownloaded('تنظيم-2026-12-27.pdf', contentType: 'application/pdf');
    $text = reportPdfText(reportDownloaded($lw));

    // an amount has a thousands comma («10,000»; whole dinars show without decimals); the PDF keeps the digits in order
    $amount = '/\d,\d{3}/u';

    expect(substr(reportDownloaded($lw), 0, 5))->toBe('%PDF-')
        ->and($text)->not->toMatch($amount)
        ->and($text)->not->toContain('د.أ')
        ->and($text)->not->toContain('أ.د');

    $on = reportPage($this->ad, '27/12/2026')->set('showRemaining', true)->call('printPdf');
    expect(reportPdfText(reportDownloaded($on)))->toContain('10,000')->toMatch($amount);
});

it('US-077 AC-3 «اليوم التالي» and «اليوم السابق» move the report one day', function () {
    $lw = reportPage($this->ad, '26/12/2026');

    $lw->call('shift', 1)->assertSet('date', '27/12/2026')
        ->call('shift', -1)->call('shift', -1)->assertSet('date', '25/12/2026');
});

/* ---------- RPT-01 and the permissions ---------- */

it('US-077 AC-4 an employee opens RPT-01: the seven cards show, and the commission card opens COM-01', function () {
    $html = $this->actingAs($this->em)->get(route('rpt01'))->assertOk()->getContent();

    expect(substr_count($html, 'data-report="'))->toBe(7)
        ->and($html)->toContain('href="'.route('com01').'" data-report="COM-01"')
        ->and($html)->toContain('عمولتي');
});

it('US-077 AC-5 a warehouse keeper opens RPT-01 or RPT-02: no permission', function () {
    $this->actingAs($this->wh)->get(route('rpt01'))->assertForbidden();
    $this->actingAs($this->wh)->get(route('rpt02'))->assertForbidden();
});

/* ---------- dates, audit and the link from BKG-01 ---------- */

it('US-077 the date is required and must be a date (E-001, E-005)', function () {
    reportPage($this->ad, '')->assertSee(msg('E-001'));
    reportPage($this->ad, '31/31/2026')->assertSee(msg('E-005'));
});

it('US-077 a print and a PDF write their audit lines', function () {
    reportBooking('2026-12-27', '19:00');

    reportPage($this->ad, '27/12/2026')->call('logPrint');
    expect(AuditLog::query()->where('action', 'print_day_report')->exists())->toBeTrue();

    reportPage($this->ad, '27/12/2026')->call('printPdf');
    expect(AuditLog::query()->where('action', 'download_day_report')->exists())->toBeTrue();
});

it('US-077 BKG-01 «تقرير اليوم» opens the day of a one-day period filter, else today', function () {
    $lw = Livewire::actingAs($this->ad)->test(BookingsPage::class);

    $lw->assertSeeHtml('href="'.route('rpt02', ['date' => '2026-12-24']).'"');

    // the period is set the way a user sets it: the draft, then «تطبيق»
    $lw->set('draft.period.from', '27/12/2026')->set('draft.period.to', '27/12/2026')->call('applyFilters')
        ->assertSeeHtml('href="'.route('rpt02', ['date' => '2026-12-27']).'"');

    $lw->set('draft.period.from', '26/12/2026')->set('draft.period.to', '27/12/2026')->call('applyFilters')
        ->assertSeeHtml('href="'.route('rpt02', ['date' => '2026-12-24']).'"');
});
