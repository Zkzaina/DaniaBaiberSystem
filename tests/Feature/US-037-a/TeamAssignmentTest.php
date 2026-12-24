<?php

/*
 * US-037-a · Assign, edit and remove team members: BKG-09, and the team of BKG-07 (#27–#29) and BKG-03 step 3 (#21–#23).
 * AC-1 to AC-6 are the story's criteria. The other tests pin the review changes: E-113 also in the database, E-123, no
 * message on an edit, no payable on a draft or at 0, and the form keeps its team until the booking is saved.
 */

use App\Enums\BookingStatus;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\TeamAssignment;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\CostumeColor;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payable;
use App\Models\User;
use App\Support\BookingTeam;
use App\Support\Money;
use App\Support\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'المديرة', 'phone' => '962790000001']);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'phone' => '962790000002']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->drum = FreelancerRole::factory()->create(['name' => 'طبالة']);
    $this->hiba = Freelancer::factory()->withRole($this->drum, 25_000)->create(['name' => 'هبة', 'whatsapp' => '962791110001']);
    $this->red = CostumeColor::create(['name' => 'عنابي', 'color' => '#800020', 'sort' => 1, 'is_active' => true]);
});

/** An event booking for 20/06/2027 19:00–23:00 (confirmed unless $attrs says otherwise). */
function teamEvent(array $attrs = []): Booking
{
    return Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'venue' => 'قاعة الياسمين', 'map_url' => 'https://maps.app.goo.gl/irbid', 'final_price_fils' => 650_000, 'paid_fils' => 0,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
}

/** BKG-09 over a saved booking (from BKG-07), for a new assignment or for $a. */
function teamWindow(Booking $b, ?BookingAssignment $a = null, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(TeamAssignment::class, ['bookingId' => $b->id, 'assignmentId' => $a?->id]);
}

/** Assigns the freelancer with the usual fee of «طبالة» (25 د.أ). */
function assignHiba(Booking $b): void
{
    teamWindow($b)->call('pick', test()->hiba->id)->call('save')->assertHasNoErrors();
}

it('US-037-a AC-1 a role typed in BKG-09 is added to the list of roles and to the freelancer\'s file', function () {
    $b = teamEvent(['status' => BookingStatus::Draft]);

    teamWindow($b)->call('pick', test()->hiba->id)->set('role', 'دبكة')->set('amount', '20')
        ->call('save')->assertHasNoErrors()->assertDispatched('team-closed');

    $role = FreelancerRole::where('name', 'دبكة')->first();
    expect($role)->not->toBeNull()
        ->and(test()->hiba->roles()->where('freelancer_roles.id', $role->id)->exists())->toBeTrue()
        ->and(BookingAssignment::where('booking_id', $b->id)->value('role_id'))->toBe($role->id);
});

it('US-037-a AC-2 the usual fee of the chosen role fills the amount, and the amount can be changed', function () {
    $b = teamEvent(['status' => BookingStatus::Draft]);

    teamWindow($b)->call('pick', test()->hiba->id)->set('amount', '')->set('role', 'طبالة')->call('fillAmount')->assertSet('amount', Money::forInput(25_000))
        ->set('amount', '30')->call('save')->assertHasNoErrors();

    expect(BookingAssignment::where('booking_id', $b->id)->value('amount_fils'))->toBe(30_000);
});

it('US-037-a AC-3 the same person with the same role on this booking gives E-113', function () {
    $b = teamEvent(['status' => BookingStatus::Draft]);
    assignHiba($b);

    $w = teamWindow($b)->call('pick', test()->hiba->id)->call('save')->assertHasErrors(['role']);

    expect($w->errors()->get('role'))->toBe([msg('E-113', ['الاسم' => 'هبة'])])
        ->and(BookingAssignment::where('booking_id', $b->id)->count())->toBe(1);
});

it('US-037-a AC-4 assigning a freelancer on a confirmed booking sends N-02 at once, and his payable is due on the event date', function () {
    $b = teamEvent();

    teamWindow($b)->call('pick', test()->hiba->id)->call('save')->assertHasNoErrors()->assertDispatched('team-closed');

    $n02 = Message::where('template_code', 'N-02')->sole();
    expect($n02->recipient_type)->toBe(PersonType::Freelancer->value)
        ->and($n02->recipient_id)->toBe(test()->hiba->id)
        ->and($n02->booking_id)->toBe($b->id)
        ->and($n02->status)->toBe(Message::LOGGED)
        ->and($n02->body)->toContain('مرحباً هبة')->toContain('20/06/2027')->toContain('قاعة الياسمين')
        ->and(test()->wa->sent)->toHaveCount(1);

    $p = Payable::where('booking_id', $b->id)->sole();
    expect($p->type)->toBe(PayableType::Freelancer)
        ->and($p->freelancer_id)->toBe(test()->hiba->id)
        ->and($p->status)->toBe(PayableStatus::Due)
        ->and($p->due_date->toDateString())->toBe('2027-06-20')
        ->and($p->amount_fils)->toBe(25_000)
        ->and(BookingAssignment::where('booking_id', $b->id)->value('payable_id'))->toBe($p->id);
});

