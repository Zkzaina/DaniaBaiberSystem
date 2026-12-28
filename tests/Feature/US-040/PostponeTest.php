<?php

/*
 * US-040 · Postpone a booking: BKG-13 «تأجيل الحجز» / «تحديد الموعد», a window over BKG-07 (action #11 of «المزيد»).
 * AC-1 to AC-4 are the story's criteria; the other tests pin the review changes: N-06 to the customer, freelancers and
 * suppliers (texts with and without a date, the reason never in them), N-18 to the warehouse, the payables' due dates,
 * E-005, E-007, E-009, E-119, E-905, the warehouse refusal and the audit lines. Rentals are tested in US-046.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\PostponeWindow;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payable;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\AmmanTime;
use App\Support\BookingTeam;
use App\Support\WarehouseTasks;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'phone' => '962790000002']);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'phone' => '962790000009']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->drum = FreelancerRole::factory()->create(['name' => 'طبالة']);
    $this->hiba = Freelancer::factory()->withRole($this->drum, 25_000)->create(['name' => 'هبة', 'whatsapp' => '962791110001']);
    $this->salma = Freelancer::factory()->withRole($this->drum, 20_000)->create(['name' => 'سلمى', 'whatsapp' => '962791110003']);
    $this->tarek = Freelancer::factory()->withRole(FreelancerRole::factory()->create(['name' => 'سائق']), 15_000)
        ->create(['name' => 'طارق', 'whatsapp' => '962791110002']);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
});

/** A confirmed event on 20/06/2027, 19:00–23:00, with a deposit already paid. */
function ppEvent(array $attrs = []): Booking
{
    return Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'venue' => 'قاعة الياسمين', 'final_price_fils' => 650_000, 'paid_fils' => 350_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
}

/** A freelancer on the team of a confirmed booking (BKG-09 saves it: N-02 and the payable). */
function ppFreelancer(Booking $b, Freelancer $f, string $role, string $amount): void
{
    BookingTeam::save($b, null, ['kind' => 'freelancer', 'person_id' => $f->id, 'role' => $role, 'amount' => $amount, 'color_id' => null, 'note' => null], test()->em);
}

/** An open warehouse task of the booking. */
function ppTask(Booking $b, WarehouseTaskType $type, WarehouseTaskStatus $status, string $due): WarehouseTask
{
    return WarehouseTask::create([
        'number' => 'T-'.(WarehouseTask::query()->max('id') + 1), 'booking_id' => $b->id, 'type' => $type,
        'status' => $status, 'due_at' => CarbonImmutable::parse($due, AmmanTime::ZONE),
    ]);
}

/** BKG-13 over BKG-07, opened the way the page opens it (with the booking's version). */
function ppWindow(Booking $b, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(PostponeWindow::class, ['bookingId' => $b->id, 'version' => Booking::find($b->id)->version]);
}

/** Postpones with no date, as «تأجيل» does with «بدون موعد حالياً». */
function ppWithoutDate(Booking $b, string $reason = ''): void
{
    ppWindow($b)->set('mode', 'none')->set('reason', $reason)->call('save')->assertDispatched('confirm-postpone')
        ->call('confirmAnswer')->assertDispatched('postpone-closed');
}

it('US-040 AC-1 a confirmed booking with 3 freelancers, postponed with no date: status «مؤجل», the 3 get N-06 and the prep task is held', function () {
    $b = ppEvent();
    ppFreelancer($b, $this->hiba, 'طبالة', '25.000');
    ppFreelancer($b, $this->salma, 'طبالة', '20.000');
    ppFreelancer($b, $this->tarek, 'سائق', '15.000');
    $prep = ppTask($b, WarehouseTaskType::Prep, WarehouseTaskStatus::New, '2027-06-19 10:00');
    $paid = Booking::find($b->id)->paid_fils;

    ppWithoutDate($b, 'سفر العريس');

    $b->refresh();
    expect($b->status)->toBe(BookingStatus::Postponed)
        ->and($b->postponed_without_date)->toBeTrue()
        ->and($b->event_date)->toBeNull()
        ->and($b->starts_at)->toBeNull()
        ->and($b->postponed_from?->format('Y-m-d H:i'))->toBe('2027-06-20 19:00')
        ->and($b->paid_fils)->toBe($paid);   // the deposit stays with the booking (BR-037)

    expect($prep->fresh()->status)->toBe(WarehouseTaskStatus::Suspended)->and($prep->fresh()->due_at)->toBeNull();

    $freelancerTexts = Message::query()->where('template_code', 'N-06')->where('recipient_type', 'freelancer')->get();
    expect($freelancerTexts)->toHaveCount(3)
        ->and($freelancerTexts->first()->body)->toBe('تم تأجيل مناسبة يوم 20/06/2027، وسنبلغكم بالموعد الجديد.');
    expect(Message::query()->where('template_code', 'N-06')->where('recipient_type', 'customer')->count())->toBe(1);
    expect(Message::query()->where('body', 'like', '%سفر%')->exists())->toBeFalse();   // the reason is never sent
});

