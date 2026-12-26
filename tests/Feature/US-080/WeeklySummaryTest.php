<?php

/*
 * US-080 · RPT-05 «الملخص الأسبوعي والشهري» (from RPT-01).
 * AC-1: sales of 10,000 this month and 8,000 last month → the sales card shows 10,000 and «+25%».
 * AC-2: a week runs Saturday to Friday, and «السابق» and «التالي» move one week.
 * AC-3: an EM sees her own commission row only.
 * Also: WH is refused; the change is «—» when the previous period is zero (KPI-18); the upcoming card counts the 7 days
 * after the period and lists the first 10 (KPI-19); the rating is KPI-12; the export writes its sheets and an audit line;
 * an empty export says E-019.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Livewire\Reports\WeeklySummaryPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Payable;
use App\Models\Review;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\Reports\WeeklySummary;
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
    $this->em = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->souq->id, 'name' => 'سارة اختبار']);
    $this->emOther = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->souq->id, 'name' => 'منى اختبار']);
    $this->wh = User::factory()->role(Role::WH)->create(['is_active' => true]);
});

/** A confirmed event on a day of Amman time, with its final price (fils). */
function summaryBooking(Branch $branch, string $day, int $price, array $over = []): Booking
{
    $start = CarbonImmutable::parse($day.' 19:00', 'Asia/Amman');

    return Booking::factory()->create($over + [
        'type' => BookingType::Event, 'branch_id' => $branch->id, 'status' => BookingStatus::Confirmed,
        'starts_at' => $start, 'ends_at' => $start->addHours(3), 'event_date' => $start->toDateString(),
        'final_price_fils' => $price, 'paid_fils' => 0,
    ]);
}

/** One commission line of a staff member, written the way ConfirmationEffects writes it. */
function summaryCommission(User $user, string $month, CommissionKind $kind, int $amount, ?Booking $booking, string $day): Commission
{
    return Commission::create([
        'user_id' => $user->id, 'month' => $month, 'kind' => $kind, 'booking_id' => $booking?->id,
        'source_date' => $day, 'base_fils' => 1_000_000, 'rate' => 200, 'amount_fils' => $amount,
    ]);
}

/** The summary of the period through the screen, with the anchor and type given. */
function summaryPage(User $user, string $type, string $anchor)
{
    return Livewire::actingAs($user)->test(WeeklySummaryPage::class)
        ->set('type', $type)->set('anchor', $anchor);
}

it('US-080 AC-1 sales of 10,000 this month and 8,000 last month: the sales card shows 10,000 and «+25%»', function () {
    summaryBooking($this->souq, '2026-12-10', 10_000_000);
    summaryBooking($this->souq, '2026-11-10', 8_000_000);

    $html = summaryPage($this->ad, WeeklySummary::MONTH, '2026-12-24')->html();

    expect($html)->toContain('data-change="sales">+25%')
        ->and($html)->toContain(Money::format(10_000_000));
});

it('US-080 AC-1 the change is «—» when the previous period has no sales (KPI-18)', function () {
    summaryBooking($this->souq, '2026-12-10', 10_000_000);

    $html = summaryPage($this->ad, WeeklySummary::MONTH, '2026-12-24')->html();

    expect($html)->toContain('data-change="sales">— عن الفترة السابقة');
    expect(WeeklySummary::change(5, 0))->toBeNull()
        ->and(WeeklySummary::changeText(null))->toBe('—')
        ->and(WeeklySummary::changeText(-5))->toBe('−5%');
});

it('US-080 AC-2 a week runs Saturday to Friday: a Wednesday is in the week of the Saturday before it', function () {
    // 23 Dec 2026 is a Wednesday: its week is Saturday 19 to Friday 25
    $wed = WeeklySummary::periodOf(WeeklySummary::WEEK, CarbonImmutable::parse('2026-12-23', 'Asia/Amman'));
    expect($wed['from']->toDateString())->toBe('2026-12-19')
        ->and($wed['to']->toDateString())->toBe('2026-12-25');

    // a Saturday starts its own week; a Friday closes the week before it
    expect(WeeklySummary::periodOf(WeeklySummary::WEEK, CarbonImmutable::parse('2026-12-26', 'Asia/Amman'))['from']->toDateString())->toBe('2026-12-26')
        ->and(WeeklySummary::periodOf(WeeklySummary::WEEK, CarbonImmutable::parse('2026-12-25', 'Asia/Amman'))['from']->toDateString())->toBe('2026-12-19');
});

