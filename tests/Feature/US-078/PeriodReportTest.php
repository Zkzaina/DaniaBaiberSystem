<?php

/*
 * US-078 · Print the organisation report for a period (RPT-03, BKG-01 #19).
 * AC-1: a 7-day period with bookings on two days only: two day headings.
 * AC-2: drafts in the period are not included.
 * AC-3: each day has a heading (day name, date, number of bookings) and a table of the booking columns.
 * AC-4: «تصدير إكسل» holds the same rows as the screen.
 * Also: cancelled and postponed-without-a-date bookings are left out; the defaults and the shortcuts; the follower, type
 * and branch filters; the messages E-001, E-005, E-016, E-760, E-019 and E-020; the warehouse keeper is refused; the
 * audit lines of a print, a PDF and an export; BKG-01 «تقرير لفترة» takes the period of its filter.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\LineType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Reports\PeriodReportPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\User;
use App\Support\Audit;
use App\Support\Reports\PeriodReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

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

/** An event booking on the day (Y-m-d) from the given hour (Amman time), unless $over changes it. */
function periodBooking(string $day, string $from = '19:00', array $over = []): Booking
{
    $start = CarbonImmutable::parse($day.' '.$from, 'Asia/Amman');

    return Booking::factory()->create($over + [
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id,
        'venue' => 'قاعة النخيل', 'starts_at' => $start, 'ends_at' => $start->addHours(4),
        'event_date' => $start->toDateString(), 'final_price_fils' => 10_000_000, 'paid_fils' => 0,
    ]);
}

/** A member of the team, confirmed or not. */
function periodMember(Booking $b, string $name, bool $confirmed = false): BookingAssignment
{
    $f = Freelancer::factory()->create(['name' => $name]);

    return BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $f->id,
        'role_id' => test()->role->id, 'amount_fils' => 0,
        'confirmation_status' => $confirmed ? ConfirmationStatus::Confirmed : ConfirmationStatus::Unconfirmed,
        'confirmed_by' => $confirmed ? test()->ad->id : null, 'confirmed_at' => $confirmed ? now() : null,
    ]);
}

/** The RPT-03 page for a period (dd/mm/yyyy) and a branch ('' = all). */
function periodPage(User $user, string $from = '27/12/2026', string $to = '02/01/2027', string $branch = '')
{
    return Livewire::actingAs($user)->test(PeriodReportPage::class)->set('from', $from)->set('to', $to)->set('branch', $branch);
}

/** The days shown on the page, in order (one data-day heading each). */
function periodDays($lw): array
{
    preg_match_all('/data-day="(\d{4}-\d{2}-\d{2})"/', $lw->html(), $m);

    return $m[1];
}

/** The Excel file's XML (the sheet and the shared strings, if any), read from the file the export returned. */
function periodXlsx($lw): string
{
    $bytes = base64_decode(data_get($lw->effects, 'download.content'));
    $path = tempnam(sys_get_temp_dir(), 'us078-xlsx');
    file_put_contents($path, $bytes);

    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $strings = (string) $zip->getFromName('xl/sharedStrings.xml');
    $zip->close();
    unlink($path);

    return $sheet.$strings;
}

/* ---------- AC-1 to AC-4 ---------- */

it('US-078 AC-1 a 7-day period with bookings on two days only: two day headings', function () {
    periodBooking('2026-12-27');
    periodBooking('2026-12-27', '21:00');
    periodBooking('2026-12-30');

    expect(periodDays(periodPage($this->ad)))->toBe(['2026-12-27', '2026-12-30']);
});

it('US-078 AC-2 a draft in the period is not included', function () {
    periodBooking('2026-12-28', '19:00', ['status' => BookingStatus::Draft]);
    periodBooking('2026-12-29');

    $lw = periodPage($this->ad);
    expect(periodDays($lw))->toBe(['2026-12-29'])
        ->and($lw->viewData('report')['total'])->toBe(1);
});

