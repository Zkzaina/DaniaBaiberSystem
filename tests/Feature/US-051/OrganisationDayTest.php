<?php

/*
 * US-051 · Issue the daily organisation sheet (ORG-02, BKG-01 #2).
 * AC-1: three confirmed parties tomorrow, two with «المطلوب»: the column shows and the third cell reads «لا ينطبق».
 * AC-2: «الزفة» is used by no party that day: its column is not shown.
 * AC-3: Sara is in red in two parties: her name shows once under «أحمر» in «لباس الفرقة», and she counts once.
 * AC-4: a draft on the same day is not in the sheet.
 * AC-5: a graduation party with no customer shows «تخرج» in «الحفلة».
 * Also: cancelled and postponed-without-a-date bookings are left out; the branch filter; the order and the position
 * «رقم الحفلة»; an event ending after midnight stays on its start day; the driver is shown under «المواصلات» only;
 * nobody shows «بدون فري لانسر»; no amounts or phone numbers; the empty day; E-001 and E-005; WH is refused; the audit
 * line of a print; ORG-01 comes back to this sheet.
 */

use App\Enums\AutoFill;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Livewire\Organisation\OrganisationReportPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingOrganization;
use App\Models\Branch;
use App\Models\CostumeColor;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\OrganizationCategory;
use App\Models\User;
use App\Support\Money;
use App\Support\Organisation;
use App\Support\Printing\Printer;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));

    $this->souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->mall = Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);
    $this->ad = User::factory()->role(Role::AD)->create(['is_active' => true, 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['is_active' => true]);

    $this->venue = OrganizationCategory::create(['name' => 'المكان', 'auto_fill' => AutoFill::Venue, 'sort' => 1, 'is_active' => true]);
    $this->needs = OrganizationCategory::create(['name' => 'المطلوب', 'auto_fill' => null, 'sort' => 2, 'is_active' => true]);
    $this->dance = OrganizationCategory::create(['name' => 'الزفة', 'auto_fill' => null, 'sort' => 3, 'is_active' => true]);

    $this->red = CostumeColor::create(['name' => 'أحمر', 'color' => '#c0392b', 'sort' => 1, 'is_active' => true]);
    $this->role = FreelancerRole::create(['name' => 'طبالة', 'sort' => 1, 'is_active' => true]);
});

/** A confirmed event on the day (Y-m-d) from the given hour, at the Amman time, unless $over changes it. */
function dayBooking(string $day, string $from = '19:00', array $over = []): Booking
{
    $start = CarbonImmutable::parse($day.' '.$from, 'Asia/Amman');

    return Booking::factory()->create($over + [
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id,
        'venue' => 'قاعة النخيل', 'starts_at' => $start, 'ends_at' => $start->addHours(4),
        'event_date' => $start->toDateString(), 'final_price_fils' => 10_000_000, 'paid_fils' => 0,
    ]);
}

/** The arrangement lines of a booking, saved as ORG-01 saves them. */
function saveLines(Booking $b, array $values): void
{
    $lines = [];
    foreach ($values as $categoryId => $value) {
        $lines[] = ['category_id' => $categoryId, 'value' => $value];
    }
    Organisation::save($b, null, $lines, 0, test()->ad);
}

/** A freelancer in a booking's team, in a costume colour when given. */
function member(Booking $b, string|Freelancer $who, ?CostumeColor $colour = null): BookingAssignment
{
    $f = $who instanceof Freelancer ? $who : Freelancer::factory()->create(['name' => $who]);

    return BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $f->id,
        'role_id' => test()->role->id, 'amount_fils' => 0, 'costume_color_id' => $colour?->id,
    ]);
}

/** The ORG-02 page for a day (dd/mm/yyyy) and branch ('' = all). */
function sheet(User $user, string $day = '26/12/2026', string $branch = '')
{
    return Livewire::actingAs($user)->test(OrganisationReportPage::class)->set('date', $day)->set('branch', $branch);
}