it('US-080 AC-2 «السابق» and «التالي» move the week by one week', function () {
    $page = summaryPage($this->ad, WeeklySummary::WEEK, '2026-12-23');

    $page->call('move', -1)->assertSet('anchor', '2026-12-16');
    $page->call('move', 1)->assertSet('anchor', '2026-12-23');
    $page->call('move', 1)->assertSet('anchor', '2026-12-30');

    $html = $page->html();
    expect($html)->toContain(AmmanTime::date(CarbonImmutable::parse('2026-12-26', 'Asia/Amman')));
});

it('US-080 AC-3 an EM sees her own commission row only; an AD sees every row', function () {
    $booking = summaryBooking($this->souq, '2026-12-10', 10_000_000);
    summaryCommission($this->em, '2026-12', CommissionKind::Commission, 200_000, $booking, '2026-12-10');
    summaryCommission($this->emOther, '2026-12', CommissionKind::Commission, 500_000, $booking, '2026-12-10');

    $emHtml = summaryPage($this->em, WeeklySummary::MONTH, '2026-12-24')->html();
    expect($emHtml)->toContain('سارة اختبار')
        ->and($emHtml)->not->toContain('منى اختبار');

    $adHtml = summaryPage($this->ad, WeeklySummary::MONTH, '2026-12-24')->html();
    expect($adHtml)->toContain('سارة اختبار')->and($adHtml)->toContain('منى اختبار');
});

it('US-080 AC-3 an EM with no commission yet still sees her own row, at zero', function () {
    summaryBooking($this->souq, '2026-12-10', 10_000_000);

    $html = summaryPage($this->em, WeeklySummary::MONTH, '2026-12-24')->html();

    expect($html)->toContain('سارة اختبار')->and($html)->not->toContain('منى اختبار');
});

it('US-080 the sheet of the week keeps the commission of the bookings confirmed in it and the henna of its days', function () {
    $booking = summaryBooking($this->souq, '2026-12-20', 10_000_000);
    summaryCommission($this->em, '2026-12', CommissionKind::Commission, 200_000, $booking, '2026-12-22');   // confirmed in the week
    summaryCommission($this->em, '2026-12', CommissionKind::Commission, 900_000, $booking, '2026-12-03');   // another week
    summaryCommission($this->em, '2026-12', CommissionKind::Henna, 30_000, null, '2026-12-21');             // a day of the week
    summaryCommission($this->em, '2026-12', CommissionKind::Adjustment, -50_000, $booking, '2026-12-23');   // month view only

    $report = WeeklySummary::build(WeeklySummary::WEEK, CarbonImmutable::parse('2026-12-23', 'Asia/Amman'), null, null);

    $row = collect($report['commissions']['rows'])->firstWhere('id', $this->em->id);
    expect($row['commission'])->toBe(200_000)
        ->and($row['henna'])->toBe(30_000)
        ->and($row['total'])->toBe(230_000);

    $month = WeeklySummary::build(WeeklySummary::MONTH, CarbonImmutable::parse('2026-12-23', 'Asia/Amman'), null, null);
    expect(collect($month['commissions']['rows'])->firstWhere('id', $this->em->id)['commission'])->toBe(1_050_000);
});

it('US-080 an upcoming event counts the 7 days after the period, and lists the first 10', function () {
    for ($i = 0; $i < 12; $i++) {
        summaryBooking($this->souq, '2027-01-03', 1_000_000);
    }
    summaryBooking($this->souq, '2027-01-20', 1_000_000);   // after the 7 days

    $report = WeeklySummary::build(WeeklySummary::MONTH, CarbonImmutable::parse('2026-12-24', 'Asia/Amman'), null, null);

    expect($report['upcoming']['count'])->toBe(12)
        ->and($report['upcoming']['rows'])->toHaveCount(10);
});

