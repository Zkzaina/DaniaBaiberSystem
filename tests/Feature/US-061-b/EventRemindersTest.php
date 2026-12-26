<?php

/*
 * US-061-b · Send event-day reminders to customers and freelancers (N-08, N-09; BR-122, BR-126, WF-97).
 * AC-1: a confirmed event today: the customer gets N-08, each assigned freelancer gets N-09 with role and costume colour.
 * AC-2: a template switched off in SET-05: nothing is sent and nothing is logged.
 * AC-3: a recipient with no number: the log shows «لم تُرسل — لا يوجد رقم» (Message::NO_NUMBER).
 * Review changes: from SET-07 event_reminder_time, every minute from the scheduler, once per booking and recipient;
 * N-08 only for confirmed event bookings; N-09 to freelancers only (internal users get none, unconfirmed ones do); no
 * colour means no «لون اللباس» line; every send goes through Messenger.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\CostumeColor;
use App\Models\Customer;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    Settings::put('event_reminder_time', '08:00');
    $this->wa = FakeWhatsApp::install();
    $this->branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962790000099', 'is_active' => true]);
    $this->owner = User::factory()->role(Role::EM)->create(['branch_id' => $this->branch->id]);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962790000020', 'whatsapp' => null]);
    $this->role = FreelancerRole::create(['name' => 'مصوّر', 'sort' => 1, 'is_active' => true]);
    $this->colour = CostumeColor::create(['name' => 'أبيض', 'color' => '#ffffff', 'sort' => 1, 'is_active' => true]);
    $this->travelTo(CarbonImmutable::parse('2026-12-26 08:00', 'Asia/Amman'));
});

afterEach(fn () => Settings::forget());

/** A confirmed event dated today at 19:00 (Amman), with the customer above. */
function reminderEvent(array $extra = [], string $day = '2026-12-26'): Booking
{
    $start = CarbonImmutable::parse($day.' 19:00', 'Asia/Amman');

    return Booking::factory()->create($extra + [
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed,
        'branch_id' => test()->branch->id, 'customer_id' => test()->customer->id,
        'created_by' => test()->owner->id, 'responsible_user_id' => test()->owner->id,
        'event_date' => $start->toDateString(), 'starts_at' => $start, 'ends_at' => $start->addHours(3),
        'venue' => 'قاعة الياسمين', 'map_url' => 'https://maps.example/yasmin',
    ]);
}

/** Assigns a freelancer (with the role and colour set up in beforeEach) to the booking. */
function assignFreelancer(Booking $b, string $phone, array $extra = []): BookingAssignment
{
    $freelancer = Freelancer::factory()->create(['whatsapp' => $phone]);

    return BookingAssignment::create($extra + [
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $freelancer->id,
        'role_id' => test()->role->id, 'costume_color_id' => test()->colour->id, 'amount_fils' => 0,
    ]);
}

function reminderMessages(string $code): Collection
{
    return Message::query()->where('template_code', $code)->get();
}

it('US-061-b AC-1 a confirmed event today: the customer gets N-08 and each freelancer N-09 with role and colour', function () {
    $b = reminderEvent();
    assignFreelancer($b, '962790000030');

    Artisan::call('reminders:event-day');

    $customer = collect($this->wa->sent)->firstWhere('phone', '962790000020');
    expect($customer['text'])->toContain('صباح الخير ليلى')
        ->toContain('نذكّرك بمناسبتك اليوم الساعة')
        ->toContain('قاعة الياسمين')
        ->toContain('فريق دانيا بيبرس جاهز')
        ->toContain('للتواصل: 079 000 0099');

    $team = collect($this->wa->sent)->firstWhere('phone', '962790000030');
    expect($team['text'])->toContain('تذكير: اليوم الساعة')
        ->toContain('مناسبة في قاعة الياسمين https://maps.example/yasmin.')
        ->toContain('دورك: مصوّر. لون اللباس: أبيض.');

    expect($this->wa->sent)->toHaveCount(2);
});

