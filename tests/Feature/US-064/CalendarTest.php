<?php

/*
 * US-064 · CAL-01 «التقويم» with CAL-02 «لوحة اليوم»: the monthly calendar and the day panel.
 * AC-1: 3 confirmed bookings and 1 draft on the 15th → the 15th shows 3 (BR-110).
 * AC-2: a warehouse keeper with a prep and a return task on the 15th → the 15th shows 2, and no booking data is sent (BR-004).
 * AC-3: a day with two event bookings → «إصدار التنظيمات» opens ORG-02 for that date (BR-043).
 * AC-4: the Mall filter on a day with 3 bookings (one at the Mall) → the 15th shows 1 (BR-111).
 * Manual QA: swiping between months on a phone (the grid's touch handler).
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Calendar\CalendarPage;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00', 'Asia/Amman'));
    $this->souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->mall = Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create();
    $this->ad = User::factory()->role(Role::AD)->create();
    $this->wh = User::factory()->role(Role::WH)->create();
});

/** A booking on a day at 19:00 (a confirmed event by default). Explicit attributes win over the factory. */
function calBooking(string $day, array $over = []): Booking
{
    $start = CarbonImmutable::parse($day.' 19:00', 'Asia/Amman');

    return Booking::factory()->create($over + [
        'starts_at' => $start, 'ends_at' => $start->addHours(3), 'event_date' => $day,
        'final_price_fils' => 500_000, 'paid_fils' => 0,
    ]);
}

/** The count and red dot of one day in the rendered grid, or null when the day is not in the grid. */
function calCell(string $html, string $day): ?array
{
    if (! preg_match('/data-day="'.preg_quote($day, '/').'" data-count="(\d+)" data-red="([01])"/', $html, $m)) {
        return null;
    }

    return ['count' => (int) $m[1], 'red' => $m[2] === '1'];
}

it('US-064 AC-1 the 15th shows the three confirmed bookings and not the draft', function () {
    calBooking('2026-12-15');
    calBooking('2026-12-15');
    calBooking('2026-12-15');
    calBooking('2026-12-15', ['status' => BookingStatus::Draft]);

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class);

    expect(calCell($page->html(), '2026-12-15')['count'])->toBe(3);
});

it('US-064 AC-2 the warehouse keeper sees two tasks on the 15th and no booking data in the response', function () {
    $b = calBooking('2026-12-15', [
        'venue' => 'قاعة الاختبار السرية', 'final_price_fils' => 1_234_000,
    ]);
    WarehouseTask::create([
        'number' => 'T-9001', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Prep,
        'due_at' => CarbonImmutable::parse('2026-12-14 10:00', 'Asia/Amman'), 'status' => WarehouseTaskStatus::New,
    ]);
    WarehouseTask::create([
        'number' => 'T-9002', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Return,
        'due_at' => CarbonImmutable::parse('2026-12-15 23:00', 'Asia/Amman'), 'status' => WarehouseTaskStatus::New,
    ]);

    $response = $this->actingAs($this->wh)->get(route('cal01'));

    $response->assertOk()
        ->assertSee('data-day="2026-12-15" data-count="2" data-red="0"', false)
        ->assertDontSee($b->number)
        ->assertDontSee('قاعة الاختبار السرية')
        ->assertDontSee(Money::format(1_234_000))
        ->assertDontSee('حجوزاتي فقط')
        ->assertDontSee('كل أنواع الحجوزات');

    $day = Livewire::actingAs($this->wh)->test(CalendarPage::class)->call('openDay', '2026-12-15');
    $day->assertSee('مهمة تجهيز')->assertSee('مهمة إرجاع')
        ->assertDontSee($b->number)->assertDontSee('قاعة الاختبار السرية');
});

it('US-064 AC-3 a day with two event bookings opens ORG-02 for that date from the day panel', function () {
    $first = calBooking('2026-12-15');
    $second = calBooking('2026-12-15');

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class)->call('openDay', '2026-12-15');

    $page->assertSeeHtml('data-bk="'.$first->id.'"')
        ->assertSeeHtml('data-bk="'.$second->id.'"')
        ->assertSeeHtml('href="'.route('org02', ['date' => '2026-12-15']).'"');

    $this->actingAs($this->em)->get(route('org02', ['date' => '2026-12-15']))->assertOk();
});