it('US-080 a draft, a cancelled booking and a postponed one without a date never count', function () {
    summaryBooking($this->souq, '2026-12-10', 10_000_000, ['status' => BookingStatus::Draft]);
    summaryBooking($this->souq, '2026-12-11', 10_000_000, ['status' => BookingStatus::Cancelled]);
    summaryBooking($this->souq, '2026-12-12', 10_000_000, ['status' => BookingStatus::Postponed, 'postponed_without_date' => true]);

    $report = WeeklySummary::build(WeeklySummary::MONTH, CarbonImmutable::parse('2026-12-24', 'Asia/Amman'), null, null);

    expect($report['sales']['total'])->toBe(0)->and($report['bookings'])->toBe(0);
});

it('US-080 the rating is the average and the count of the reviews sent in the period (KPI-12)', function () {
    Review::create(['booking_id' => summaryBooking($this->souq, '2026-12-10', 10_000_000)->id, 'stars' => 5, 'submitted_at' => '2026-12-12 12:00:00']);
    Review::create(['booking_id' => summaryBooking($this->souq, '2026-12-11', 10_000_000)->id, 'stars' => 3, 'submitted_at' => '2026-12-15 12:00:00']);
    Review::create(['booking_id' => summaryBooking($this->souq, '2026-11-12', 10_000_000)->id, 'stars' => 1, 'submitted_at' => '2026-11-15 12:00:00']);   // another month

    $report = WeeklySummary::build(WeeklySummary::MONTH, CarbonImmutable::parse('2026-12-24', 'Asia/Amman'), null, null);

    expect($report['rating']['count'])->toBe(2)->and($report['rating']['average'])->toBe('4.0');
});

it('US-080 the open payables are split between the freelancers and the suppliers at the end of the period', function () {
    $b = summaryBooking($this->souq, '2026-12-10', 10_000_000);
    Payable::create([
        'type' => 'freelancer', 'booking_id' => $b->id, 'description' => 'مصورة', 'amount_fils' => 300_000,
        'paid_fils' => 100_000, 'due_date' => '2026-12-20', 'status' => 'due',
    ]);
    Payable::create([
        'type' => 'external_stock', 'booking_id' => $b->id, 'description' => 'مورد', 'amount_fils' => 500_000,
        'paid_fils' => 0, 'due_date' => '2027-01-05', 'status' => 'due',   // due after the period: not yet
    ]);

    $report = WeeklySummary::build(WeeklySummary::MONTH, CarbonImmutable::parse('2026-12-24', 'Asia/Amman'), null, null);

    expect($report['open']['freelancers'])->toBe(200_000)
        ->and($report['open']['suppliers'])->toBe(0);
});

it('US-080 WH is refused on the route and in boot()', function () {
    $this->actingAs($this->wh)->get(route('rpt05'))->assertForbidden();

    $this->actingAs($this->wh);
    expect(fn () => (new WeeklySummaryPage)->boot())->toThrow(HttpException::class);
});

it('US-080 the export writes one sheet per part and an audit line', function () {
    summaryBooking($this->souq, '2026-12-10', 10_000_000);

    $report = WeeklySummary::build(WeeklySummary::MONTH, CarbonImmutable::parse('2026-12-24', 'Asia/Amman'), null, null);

    expect(array_column(WeeklySummary::sheets($report), 'name'))->toBe(['المبيعات', 'الحجوزات', 'العمولات']);

    summaryPage($this->ad, WeeklySummary::MONTH, '2026-12-24')->call('export');

    expect(AuditLog::query()->where('action', 'export')->count())->toBe(1);
});

it('US-080 an export with nothing to write says E-019 and writes no audit line', function () {
    summaryPage($this->ad, WeeklySummary::MONTH, '2026-12-24')
        ->call('export')
        ->assertDispatched('dania-toast');

    expect(AuditLog::query()->where('action', 'export')->count())->toBe(0);
});