it('US-037-a AC-5 removing a freelancer from a confirmed booking (C-105) sends N-04 and cancels his unpaid payable', function () {
    $b = teamEvent();
    assignHiba($b);
    $a = BookingAssignment::where('booking_id', $b->id)->sole();

    Livewire::actingAs(test()->em)->test(BookingPage::class, ['booking' => $b->id])->call('removeRow', $a->id);

    expect(BookingAssignment::withTrashed()->find($a->id)->trashed())->toBeTrue()
        ->and(Payable::where('booking_id', $b->id)->sole()->status)->toBe(PayableStatus::Cancelled)
        ->and(Message::where('template_code', 'N-04')->sole()->recipient_id)->toBe(test()->hiba->id);
});

it('US-037-a AC-6 an internal user assigned to a confirmed booking gets N-27 in the app and on WhatsApp; no amount, no payable', function () {
    $b = teamEvent();

    teamWindow($b)->call('setKind', PersonType::User->value)->call('pick', test()->ad->id)
        ->set('role', 'تنسيق')->call('save')->assertHasNoErrors();

    expect(Notification::where('user_id', test()->ad->id)->where('code', 'N-27')->exists())->toBeTrue()
        ->and(Message::where('template_code', 'N-27')->where('recipient_id', test()->ad->id)->exists())->toBeTrue()
        ->and(Payable::where('booking_id', $b->id)->count())->toBe(0);
});

/* ---------- the review changes and the rules of BKG-09 ---------- */

it('US-037-a a draft gets no message and no payable when a person is assigned; the message waits for the confirmation', function () {
    $b = teamEvent(['status' => BookingStatus::Draft]);

    teamWindow($b)->call('pick', test()->hiba->id)->call('save')->assertHasNoErrors();

    expect(Message::count())->toBe(0)->and(Payable::count())->toBe(0)
        ->and(BookingAssignment::where('booking_id', $b->id)->value('payable_id'))->toBeNull();
});

it('US-037-a the amount of a freelancer is required (E-001); a user\'s defaults to 0 and makes no payable', function () {
    $b = teamEvent(['status' => BookingStatus::Draft]);
    $w = teamWindow($b)->call('pick', test()->hiba->id)->set('amount', '')->call('save')->assertHasErrors(['amount']);
    expect($w->errors()->get('amount'))->toBe([msg('E-001')]);

    teamWindow($b)->call('setKind', PersonType::User->value)->call('pick', test()->ad->id)->set('role', 'تنسيق')->call('save')->assertHasNoErrors();
    expect(BookingAssignment::where('booking_id', $b->id)->where('person_type', PersonType::User->value)->value('amount_fils'))->toBe(0);
});

it('US-037-a E-123 a paid amount cannot change: the difference is entered as a separate entry', function () {
    $b = teamEvent();
    assignHiba($b);
    $a = BookingAssignment::where('booking_id', $b->id)->sole();
    Payable::where('id', $a->payable_id)->update(['paid_fils' => 10_000]);

    $w = teamWindow($b, $a)->set('amount', '30')->call('save')->assertHasErrors(['amount']);

    expect($w->errors()->get('amount'))->toBe([msg('E-123')])
        ->and(Payable::where('id', $a->payable_id)->value('amount_fils'))->toBe(25_000);
});

it('US-037-a an edit of role, amount, colour or note saves without a message, and the unpaid payable follows the amount', function () {
    $b = teamEvent();
    assignHiba($b);
    $a = BookingAssignment::where('booking_id', $b->id)->sole();
    $messages = Message::count();

    teamWindow($b, $a)->set('amount', '30')->set('colorId', (string) test()->red->id)->set('note', 'تصل ٨ المسا')
        ->call('save')->assertHasNoErrors();

    $a->refresh();
    expect(Message::count())->toBe($messages)
        ->and($a->amount_fils)->toBe(30_000)->and($a->costume_color_id)->toBe(test()->red->id)->and($a->note)->toBe('تصل ٨ المسا')
        ->and(Payable::find($a->payable_id)->amount_fils)->toBe(30_000);
});

it('US-037-a removing an assignment on a draft sends nothing, since no message was sent', function () {
    $b = teamEvent(['status' => BookingStatus::Draft]);
    teamWindow($b)->call('pick', test()->hiba->id)->call('save');
    $a = BookingAssignment::where('booking_id', $b->id)->sole();

    Livewire::actingAs(test()->em)->test(BookingPage::class, ['booking' => $b->id])->call('removeRow', $a->id);

    expect(BookingAssignment::withTrashed()->find($a->id)->trashed())->toBeTrue()
        ->and(Message::where('template_code', 'N-04')->count())->toBe(0);
});