it('US-078 cancelled and postponed-without-a-date bookings are left out', function () {
    periodBooking('2026-12-28', '19:00', ['status' => BookingStatus::Cancelled]);
    periodBooking('2026-12-28', '20:00', ['status' => BookingStatus::Postponed, 'postponed_without_date' => true]);
    periodBooking('2026-12-29');

    expect(periodDays(periodPage($this->ad)))->toBe(['2026-12-29']);
});

it('US-078 AC-3 a day has its heading (day, date, count) and the table of the booking columns', function () {
    $customer = Customer::factory()->create(['name' => 'غيده الفناطسة']);
    $b = periodBooking('2026-12-27', '19:00', ['customer_id' => $customer->id]);
    BookingItem::factory()->ofType(LineType::Kosha)->create([
        'booking_id' => $b->id, 'name_snapshot' => 'كوشة الورد', 'unit_price_fils' => 0,
    ]);
    periodMember($b, 'سارة تجريبية', confirmed: true);
    periodMember($b, 'ليلى تجريبية');

    $html = periodPage($this->ad)->html();

    expect($html)->toContain('الأحد 27/12/2026')
        ->toContain('· 1 حجوزات')
        ->toContain('>الوقت<')->toContain('>رقم الحجز<')->toContain('>النوع<')->toContain('>العميل<')
        ->toContain('>المكان<')->toContain('>الفرع<')->toContain('>الكوشة أو الباقة<')->toContain('>الحالة<')
        ->toContain('7:00 م')
        ->toContain($b->number)
        ->toContain('غيده الفناطسة')
        ->toContain('قاعة النخيل')
        ->toContain('فرع السوق')
        ->toContain('كوشة الورد')
        ->toContain('>2/1<')
        ->toContain('مؤكد');
});

it('US-078 AC-4 «تصدير إكسل» holds the same rows as the screen', function () {
    periodBooking('2026-12-27', '19:00', ['venue' => 'قاعة الزهور']);
    periodBooking('2026-12-30', '20:00');

    $lw = periodPage($this->ad);
    $screenRows = PeriodReport::exportRows($lw->viewData('report'));
    expect($screenRows)->toHaveCount(2);

    $lw->call('export');
    $xml = periodXlsx($lw);

    // one header row and one row per booking, with the same venue and header names as the screen
    expect(substr_count($xml, '<row '))->toBe(1 + count($screenRows))
        ->and($xml)->toContain('قاعة الزهور')
        ->and($xml)->toContain(PeriodReport::HEADER[2]);
});

/* ---------- the period, the defaults and the shortcuts ---------- */

it('US-078 the period defaults to today and the six days after it', function () {
    Livewire::actingAs($this->ad)->test(PeriodReportPage::class)
        ->assertSet('from', '24/12/2026')
        ->assertSet('to', '30/12/2026');
});

it('US-078 the shortcuts fill «من» and «إلى»: this week (Saturday to Friday), this month, next month', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-30 10:00', 'Asia/Amman'));   // a Wednesday

    $lw = Livewire::actingAs($this->ad)->test(PeriodReportPage::class);
    $lw->call('preset', 'week')->assertSet('from', '26/12/2026')->assertSet('to', '01/01/2027');
    $lw->call('preset', 'month')->assertSet('from', '01/12/2026')->assertSet('to', '31/12/2026');
    $lw->call('preset', 'next')->assertSet('from', '01/01/2027')->assertSet('to', '31/01/2027');
});

it('US-078 the period messages: E-001, E-005, E-016 and E-760', function () {
    $page = Livewire::actingAs($this->ad)->test(PeriodReportPage::class);

    $page->set('from', '')->assertSee(msg('E-001'));
    expect($page->instance()->getErrorBag()->first('from'))->toBe(msg('E-001'));

    $page->set('from', 'abc');
    expect($page->instance()->getErrorBag()->first('from'))->toBe(msg('E-005'));

    $page->set('from', '01/01/2026')->set('to', '31/12/2025');
    expect($page->instance()->getErrorBag()->first('to'))->toBe(msg('E-016'));

    $page->set('from', '01/01/2025')->set('to', '24/12/2026');
    expect($page->instance()->getErrorBag()->first('to'))->toBe(msg('E-760'));
});

