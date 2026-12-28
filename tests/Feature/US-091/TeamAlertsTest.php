<?php

/*
 * US-091 · Be alerted 48 hours before an event that has no team or an unconfirmed team member (N-19, N-20; BR-045,
 * BR-055, WF-97).
 * AC-1: a confirmed event starting in 30 hours with no assignment: the follower and every manager get N-19.
 * AC-2: an assignment still unconfirmed in an event inside the window: the follower gets N-20.
 * AC-3: N-19 or N-20 already sent for the same booking and person is not sent again on the next hourly check.
 * AC-4: SET-07 alert_hours changed from 48 to 24: only events starting within 24 hours raise alerts.
 * Review changes: hourly from the scheduler; N-19 only for confirmed event bookings with no assignment at all, excluding
 * drafts, cancelled bookings and bookings postponed without a date; N-19 to the follower and every active manager; N-20 to
 * the follower only, once per unconfirmed assignment; both are in-app only (no WhatsApp); {الساعات} is the whole hours
 * left, rounded down (Asia/Amman).
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Notification;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Settings;
use App\Support\TeamAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->wa = FakeWhatsApp::install();
    $this->now = CarbonImmutable::parse('2026-12-26 10:00:00', AmmanTime::ZONE);
    $this->branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962790000099', 'is_active' => true]);
    $this->follower = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->manager = User::factory()->role(Role::AD)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->otherManager = User::factory()->role(Role::AD)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->inactiveManager = User::factory()->role(Role::AD)->create(['is_active' => false, 'branch_id' => $this->branch->id]);
    $this->otherStaff = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962790000020', 'whatsapp' => null]);
    $this->wedding = EventType::create(['name' => 'زفاف', 'name_en' => 'Wedding', 'sort' => 1, 'is_active' => true]);
    $this->role = FreelancerRole::create(['name' => 'مصورة', 'sort' => 1, 'is_active' => true]);
});

afterEach(fn () => Settings::forget());

/** A confirmed event starting $hours after the test's now, with no team unless the test adds one. */
function alertEvent(float $hours = 30, array $extra = []): Booking
{
    $start = test()->now->addMinutes((int) round($hours * 60));

    return Booking::factory()->create($extra + [
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed,
        'branch_id' => test()->branch->id, 'customer_id' => test()->customer->id,
        'event_type_id' => test()->wedding->id, 'responsible_user_id' => test()->follower->id,
        'created_by' => test()->follower->id,
        'starts_at' => $start, 'ends_at' => $start->addHours(5), 'event_date' => $start->toDateString(),
    ]);
}

/** A freelancer assignment on the booking, with its confirmation as given. */
function alertAssignment(Booking $b, ConfirmationStatus $status = ConfirmationStatus::Unconfirmed): BookingAssignment
{
    // each freelancer has her own number (the number is unique)
    $freelancer = Freelancer::factory()->create(['name' => 'رنا', 'whatsapp' => '96279'.str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT)]);

    return BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $freelancer->id,
        'role_id' => test()->role->id, 'amount_fils' => 0, 'confirmation_status' => $status,
        'confirmed_at' => $status === ConfirmationStatus::Confirmed ? now() : null,
        'confirmed_by' => $status === ConfirmationStatus::Confirmed ? test()->follower->id : null,
    ]);
}

function alertsOf(string $code): Collection
{
    return Notification::query()->where('code', $code)->get();
}

it('US-091 AC-1 a confirmed event starting in 30 hours with no assignment: the follower and every manager get N-19', function () {
    $b = alertEvent(30);

    $this->travelTo($this->now);
    Artisan::call('alerts:team');

    $n19 = alertsOf('N-19');
    expect($n19->pluck('user_id')->sort()->values()->all())
        ->toEqualCanonicalizing([$this->follower->id, $this->manager->id, $this->otherManager->id])
        ->and($n19->first()->text)->toBe('الحجز '.$b->number.' يبدأ بعد 30 ساعة وليس فيه أي فري لانسر.')
        ->and($n19->first()->link)->toBe(route('bkg07', $b->id))
        ->and($this->wa->sent)->toHaveCount(0);   // in-app only, never WhatsApp
});

it('US-091 AC-1 only a confirmed event with no assignment at all raises N-19', function () {
    alertEvent(30, ['status' => BookingStatus::Draft]);
    alertEvent(30, ['status' => BookingStatus::Cancelled]);
    alertEvent(30, ['type' => BookingType::Rental]);
    alertEvent(30, ['status' => BookingStatus::Postponed, 'starts_at' => null, 'postponed_without_date' => true]);
    alertEvent(-1);   // already started: not an alert
    alertEvent(60);   // beyond the 48-hour window

    expect(TeamAlerts::runDue($this->now))->toBe(0)
        ->and(alertsOf('N-19'))->toHaveCount(0);
});