it('US-037-a E-113 is also kept by the database: the same person and role cannot be stored twice, and a removed row does not block', function () {
    $b = teamEvent(['status' => BookingStatus::Draft]);
    $row = [
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer->value, 'freelancer_id' => test()->hiba->id,
        'role_id' => $this->drum->id, 'amount_fils' => 0, 'confirmation_status' => 'unconfirmed',
    ];
    $first = BookingAssignment::create($row);

    expect(fn () => BookingAssignment::create($row))->toThrow(UniqueConstraintViolationException::class);

    $first->delete();
    BookingAssignment::create($row);
    expect(BookingAssignment::where('booking_id', $b->id)->count())->toBe(1);
});

it('US-037-a confirming a draft sends N-02 and N-27 to its team, makes a payable above 0 and none at 0', function () {
    $b = teamEvent(['status' => BookingStatus::Draft, 'final_price_fils' => 500_000]);
    BookingTeam::syncDraft($b, [
        ['id' => null, 'kind' => PersonType::Freelancer->value, 'person_id' => test()->hiba->id, 'role' => 'طبالة', 'amount' => '25', 'color_id' => (string) test()->red->id, 'note' => 'تحضر قبل الساعة ٦'],
        ['id' => null, 'kind' => PersonType::User->value, 'person_id' => test()->ad->id, 'role' => 'تنسيق', 'amount' => '', 'color_id' => '', 'note' => ''],
    ], test()->em);
    expect(Message::count())->toBe(0);

    PaymentRecorder::record($b->id, [
        'amount' => 100_000, 'method' => PaymentMethod::Cash, 'branch_id' => $b->branch_id,
        'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => test()->em->id, 'reference_no' => null, 'note' => null,
    ], test()->em);

    expect($b->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and(Message::where('template_code', 'N-02')->sole()->body)->toContain('لون اللباس: عنابي')->toContain('الأجر: 25')
        ->and(BookingAssignment::where('booking_id', $b->id)->where('person_type', PersonType::Freelancer->value)->value('note'))->toBe('تحضر قبل الساعة ٦')
        ->and(Payable::where('type', PayableType::Freelancer)->sole()->amount_fils)->toBe(25_000)
        ->and(Payable::where('type', PayableType::UserAssignment)->count())->toBe(0)
        ->and(Notification::where('user_id', test()->ad->id)->where('code', 'N-27')->count())->toBe(1);
});

it('US-037-a BKG-03 step 3: a row from BKG-09 stays with the form until the booking is saved; nothing is sent yet', function () {
    $row = ['id' => null, 'kind' => PersonType::Freelancer->value, 'person_id' => test()->hiba->id, 'role' => 'طبالة', 'amount' => '25', 'color_id' => '', 'note' => ''];

    $form = Livewire::actingAs(test()->em)->test(EventBookingForm::class)
        ->call('openTeam')->assertSet('teamWindow', ['index' => null, 'prefill' => []])
        ->call('saveTeamRow', $row, null)->assertSet('team', [$row])->assertSet('teamWindow', null);

    expect(Message::count())->toBe(0)->and(BookingAssignment::count())->toBe(0);

    $form->call('removeTeamRow', 0)->assertSet('team', []);
});

it('US-037-a BKG-09 from BKG-03 checks the row against the other rows of the form (E-113) and hands it back', function () {
    $others = [['kind' => PersonType::Freelancer->value, 'person_id' => test()->hiba->id, 'role' => 'طبالة']];

    Livewire::actingAs(test()->em)->test(TeamAssignment::class, ['others' => $others])
        ->call('pick', test()->hiba->id)->call('save')->assertHasErrors(['role']);

    Livewire::actingAs(test()->em)->test(TeamAssignment::class, ['others' => $others])
        ->call('pick', test()->hiba->id)->set('role', 'دبكة')->set('amount', '20')->call('save')
        ->assertHasNoErrors()->assertDispatched('team-row-saved');
});

it('US-037-a BKG-07 opens BKG-09 over the page from «تعيين شخص», and «تعديل» opens it on the assignment', function () {
    $b = teamEvent();
    assignHiba($b);
    $a = BookingAssignment::where('booking_id', $b->id)->sole();

    Livewire::actingAs(test()->em)->test(BookingPage::class, ['booking' => $b->id])->call('assign')
        ->assertSet('assigning', true)->assertSet('assignmentId', null)
        ->call('closeAssign')->call('assign', $a->id)->assertSet('assignmentId', $a->id)->assertSet('assigning', true);
});