it('US-078 an empty period says «لا توجد حجوزات في هذه الفترة.» and an export says E-019', function () {
    $lw = periodPage($this->ad);

    expect($lw->html())->toContain('لا توجد حجوزات في هذه الفترة.');

    $lw->call('export')->assertDispatched('dania-toast');
    expect(data_get($lw->effects, 'download'))->toBeNull();
});

it('US-078 an export above 10,000 rows is refused (E-020)', function () {
    expect(PeriodReport::exceedsExport(10_000))->toBeFalse()
        ->and(PeriodReport::exceedsExport(10_001))->toBeTrue();
});

/* ---------- the filters ---------- */

it('US-078 an employee starts on her own branch, an AD on all branches', function () {
    periodBooking('2026-12-27');
    periodBooking('2026-12-27', '21:00', ['branch_id' => $this->mall->id]);

    $em = Livewire::actingAs($this->em)->test(PeriodReportPage::class)->set('from', '27/12/2026')->set('to', '27/12/2026');
    expect($em->viewData('report')['total'])->toBe(1);

    $ad = Livewire::actingAs($this->ad)->test(PeriodReportPage::class)->set('from', '27/12/2026')->set('to', '27/12/2026');
    expect($ad->viewData('report')['total'])->toBe(2);
});

it('US-078 the staff member responsible filters the bookings', function () {
    $sara = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->souq->id, 'name' => 'سارة']);
    periodBooking('2026-12-27', '19:00', ['responsible_user_id' => $sara->id]);
    periodBooking('2026-12-27', '21:00', ['responsible_user_id' => $this->ad->id]);

    $lw = periodPage($this->ad)->set('follower', (string) $sara->id);

    expect($lw->viewData('report')['total'])->toBe(1);
});

it('US-078 the type chips keep only the chosen types', function () {
    periodBooking('2026-12-27');
    periodBooking('2026-12-27', '12:00', ['type' => BookingType::Henna]);

    $lw = periodPage($this->ad)->set('types', [BookingType::Henna->value]);

    expect($lw->viewData('report')['total'])->toBe(1);
});

/* ---------- access, audit and the link from BKG-01 ---------- */

it('US-078 the warehouse keeper is refused RPT-03', function () {
    $this->actingAs($this->wh)->get(route('rpt03'))->assertForbidden();
});

it('US-078 a print, a PDF and an export write their audit lines', function () {
    periodBooking('2026-12-27');

    periodPage($this->ad)->call('logPrint');
    expect(AuditLog::query()->where('action', 'print_period_report')->exists())->toBeTrue();

    periodPage($this->ad)->call('printPdf');
    expect(AuditLog::query()->where('action', 'download_period_report')->exists())->toBeTrue();

    periodPage($this->ad)->call('export');
    expect(AuditLog::query()->where('action', Audit::EXPORT)->exists())->toBeTrue();
});

it('US-078 the PDF file is named تنظيم-{من}-{إلى}.pdf', function () {
    periodBooking('2026-12-27');

    periodPage($this->ad)->call('printPdf')
        ->assertFileDownloaded('تنظيم-2026-12-27-2027-01-02.pdf', contentType: 'application/pdf');
});

it('US-078 BKG-01 «تقرير لفترة» opens RPT-03 with the period of its filter, else the default period', function () {
    $lw = Livewire::actingAs($this->ad)->test(BookingsPage::class);
    $lw->assertSeeHtml('href="'.route('rpt03').'"');

    $url = route('rpt03', ['from' => '2026-12-27', 'to' => '2027-01-02']);
    $lw->set('draft.period.from', '27/12/2026')->set('draft.period.to', '02/01/2027')->call('applyFilters')
        ->assertSeeHtml('href="'.str_replace('&', '&amp;', $url).'"');
});
