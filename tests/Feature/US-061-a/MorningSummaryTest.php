<?php

/*
 * US-061-a · Receive the morning summary (N-13, BR-113, WF-97).
 * AC-1: a staff member with bookings today or follow-ups gets N-13 on WhatsApp and in the app, linking to DSH-02.
 * AC-2: a staff member with nothing today and nothing to follow up gets no N-13.
 * AC-3: the job already ran today: nobody gets a second copy.
 * Review changes: the job runs every minute from the scheduler and sends at or after SET-07 morning_summary_time, so a
 * missed summary is caught up; recipients are active EM (AD waits for an approved text); a user with no number gets
 * the in-app notice and a «لم تُرسل — لا يوجد رقم» line; a switched-off N-13 template still sends the in-app notice.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Notification;
use App\Models\User;
use App\Support\MorningSummary;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    Settings::put('morning_summary_time', '09:00');
    $this->wa = FakeWhatsApp::install();
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create([
        'name' => 'رنا خليل', 'phone' => '962790000010', 'branch_id' => $this->souq->id, 'is_active' => true,
    ]);
    $this->travelTo(CarbonImmutable::parse('2026-12-26 09:00', 'Asia/Amman'));
});

afterEach(fn () => Settings::forget());

/** A confirmed event of the staff member, dated $day at 19:00 (Amman) with no team: «بدون فري لانسر» makes it a follow-up. */
function summaryEvent(User $owner, string $day): Booking
{
    $start = CarbonImmutable::parse($day.' 19:00', 'Asia/Amman');

    return Booking::factory()->create([
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed,
        'branch_id' => test()->souq->id, 'created_by' => $owner->id, 'responsible_user_id' => $owner->id,
        'event_date' => $start->toDateString(), 'starts_at' => $start, 'ends_at' => $start->addHours(3),
    ]);
}

function summaryNotices(User $user): Collection
{
    return Notification::query()->where('user_id', $user->id)->where('code', MorningSummary::CODE)->get();
}

it('US-061-a AC-1 a staff member with bookings today gets N-13 in the app and on WhatsApp, linking to DSH-02', function () {
    summaryEvent($this->em, '2026-12-26');

    Artisan::call('summaries:morning');

    $notice = summaryNotices($this->em)->sole();
    expect($notice->text)->toContain('صباح الخير رنا خليل')
        ->toContain('لديك اليوم 1 حجوزات')
        ->and($notice->link)->toBe(route('dsh02'))
        ->and($this->wa->sent)->toHaveCount(1)
        ->and($this->wa->sent[0]['phone'])->toBe('962790000010')
        ->and($this->wa->sent[0]['text'])->toContain('لديك اليوم 1 حجوزات');
});

it('US-061-a AC-1 a staff member with nothing today but a booking to follow up gets N-13', function () {
    summaryEvent($this->em, '2027-01-03');

    Artisan::call('summaries:morning');

    $notice = summaryNotices($this->em)->sole();
    expect($notice->text)->toContain('لديك اليوم 0 حجوزات')
        ->toContain('و1 تحتاج متابعة');
});

it('US-061-a AC-2 a staff member with nothing today and nothing to follow up gets no N-13', function () {
    Artisan::call('summaries:morning');

    expect(summaryNotices($this->em))->toHaveCount(0)
        ->and($this->wa->sent)->toHaveCount(0)
        ->and(Message::query()->where('template_code', MorningSummary::CODE)->count())->toBe(0);
});

it('US-061-a AC-3 the job already ran today: nobody gets a second copy', function () {
    summaryEvent($this->em, '2026-12-26');

    Artisan::call('summaries:morning');
    $this->travelTo(CarbonImmutable::parse('2026-12-26 09:30', 'Asia/Amman'));
    Artisan::call('summaries:morning');
    Artisan::call('summaries:morning');

    expect(summaryNotices($this->em))->toHaveCount(1)
        ->and($this->wa->sent)->toHaveCount(1);
});

it('US-061-a the summary waits for SET-07 morning_summary_time and is sent at or after it', function () {
    summaryEvent($this->em, '2026-12-26');
    $this->travelTo(CarbonImmutable::parse('2026-12-26 08:59', 'Asia/Amman'));

    Artisan::call('summaries:morning');
    expect(summaryNotices($this->em))->toHaveCount(0);

    $this->travelTo(CarbonImmutable::parse('2026-12-26 14:00', 'Asia/Amman'));
    Artisan::call('summaries:morning');
    expect(summaryNotices($this->em))->toHaveCount(1);
});

it('US-061-a a user with no number gets the in-app notice and a «لم تُرسل — لا يوجد رقم» line', function () {
    // users.phone is required: a staff member with no number has an empty one
    $this->em->update(['phone' => '']);
    summaryEvent($this->em, '2026-12-26');

    Artisan::call('summaries:morning');

    expect(summaryNotices($this->em))->toHaveCount(1)
        ->and($this->wa->sent)->toHaveCount(0)
        ->and(Message::query()->where('template_code', MorningSummary::CODE)->value('status'))->toBe(Message::NO_NUMBER);
});

it('US-061-a a switched-off N-13 template still sends the in-app notice, and no WhatsApp', function () {
    // the N-13 template is already in message_templates (seeded): switch it off
    MessageTemplate::query()->where('code', MorningSummary::CODE)->update(['is_active' => false]);
    summaryEvent($this->em, '2026-12-26');

    Artisan::call('summaries:morning');

    expect(summaryNotices($this->em))->toHaveCount(1)
        ->and($this->wa->sent)->toHaveCount(0);
});

it('US-061-a only active staff members (EM) get N-13: not SA, not WH, not an inactive user', function () {
    $sa = User::factory()->role(Role::SA)->create(['phone' => '962790000011', 'branch_id' => $this->souq->id]);
    $wh = User::factory()->role(Role::WH)->create(['phone' => '962790000012', 'branch_id' => $this->souq->id]);
    $gone = User::factory()->role(Role::EM)->create(['phone' => '962790000013', 'branch_id' => $this->souq->id, 'is_active' => false]);
    foreach ([$this->em, $sa, $wh, $gone] as $u) {
        summaryEvent($u, '2026-12-26');
    }

    Artisan::call('summaries:morning');

    expect(Notification::query()->where('code', MorningSummary::CODE)->pluck('user_id')->all())
        ->toBe([$this->em->id]);
});