/** The table and the dress block of a page's html, as text between two markers. */
function between(string $html, string $from, string $to): string
{
    $start = strpos($html, $from);
    $end = strpos($html, $to, $start === false ? 0 : $start);

    return $start === false || $end === false ? '' : substr($html, $start, $end - $start);
}

it('US-051 AC-1 three confirmed parties tomorrow: «المطلوب» shows, and the party without it reads «لا ينطبق»', function () {
    $one = dayBooking('2026-12-26', '17:00');
    $two = dayBooking('2026-12-26', '18:00');
    $three = dayBooking('2026-12-26', '19:00');
    saveLines($one, [$this->needs->id => 'سارة']);
    saveLines($two, [$this->needs->id => 'ليلى']);
    saveLines($three, [$this->venue->id => 'قاعة الورد']);

    $page = sheet($this->em);

    $page->assertSeeHtml('<th>المطلوب</th>')
        ->assertSee('سارة')->assertSee('ليلى')->assertSee('قاعة الورد');
    $rows = explode('data-party=', between($page->html(), '<tbody>', '</tbody>'));
    expect($rows)->toHaveCount(4)
        ->and($rows[3])->toContain('لا ينطبق');
});

it('US-051 AC-2 «الزفة» used by no party that day: its column is not shown', function () {
    $b = dayBooking('2026-12-26');
    saveLines($b, [$this->needs->id => 'سارة']);

    sheet($this->em)->assertSeeHtml('<th>المطلوب</th>')->assertDontSeeHtml('<th>الزفة</th>');
});

it('US-051 AC-2 a category is shown once a party of the day has a value for it', function () {
    $b = dayBooking('2026-12-26');
    saveLines($b, [$this->dance->id => 'فرقة الزفة']);

    sheet($this->em)->assertSeeHtml('<th>الزفة</th>');
});

it('US-051 AC-3 Sara in red in two parties: her name shows once under «أحمر» and she counts once', function () {
    $one = dayBooking('2026-12-26', '17:00');
    $two = dayBooking('2026-12-26', '19:00');
    $sara = Freelancer::factory()->create(['name' => 'سارة الفرقة']);
    member($one, $sara, $this->red);
    member($one, 'ليلى الفرقة');
    member($two, $sara, $this->red);

    $html = sheet($this->em)->html();

    $dress = between($html, 'data-dress', 'data-participants');
    expect(substr_count($dress, 'سارة الفرقة'))->toBe(1)
        ->and($dress)->toContain('أحمر:')
        ->and($html)->toContain('المشاركون اليوم: 2');
});

it('US-051 AC-4 a draft on the same day is not in the sheet', function () {
    $draft = dayBooking('2026-12-26', '19:00', ['status' => BookingStatus::Draft, 'venue' => 'قاعة المسودة']);
    $real = dayBooking('2026-12-26', '20:00', ['venue' => 'قاعة الحقيقية']);

    $page = sheet($this->em);

    $page->assertDontSee('قاعة المسودة')->assertSee($real->number);
    $page->assertDontSee($draft->number);
});

it('US-051 AC-5 a graduation party with no customer shows «تخرج» in «الحفلة»', function () {
    $graduation = EventType::create(['name' => 'تخرج', 'sort' => 1, 'is_active' => true]);
    $b = dayBooking('2026-12-26', '19:00', ['customer_id' => null, 'event_type_id' => $graduation->id]);

    $html = sheet($this->em)->html();

    expect(between($html, 'data-party="'.$b->id.'"', '</tr>'))->toContain('تخرج');
});

it('US-051 a cancelled booking and a booking postponed without a date are left out', function () {
    dayBooking('2026-12-26', '17:00', ['status' => BookingStatus::Cancelled, 'venue' => 'قاعة الملغاة']);
    dayBooking('2026-12-26', '18:00', [
        'status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'venue' => 'قاعة المؤجلة', 'starts_at' => null, 'ends_at' => null,
    ]);
    $kept = dayBooking('2026-12-26', '20:00', ['venue' => 'قاعة المؤكدة']);

    $page = sheet($this->em);

    $page->assertDontSee('قاعة الملغاة')->assertDontSee('قاعة المؤجلة')->assertSee('قاعة المؤكدة');
});

