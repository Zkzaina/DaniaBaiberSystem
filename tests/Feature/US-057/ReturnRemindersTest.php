<?php

/*
 * US-057 AC-3 · N-26: the returns still «بانتظار الإرجاع» the morning after, to every warehouse user (BR-063, WF-97).
 * Review change: at SET-07 morning_summary_time; one N-26 for each user with the number of returns still awaiting from
 * before today; nothing when there is none; never twice on the same day. Team decision 13: a return brings one reminder,
 * not one every morning.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Notification;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\BookingPostponement;
use App\Support\ConfirmationEffects;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-20 09:00', 'Asia/Amman'));   // the bookings are written down days before their event
    Settings::forget();
    $this->whatsapp = FakeWhatsApp::install();
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->wh = User::factory()->role(Role::WH)->create();
});

afterEach(fn () => Settings::forget());

/** The return task of a booking on $day from 7:00 م to 11:00 م, due as the system makes it. */
function n26Return(string $day, WarehouseTaskStatus $status = WarehouseTaskStatus::Awaiting, array $booking = []): WarehouseTask
{
    $b = Booking::factory()->create($booking + [
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_date' => $day, 'starts_at' => $day.' 19:00', 'ends_at' => $day.' 23:00',
    ]);

    return WarehouseTask::create(['booking_id' => $b->id, 'type' => WarehouseTaskType::Return, 'status' => $status, 'due_at' => ConfirmationEffects::returnDueAt($b)]);
}

/** The job as the scheduler runs it, at this moment in Amman. */
function n26Run(string $at): void
{
    test()->travelTo(CarbonImmutable::parse($at, 'Asia/Amman'));
    Artisan::call('reminders:returns');
}

/** The texts of the N-26 a user has, oldest first. */
function n26Texts(?User $user = null): array
{
    return Notification::where('code', 'N-26')->where('user_id', ($user ?? test()->wh)->id)->orderBy('id')->pluck('text')->all();
}

it('US-057 AC-3 a return still awaiting the morning after the event: every warehouse user receives N-26, and no one else', function () {
    $second = User::factory()->role(Role::WH)->create();
    $left = User::factory()->role(Role::WH)->create(['is_active' => false]);
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        User::factory()->role($role)->create();
    }
    n26Return('2026-12-24');

    n26Run('2026-12-25 08:00');

    $sent = Notification::where('code', 'N-26')->get();
    expect($sent->pluck('user_id')->all())->toBe([$this->wh->id, $second->id])
        ->and($sent->pluck('text')->unique()->all())->toBe(['لديك 1 مهام إرجاع مستحقة اليوم.'])
        ->and($sent->pluck('link')->unique()->all())->toBe([route('wh01')])
        ->and(n26Texts($left))->toBe([])
        ->and(Notification::where('code', '!=', 'N-26')->count())->toBe(0)
        ->and($this->whatsapp->sent)->toBe([]);   // in the app only
});

it('US-057 AC-3 it waits for the morning summary time of SET-07, and the scheduler asks every minute', function () {
    n26Return('2026-12-24');
    n26Run('2026-12-25 07:59');
    expect(n26Texts())->toBe([]);
    n26Run('2026-12-25 08:00');   // the default
    expect(n26Texts())->toHaveCount(1);

    Settings::put('morning_summary_time', '09:30');
    n26Return('2026-12-25');
    n26Run('2026-12-26 09:29');
    expect(n26Texts())->toHaveCount(1);
    n26Run('2026-12-26 11:15');   // the server was down at 9:30
    expect(n26Texts())->toHaveCount(2);

    Artisan::call('schedule:list');
    expect(Artisan::output())->toMatch('/\* \* \* \* \*\s+php artisan reminders:returns/');
});

it('US-057 AC-3 nothing goes out when no return is still awaiting from before today', function () {
    foreach ([WarehouseTaskStatus::Returned, WarehouseTaskStatus::Cancelled, WarehouseTaskStatus::Suspended] as $status) {
        n26Return('2026-12-24', $status);
    }
    n26Return('2026-12-25');   // today
    n26Return('2026-12-28');
    WarehouseTask::create(['booking_id' => Booking::factory()->create()->id, 'type' => WarehouseTaskType::Prep, 'status' => WarehouseTaskStatus::New, 'due_at' => '2026-12-23 19:00']);

    n26Run('2026-12-25 08:00');
    expect(Notification::where('code', 'N-26')->count())->toBe(0);
});