it('US-061-b AC-2 a template switched off in SET-05: nothing is sent and nothing is logged', function () {
    MessageTemplate::query()->whereIn('code', ['N-08', 'N-09'])->update(['is_active' => false]);
    $b = reminderEvent();
    assignFreelancer($b, '962790000030');

    Artisan::call('reminders:event-day');

    expect($this->wa->sent)->toHaveCount(0)
        ->and(Message::query()->whereIn('template_code', ['N-08', 'N-09'])->count())->toBe(0);
});

it('US-061-b AC-3 a recipient with no number: the log shows «لم تُرسل — لا يوجد رقم»', function () {
    $this->customer->update(['phone' => '']);
    $b = reminderEvent();
    $freelancer = Freelancer::factory()->create(['whatsapp' => '']);
    BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $freelancer->id,
        'role_id' => $this->role->id, 'costume_color_id' => $this->colour->id, 'amount_fils' => 0,
    ]);

    Artisan::call('reminders:event-day');

    expect($this->wa->sent)->toHaveCount(0)
        ->and(reminderMessages('N-08')->sole()->status)->toBe(Message::NO_NUMBER)
        ->and(reminderMessages('N-09')->sole()->status)->toBe(Message::NO_NUMBER);
});

it('US-061-b the reminders wait for SET-07 event_reminder_time and are sent at or after it, once', function () {
    $b = reminderEvent();
    assignFreelancer($b, '962790000030');
    $this->travelTo(CarbonImmutable::parse('2026-12-26 07:59', 'Asia/Amman'));

    Artisan::call('reminders:event-day');
    expect(reminderMessages('N-08'))->toHaveCount(0);

    $this->travelTo(CarbonImmutable::parse('2026-12-26 08:00', 'Asia/Amman'));
    Artisan::call('reminders:event-day');
    Artisan::call('reminders:event-day');
    $this->travelTo(CarbonImmutable::parse('2026-12-26 13:00', 'Asia/Amman'));
    Artisan::call('reminders:event-day');

    expect(reminderMessages('N-08'))->toHaveCount(1)
        ->and(reminderMessages('N-09'))->toHaveCount(1)
        ->and($this->wa->sent)->toHaveCount(2);
});

it('US-061-b only a confirmed event of today counts: no draft, cancelled, postponed, henna, rental or other day', function () {
    reminderEvent(['status' => BookingStatus::Draft]);
    reminderEvent(['status' => BookingStatus::Cancelled]);
    reminderEvent(['status' => BookingStatus::Postponed, 'postponed_without_date' => true]);
    reminderEvent(['type' => BookingType::Henna]);
    reminderEvent(['type' => BookingType::Rental]);
    reminderEvent([], '2026-12-27');

    Artisan::call('reminders:event-day');

    expect($this->wa->sent)->toHaveCount(0)
        ->and(reminderMessages('N-08'))->toHaveCount(0);
});

it('US-061-b no costume colour: the «لون اللباس» line is removed from N-09', function () {
    $b = reminderEvent();
    assignFreelancer($b, '962790000030', ['costume_color_id' => null]);

    Artisan::call('reminders:event-day');

    $team = collect($this->wa->sent)->firstWhere('phone', '962790000030');
    expect($team['text'])->toEndWith('دورك: مصوّر.')
        ->not->toContain('لون اللباس');
});

it('US-061-b internal users in the team get no N-09, and an unconfirmed freelancer still gets it', function () {
    $b = reminderEvent();
    BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::User, 'user_id' => $this->owner->id,
        'role_id' => $this->role->id, 'costume_color_id' => null, 'amount_fils' => 0,
    ]);
    $unconfirmed = assignFreelancer($b, '962790000031');

    Artisan::call('reminders:event-day');

    expect($unconfirmed->confirmed_at)->toBeNull()
        ->and(collect($this->wa->sent)->pluck('phone')->all())->toContain('962790000031')
        ->and(reminderMessages('N-09'))->toHaveCount(1);
});

it('US-061-b a customer with no booking customer gets no N-08 and freelancers still get N-09', function () {
    $b = reminderEvent(['customer_id' => null]);
    assignFreelancer($b, '962790000030');

    Artisan::call('reminders:event-day');

    expect(reminderMessages('N-08'))->toHaveCount(0)
        ->and(reminderMessages('N-09'))->toHaveCount(1);
});