it('US-051 a completed event of the day is in the sheet', function () {
    $b = dayBooking('2026-12-26', '19:00', ['status' => BookingStatus::Completed, 'venue' => 'قاعة المنتهية']);

    sheet($this->em)->assertSee('قاعة المنتهية');
});

it('US-051 the branch filter keeps the parties of that branch only', function () {
    dayBooking('2026-12-26', '19:00', ['branch_id' => $this->mall->id, 'venue' => 'قاعة المول']);
    dayBooking('2026-12-26', '20:00', ['venue' => 'قاعة السوق']);

    sheet($this->em, '26/12/2026', (string) $this->mall->id)->assertSee('قاعة المول')->assertDontSee('قاعة السوق');
    sheet($this->em, '26/12/2026', '')->assertSee('قاعة المول')->assertSee('قاعة السوق');
});

it('US-051 the sheet is ordered by start time, and «رقم الحفلة» is the position in that order', function () {
    $late = dayBooking('2026-12-26', '20:00', ['venue' => 'قاعة متأخرة']);
    $early = dayBooking('2026-12-26', '17:00', ['venue' => 'قاعة مبكرة']);

    $html = sheet($this->em)->html();

    $rows = explode('data-party=', between($html, '<tbody>', '</tbody>'));
    expect($rows)->toHaveCount(3)
        ->and($rows[1])->toContain('قاعة مبكرة')
        ->and($rows[2])->toContain('قاعة متأخرة');
});

it('US-051 an event ending after midnight stays on the day it starts', function () {
    $after = dayBooking('2026-12-26', '23:00', ['venue' => 'قاعة بعد منتصف الليل']);
    $after->update(['ends_at' => CarbonImmutable::parse('2026-12-27 02:00', 'Asia/Amman')]);

    sheet($this->em, '26/12/2026')->assertSee('قاعة بعد منتصف الليل');
    sheet($this->em, '27/12/2026')->assertDontSee('قاعة بعد منتصف الليل');
});

it('US-051 the driver is shown under «المواصلات» only and is not counted as a participant', function () {
    $b = dayBooking('2026-12-26', '19:00');
    $driver = member($b, 'سعيد السائق');
    member($b, 'ليلى الفرقة');
    $b->update(['transport_type' => TransportType::Driver, 'driver_assignment_id' => $driver->id]);

    $html = sheet($this->em)->html();

    $row = between($html, 'data-party="'.$b->id.'"', '</tr>');
    expect($row)->toContain('سعيد السائق')
        ->and($row)->toContain('ليلى الفرقة')
        ->and($html)->toContain('المشاركون اليوم: 1');
});

it('US-051 a party with nobody in its team shows «بدون فري لانسر»', function () {
    $b = dayBooking('2026-12-26', '19:00');

    $row = between(sheet($this->em)->html(), 'data-party="'.$b->id.'"', '</tr>');
    expect($row)->toContain('بدون فري لانسر')->and($row)->toContain('لا ينطبق');
});

it('US-051 nothing shows an amount or a phone number', function () {
    dayBooking('2026-12-26', '19:00', ['final_price_fils' => 7_654_000, 'customer_id' => Customer::factory()->create(['phone' => '962791234567'])->id]);

    $html = sheet($this->em)->html();

    expect($html)->not->toContain(Money::format(7_654_000))->not->toContain('962791234567');
});

it('US-051 a day with no parties: the message shows, and the print buttons are disabled', function () {
    sheet($this->em, '27/12/2026')
        ->assertSee('لا توجد حفلات مؤكدة في هذا اليوم.')
        ->assertSeeHtml('data-print disabled');
});

it('US-051 an empty date shows E-001 and a wrong one shows E-005', function () {
    sheet($this->em, '')->assertSee(msg('E-001'));
    sheet($this->em, '31/02/2026')->assertSee(msg('E-005'));
});