it('US-057 AC-3 never twice on the same day; a booking written down after its day brings its reminder the next morning, once', function () {
    n26Return('2026-12-24');
    n26Run('2026-12-25 08:00');
    n26Run('2026-12-25 08:01');
    n26Return('2026-12-23');   // C-109 «التاريخ المختار في الماضي» lets her save it
    n26Run('2026-12-25 15:00');
    expect(n26Texts())->toBe(['لديك 1 مهام إرجاع مستحقة اليوم.']);

    n26Run('2026-12-26 08:00');
    n26Run('2026-12-27 08:00');
    expect(n26Texts())->toBe(['لديك 1 مهام إرجاع مستحقة اليوم.', 'لديك 2 مهام إرجاع مستحقة اليوم.']);
});

it('US-057 AC-3 a return brings one reminder, not one every morning; the next one counts those still awaiting', function () {
    $first = n26Return('2026-12-24');
    $second = n26Return('2026-12-24');
    n26Return('2026-12-26');
    foreach (['2026-12-25', '2026-12-26', '2026-12-27', '2026-12-28'] as $day) {
        n26Run($day.' 08:00');
        $day === '2026-12-25' && $second->update(['status' => WarehouseTaskStatus::Returned]);
    }

    // 25/12: both of 24/12. 26/12: nothing new. 27/12: the one of 26/12, with the one of 24/12 that is still there. 28/12: nothing new
    expect(n26Texts())->toBe(['لديك 2 مهام إرجاع مستحقة اليوم.', 'لديك 2 مهام إرجاع مستحقة اليوم.'])
        ->and(Notification::where('code', 'N-26')->orderBy('id')->pluck('created_at')->map->format('Y-m-d')->all())->toBe(['2026-12-25', '2026-12-27'])
        ->and($first->fresh()->status)->toBe(WarehouseTaskStatus::Awaiting);
});

it('US-057 AC-3 mornings the server was down are caught up on the next one', function () {
    n26Run('2026-12-24 08:00');
    n26Return('2026-12-24');
    n26Return('2026-12-25');

    n26Run('2026-12-27 08:00');   // off on the 25th and the 26th
    expect(n26Texts())->toBe(['لديك 2 مهام إرجاع مستحقة اليوم.']);
    n26Run('2026-12-28 08:00');
    expect(n26Texts())->toHaveCount(1);
});

it('US-057 AC-3 an event that ends after midnight is reminded of that same morning', function () {
    n26Run('2026-12-24 08:00');
    n26Return('2026-12-24', booking: ['ends_at' => '2026-12-25 00:30']);

    n26Run('2026-12-25 08:00');
    expect(n26Texts())->toHaveCount(1);
    n26Run('2026-12-26 08:00');
    expect(n26Texts())->toHaveCount(1);
});

it('US-057 AC-3 a rental is reminded of the morning after its return day, not after its hand-over', function () {
    n26Return('2026-12-22', booking: ['type' => BookingType::Rental, 'delivery_at' => '2026-12-22 10:00', 'starts_at' => '2026-12-22 10:00',
        'return_at' => '2026-12-24 12:00', 'ends_at' => '2026-12-24 12:00']);

    foreach (['2026-12-23', '2026-12-24'] as $day) {
        n26Run($day.' 08:00');
        expect(n26Texts())->toBe([]);
    }
    n26Run('2026-12-25 08:00');
    expect(n26Texts())->toHaveCount(1);
});

it('US-057 AC-3 a booking moved to a later day brings its reminder the morning after that day', function () {
    $task = n26Return('2026-12-24');
    n26Run('2026-12-25 08:00');
    $b = Booking::find($task->booking_id);
    BookingPostponement::postpone($b, $b->version, ['start' => CarbonImmutable::parse('2026-12-27 19:00', 'Asia/Amman'), 'end' => CarbonImmutable::parse('2026-12-27 23:00', 'Asia/Amman')], null, null);

    n26Run('2026-12-27 08:00');
    expect(n26Texts())->toHaveCount(1);
    n26Run('2026-12-28 08:00');
    expect(n26Texts())->toHaveCount(2);
});

it('US-057 AC-3 a finished booking whose return was never confirmed is counted too', function () {
    n26Return('2026-12-24', booking: ['status' => BookingStatus::Completed]);

    n26Run('2026-12-25 08:00');
    expect(n26Texts())->toHaveCount(1);
});