it('US-064 AC-4 the Mall filter leaves one of the three bookings on the 15th', function () {
    calBooking('2026-12-15', ['branch_id' => $this->souq->id]);
    calBooking('2026-12-15', ['branch_id' => $this->souq->id]);
    calBooking('2026-12-15', ['branch_id' => $this->mall->id]);

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class)->set('branch', (string) $this->mall->id);

    expect(calCell($page->html(), '2026-12-15')['count'])->toBe(1);
});

it('US-064 the day panel shows «إصدار التنظيمات» disabled when the day has only a draft', function () {
    calBooking('2026-12-16', ['status' => BookingStatus::Draft]);

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class)->call('openDay', '2026-12-16');

    $page->assertSee('data-org-off', false)
        ->assertDontSee('/organisation?date=2026-12-16');
});

it('US-064 the week starts on Saturday: December 2026 begins on Tuesday, after three blank cells (Saturday, Sunday, Monday)', function () {
    $page = Livewire::actingAs($this->em)->test(CalendarPage::class);

    // the days of other months are blank cells, as the prototype draws them: the first day is the 4th column
    $html = $page->html();
    $before = substr($html, 0, strpos($html, 'data-day="'));
    expect(substr_count($before, 'class="cal-blank"'))->toBe(3);
    preg_match('/data-day="(\d{4}-\d{2}-\d{2})"/', $html, $m);
    expect($m[1])->toBe('2026-12-01');
    expect(CarbonImmutable::parse($m[1])->dayOfWeek)->toBe(2);
});

it('US-064 the grid counts a henna booking on its own date', function () {
    calBooking('2026-12-20', ['type' => BookingType::Henna]);

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class);

    expect(calCell($page->html(), '2026-12-20')['count'])->toBe(1);
});

it('US-064 the «حجوزاتي فقط» filter keeps the bookings she follows, created or in the team', function () {
    $other = User::factory()->create();
    calBooking('2026-12-15', ['responsible_user_id' => $this->em->id, 'created_by' => $other->id]);
    calBooking('2026-12-15', ['responsible_user_id' => $other->id, 'created_by' => $other->id]);
    $team = calBooking('2026-12-15', ['responsible_user_id' => $other->id, 'created_by' => $other->id]);
    BookingAssignment::factory()->create(['booking_id' => $team->id, 'user_id' => $this->em->id]);

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class)->set('mine', true);

    expect(calCell($page->html(), '2026-12-15')['count'])->toBe(2);
});

it('US-064 a day with an event booking without a team has a red dot and the text for it', function () {
    calBooking('2026-12-15');

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class);

    expect(calCell($page->html(), '2026-12-15')['red'])->toBeTrue();
    $page->assertSee('بدون فري لانسر');
});

it('US-064 a day whose event has a team member has no red dot', function () {
    $b = calBooking('2026-12-15');
    BookingAssignment::factory()->create(['booking_id' => $b->id]);

    $page = Livewire::actingAs($this->em)->test(CalendarPage::class);

    expect(calCell($page->html(), '2026-12-15')['red'])->toBeFalse();
});

it('US-064 the filters are kept for the session', function () {
    Livewire::actingAs($this->em)->test(CalendarPage::class)->set('branch', (string) $this->mall->id);

    Livewire::actingAs($this->em)->test(CalendarPage::class)
        ->assertSet('branch', (string) $this->mall->id);
});

it('US-064 the warehouse keeper has no filters', function () {
    $this->actingAs($this->wh)->get(route('cal01'))->assertOk()
        ->assertDontSee('كل الفروع')
        ->assertDontSee('كل أنواع المناسبات');
});

it('US-064 staff see the filters and «حجوزاتي فقط / الكل» on the calendar', function () {
    $this->actingAs($this->ad)->get(route('cal01'))->assertOk()
        ->assertSee('حجوزاتي فقط')
        ->assertSee('كل الفروع');
});

it('US-064 the month moves with «التالي», «السابق» and «اليوم»', function () {
    $page = Livewire::actingAs($this->em)->test(CalendarPage::class)
        ->assertSet('month', '2026-12')
        ->call('next')->assertSet('month', '2027-01')
        ->call('prev')->call('prev')->assertSet('month', '2026-11')
        ->call('today')->assertSet('month', '2026-12');
});

it('US-064 a month without bookings says so', function () {
    $this->actingAs($this->em)->get(route('cal01'))->assertOk()
        ->assertSee('لا توجد حجوزات في هذا الشهر.');
});

it('US-064 a guest is sent to sign in', function () {
    $this->get(route('cal01'))->assertRedirect(route('login'));
});