it('US-051 «‹» and «›» move the day', function () {
    dayBooking('2026-12-27', '19:00', ['venue' => 'قاعة الغد']);

    sheet($this->em, '26/12/2026')->call('shift', 1)->assertSet('date', '27/12/2026')->assertSee('قاعة الغد');
});

it('US-051 WH is refused on the route and on every request', function () {
    $this->actingAs($this->wh)->get(route('org02'))->assertForbidden();
    expect(fn () => (new OrganisationReportPage)->boot())->toThrow(HttpException::class);
});

it('US-051 the staff member and the manager open the sheet from the route', function () {
    $this->actingAs($this->em)->get(route('org02', ['date' => '2026-12-26']))->assertOk();
    $this->actingAs($this->ad)->get(route('org02', ['date' => '2026-12-26']))->assertOk();
});

it('US-051 printing writes «طباعة تقرير» with the date, and the preview holds the table and the head', function () {
    $b = dayBooking('2026-12-26', '19:00');
    saveLines($b, [$this->needs->id => 'سارة']);

    $component = sheet($this->em);
    $component->call('openPrint')->assertSet('printOpen', true);

    $preview = $component->instance()->printPreview();
    expect($preview['html'])->toContain('data-org-table')->toContain('تنظيمات يوم')->toContain('لباس الفرقة')
        ->and($preview['landscape'])->toBeTrue()
        ->and($preview['image'])->toBeTrue();

    $component->call('logPrint');
    $audit = AuditLog::query()->where('action', 'print_organisation')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and(json_encode($audit->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->toContain('26/12/2026');
});

it('US-051 the file names are «تنظيمات_{yyyy-mm-dd}» for PDF and PNG', function () {
    $doc = (new ReflectionMethod(OrganisationReportPage::class, 'printDocument'));
    $component = sheet($this->em);

    $printDocument = $doc->invoke($component->instance());
    expect($printDocument->filename)->toBe('تنظيمات_2026-12-26')
        ->and($printDocument->landscape)->toBeTrue()
        ->and($printDocument->image)->toBeTrue()
        ->and(app(Printer::class)->html($printDocument))->toContain('data-org-table');
});

it('US-051 a row opens ORG-01, which comes back to this day', function () {
    $b = dayBooking('2026-12-26', '19:00');

    $html = sheet($this->em)->html();

    expect($html)->toContain('data-href="'.e(route('org01', ['booking' => $b->id, 'back' => '/organisation?date=2026-12-26'])).'"');

    $this->actingAs($this->em)->get(route('org01', ['booking' => $b->id, 'back' => '/organisation?date=2026-12-26']))
        ->assertOk()
        ->assertSeeHtml('href="/organisation?date=2026-12-26"');
});

it('US-051 ORG-01 opened without a return path goes back to the booking', function () {
    $b = dayBooking('2026-12-26', '19:00');

    $this->actingAs($this->em)->get(route('org01', $b->id))
        ->assertOk()
        ->assertSeeHtml('href="'.route('bkg07', $b->id).'"');
});

it('US-051 ORG-01 refuses an outside return address and goes back to the booking', function () {
    $b = dayBooking('2026-12-26', '19:00');

    $this->actingAs($this->em)->get(route('org01', ['booking' => $b->id, 'back' => 'https://example.com/x']))
        ->assertOk()
        ->assertSeeHtml('href="'.route('bkg07', $b->id).'"');
});

it('US-051 the time shows the arrangement\'s own time, or the booking\'s when it was never saved', function () {
    $saved = dayBooking('2026-12-26', '17:00');
    saveLines($saved, [$this->needs->id => 'سارة']);
    BookingOrganization::query()->where('booking_id', $saved->id)->update(['time_text' => '5:00 م – 9:00 م']);
    $plain = dayBooking('2026-12-26', '20:00');

    $html = sheet($this->em)->html();

    expect($html)->toContain('5:00 م – 9:00 م')->toContain(Organisation::defaultTime($plain));
});