it('US-091 AC-1 the alert is not written to a manager who is inactive', function () {
    alertEvent(30);

    TeamAlerts::runDue($this->now);

    expect(alertsOf('N-19')->pluck('user_id'))->not->toContain($this->inactiveManager->id);
});

it('US-091 AC-2 an assignment still unconfirmed in an event inside the window: the follower gets N-20 on the team tab', function () {
    $b = alertEvent(30);
    $a = alertAssignment($b, ConfirmationStatus::Unconfirmed);

    TeamAlerts::runDue($this->now);

    $n20 = alertsOf('N-20');
    expect($n20)->toHaveCount(1)
        ->and($n20->first()->user_id)->toBe($this->follower->id)
        ->and($n20->first()->text)->toBe('رنا (مصورة) لم يُؤكَّد حضوره في الحجز '.$b->number.' يوم '.AmmanTime::date($b->event_date).'.')
        ->and($n20->first()->link)->toBe(route('bkg07', $b->id).'?tab=team')
        ->and(alertsOf('N-19'))->toHaveCount(0);   // the booking has a team, so no N-19
    expect(alertsOf('N-20')->pluck('user_id')->unique()->all())->toBe([$this->follower->id]);   // managers get no N-20
});

it('US-091 AC-2 a confirmed assignment raises no N-20, and each unconfirmed one raises its own', function () {
    $b = alertEvent(30);
    alertAssignment($b, ConfirmationStatus::Confirmed);
    alertAssignment($b, ConfirmationStatus::Unconfirmed);
    alertAssignment($b, ConfirmationStatus::Unconfirmed);

    TeamAlerts::runDue($this->now);

    expect(alertsOf('N-20'))->toHaveCount(2);
});

it('US-091 AC-3 N-19 or N-20 already sent for the same booking and person is not sent again on the next check', function () {
    $b = alertEvent(30);
    $empty = alertEvent(20);
    $a = alertAssignment($b, ConfirmationStatus::Unconfirmed);

    $this->travelTo($this->now);
    Artisan::call('alerts:team');
    $first = Notification::query()->count();

    // the next hourly checks, still inside the window
    $this->travelTo($this->now->addHour());
    Artisan::call('alerts:team');
    $this->travelTo($this->now->addHours(2));
    Artisan::call('alerts:team');

    expect(Notification::query()->count())->toBe($first)
        ->and(alertsOf('N-19')->where('link', route('bkg07', $empty->id))->count())->toBe(3)   // one per recipient
        ->and(alertsOf('N-20')->count())->toBe(1);
});

it('US-091 AC-3 the dedupe key is unique in the database, so overlapping runs cannot repeat an alert', function () {
    $b = alertEvent(30);
    TeamAlerts::runDue($this->now);

    $key = 'N-19|booking:'.$b->id.'|'.$b->starts_at->toDateString().'|'.$this->follower->id;
    expect(Notification::query()->where('alert_key', $key)->exists())->toBeTrue();

    expect(fn () => Notification::query()->create([
        'user_id' => $this->follower->id, 'code' => 'N-19', 'text' => 'x', 'alert_key' => $key,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('US-091 AC-4 with alert_hours changed from 48 to 24, only events starting within 24 hours raise alerts', function () {
    $in30 = alertEvent(30);
    Settings::put('alert_hours', '24');

    expect(TeamAlerts::runDue($this->now))->toBe(0)
        ->and(alertsOf('N-19'))->toHaveCount(0);

    $in10 = alertEvent(10);
    TeamAlerts::runDue($this->now);

    expect(alertsOf('N-19')->pluck('link')->unique()->all())->toBe([route('bkg07', $in10->id)])
        ->and(alertsOf('N-19')->first()->text)->toContain('10 ساعة');
});

it('US-091 the hours left are whole hours, rounded down', function () {
    alertEvent(29.9);   // 29 h 54 min

    TeamAlerts::runDue($this->now);

    expect(alertsOf('N-19')->first()->text)->toContain('29 ساعة');
});

it('US-091 the hourly check runs from the scheduler, once an hour', function () {
    $events = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command ?? '', 'alerts:team'));

    expect($events)->not->toBeNull()
        ->and($events->expression)->toBe('0 * * * *');
});