it('US-040 AC-2 a postponed booking gets a new date: confirmed again, the prep task is new with the tag «معدّلة», the deposit stays', function () {
    $b = ppEvent();
    ppFreelancer($b, $this->hiba, 'طبالة', '25.000');
    $prep = ppTask($b, WarehouseTaskType::Prep, WarehouseTaskStatus::New, '2027-06-19 10:00');
    ppWithoutDate($b);
    $paid = Booking::find($b->id)->paid_fils;

    ppWindow(Booking::find($b->id))->set('mode', 'new')->set('date', '25/07/2027')->set('start', '7:00 م')->set('end', '11:00 م')
        ->call('save')->assertDispatched('confirm-postpone')->call('confirmAnswer')->assertDispatched('postpone-closed');

    $b->refresh();
    expect($b->status)->toBe(BookingStatus::Confirmed)
        ->and($b->postponed_without_date)->toBeFalse()
        ->and($b->event_date->format('Y-m-d'))->toBe('2027-07-25')
        ->and($b->starts_at->format('Y-m-d H:i'))->toBe('2027-07-25 19:00')
        ->and($b->paid_fils)->toBe($paid);

    $prep->refresh();
    expect($prep->status)->toBe(WarehouseTaskStatus::New)
        ->and($prep->is_modified)->toBeTrue()
        ->and($prep->due_at->format('Y-m-d'))->toBe('2027-07-24')   // the day before the event (team decision 6)
        ->and(WarehouseTasks::tags($prep))->toContain('edit');

    expect(Payable::query()->where('booking_id', $b->id)->where('type', 'freelancer')->value('due_date')?->format('Y-m-d'))->toBe('2027-07-25');

    $texts = Message::query()->where('template_code', 'N-06')->where('recipient_type', 'freelancer')->latest('id')->get();
    expect($texts->first()->body)->toBe('تم تأجيل مناسبة يوم 20/06/2027 إلى 25/07/2027 الساعة '.AmmanTime::time('19:00').'.');
});

it('US-040 AC-3 a new date equal to the current one: E-119 shows and nothing is saved', function () {
    $b = ppEvent();
    $version = $b->version;

    // the window opens with the current date and times, so «تأجيل» without a change is the same date
    ppWindow($b)->call('save')->assertHasErrors(['date'])->assertSee(msg('E-119'))->assertNotDispatched('confirm-postpone');

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed)
        ->and(Booking::find($b->id)->version)->toBe($version)
        ->and(Message::count())->toBe(0);
});

it('US-040 AC-4 a henna or sale booking has no postpone action; its date is changed by editing', function () {
    foreach ([BookingType::Henna, BookingType::Sale] as $type) {
        $b = Booking::factory()->create([
            'type' => $type, 'status' => BookingStatus::Confirmed, 'branch_id' => $this->souq->id,
            'created_by' => $this->em->id, 'responsible_user_id' => $this->em->id,
        ]);

        expect(BookingPage::can($b, 'postpone'))->toBeFalse()
            ->and(collect(BookingPage::moreItems($b))->pluck('key'))->not->toContain('postpone');

        Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
            ->call('openPostpone')->assertSet('postponing', false);
    }
});

it('US-040 BKG-13 is refused to the warehouse on every request', function () {
    $b = ppEvent();

    ppWindow($b, $this->wh)->assertForbidden();

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-040 BKG-13 field rules: E-001 when empty, E-005 for a wrong date, E-007 when the end is not after the start, E-009 for a long reason', function () {
    $b = ppEvent();

    ppWindow($b)->set('mode', 'new')->set('date', '')->call('save')->assertHasErrors(['date'])->assertSee(msg('E-001'));
    ppWindow($b)->set('date', '31/02/2027')->call('save')->assertHasErrors(['date'])->assertSee(msg('E-005'));
    ppWindow($b)->set('date', '25/07/2027')->set('end', '6:00 م')->call('save')->assertHasErrors(['end'])->assertSee(msg('E-007'));
    ppWindow($b)->set('reason', str_repeat('س', 256))->call('save')->assertHasErrors(['reason'])->assertSee(msg('E-009', ['الحد' => 255]));

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-040 a booking changed by someone else since the window opened: E-905 shows and nothing is saved', function () {
    $b = ppEvent();
    $window = ppWindow($b)->set('mode', 'none')->call('save');
    Booking::query()->whereKey($b->id)->update(['version' => $b->version + 1]);

    $window->call('confirmAnswer')->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-905'));

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-040 the audit keeps the previous and new dates, the status and the reason', function () {
    $b = ppEvent();
    ppWithoutDate($b, 'سفر العريس');

    $rows = json_encode(AuditLog::query()->where('action', 'update')->get()->pluck('changes'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    expect($rows)->toContain('20/06/2027')
        ->and($rows)->toContain('بدون موعد')
        ->and($rows)->toContain('مؤجل')
        ->and($rows)->toContain('سفر العريس');
});

it('US-040 the warehouse is told: N-18 «عُلّقت» when a task is held, «تم تعديل» when it is re-dated', function () {
    $b = ppEvent();
    $task = ppTask($b, WarehouseTaskType::Prep, WarehouseTaskStatus::New, '2027-06-19 10:00');

    ppWithoutDate($b);
    expect(Notification::query()->where('code', 'N-18')->where('user_id', $this->wh->id)->value('text'))
        ->toBe('عُلّقت مهمة '.$task->number.' حتى يتحدد موعد جديد.');

    ppWindow(Booking::find($b->id))->set('mode', 'new')->set('date', '25/07/2027')->set('start', '7:00 م')->set('end', '11:00 م')
        ->call('save')->call('confirmAnswer');
    expect(Notification::query()->where('code', 'N-18')->where('user_id', $this->wh->id)->latest('id')->value('text'))
        ->toBe('تم تعديل مهمة '.$task->number.': الموعد تغيّر.');
});

it('US-040 the summary shows «أُجّل» with the previous date and the reason', function () {
    $b = ppEvent();
    ppWithoutDate($b, 'سفر العريس');

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertSeeHtml('data-postponed-at')
        ->assertSee('الموعد السابق: 20/06/2027')
        ->assertSee('سفر العريس');
});
