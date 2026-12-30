<?php

/*
 * US-037-c · Set costume colours per group and the transport: BKG-07 #33 «لون اللباس للمجموعة» and #34 «تعديل المواصلات»,
 * and BKG-03 #24 and fields 18–19 in step 3. AC-1 to AC-4 are the story's criteria. The other tests pin the review
 * changes: no message for a colour, an AD or staff driver with amount 0 (N-27 when confirmed), N-04 when a driver
 * leaves, and the form keeps its driver until the booking is saved.
 */

use App\Enums\BookingStatus;
use App\Enums\PayableType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\GroupColour;
use App\Livewire\Bookings\TeamAssignment;
use App\Livewire\Bookings\TransportWindow;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\CostumeColor;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Support\BookingTeam;
use App\Support\BookingTransport;
use App\Support\Money;
use Carbon\CarbonImmutable;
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
    $this->driverRole = FreelancerRole::factory()->create(['name' => 'سائق']);
    $this->hiba = Freelancer::factory()->withRole($this->drum, 25_000)->create(['name' => 'هبة', 'whatsapp' => '962791110001']);
    $this->tarek = Freelancer::factory()->withRole($this->driverRole, 15_000)->create(['name' => 'طارق', 'whatsapp' => '962791110002']);
    $this->red = CostumeColor::create(['name' => 'عنابي', 'color' => '#800020', 'sort' => 1, 'is_active' => true]);
    $this->green = CostumeColor::create(['name' => 'أخضر', 'color' => '#2e7d32', 'sort' => 2, 'is_active' => true]);
});

/** A confirmed event on 20/06/2027, 19:00–23:00, unless $attrs says otherwise. */
function transEvent(array $attrs = []): Booking
{
    return Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'venue' => 'قاعة الياسمين', 'final_price_fils' => 650_000, 'paid_fils' => 0,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
}

/** A team row made through BookingTeam::save, as BKG-09 makes it: on a confirmed booking it sends N-02 (or N-27). */
function transTeam(Booking $b, string $kind, int $personId, string $role, string $amount, ?CostumeColor $color = null): BookingAssignment
{
    $raw = ['kind' => $kind, 'person_id' => $personId, 'role' => $role, 'amount' => $amount, 'color_id' => $color?->id, 'note' => null];

    return BookingTeam::save($b, null, $raw, test()->em);
}

/** BKG-07 on the team tab. */
function transPage(Booking $b, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(BookingPage::class, ['booking' => $b->id])->set('tab', 'team');
}

/** BKG-03 for a new event with the date and the branch filled in (step 1). */
function draftFormStep1()
{
    return Livewire::actingAs(test()->em)->test(EventBookingForm::class)
        ->set('branch_id', (string) test()->souq->id)->set('event_type_id', (string) test()->wedding->id)
        ->set('event_date', '20/06/2027');
}

it('US-037-c AC-1 «لون اللباس للمجموعة» gives the checked members one colour at once, with S-001 and no message', function () {
    $b = transEvent();
    $hiba = transTeam($b, 'freelancer', $this->hiba->id, 'طبالة', '25.000');
    $driver = transTeam($b, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    $messagesBefore = Message::count();
    $sentBefore = count($this->wa->sent);

    transPage($b)->call('openColour')->assertSet('colouring', true)
        ->call('applyColour', [$hiba->id, $driver->id], $this->red->id)
        ->assertSet('colouring', false)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('S-001'));

    expect($hiba->fresh()->costume_color_id)->toBe($this->red->id)
        ->and($driver->fresh()->costume_color_id)->toBe($this->red->id)
        ->and(Message::count())->toBe($messagesBefore)
        ->and(count($this->wa->sent))->toBe($sentBefore);
});

it('US-037-c AC-1 the colour window needs a colour and a member: E-001 under the field', function () {
    $b = transEvent();
    $hiba = transTeam($b, 'freelancer', $this->hiba->id, 'طبالة', '25.000');
    $driver = transTeam($b, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    $members = [
        ['id' => $hiba->id, 'name' => 'هبة', 'role' => 'طبالة'],
        ['id' => $driver->id, 'name' => 'طارق', 'role' => 'سائق'],
    ];

    Livewire::actingAs(test()->em)->test(GroupColour::class, ['members' => $members])
        ->call('apply')->assertHasErrors(['colorId'])
        ->set('colorId', (string) $this->green->id)->call('apply')->assertHasNoErrors()
        ->assertDispatched('group-colour-applied', fn ($name, $p) => $p['colorId'] === $this->green->id && $p['ids'] === [$hiba->id, $driver->id]);

    Livewire::actingAs(test()->em)->test(GroupColour::class, ['members' => $members])
        ->set('picked', [])->set('colorId', (string) $this->green->id)->call('apply')->assertHasErrors(['picked']);
});

it('US-037-c AC-1 the colour button needs two assignments, and a completed booking takes no colour', function () {
    $b = transEvent();
    transTeam($b, 'freelancer', $this->hiba->id, 'طبالة', '25.000');
    transPage($b)->call('openColour')->assertSet('colouring', false);

    $done = transEvent();
    $one = transTeam($done, 'freelancer', $this->hiba->id, 'طبالة', '25.000');
    $two = transTeam($done, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    $done->update(['status' => BookingStatus::Completed]); // a closed booking takes no new assignment (E-118)
    transPage($done)->call('applyColour', [$one->id, $two->id], $this->red->id);

    expect($one->fresh()->costume_color_id)->toBeNull()->and($two->fresh()->costume_color_id)->toBeNull();
});

it('US-037-c AC-2 transport «سائق» with no driver chosen: E-001 under the driver field, nothing saved', function () {
    $b = transEvent();

    Livewire::actingAs(test()->em)->test(TransportWindow::class, ['bookingId' => $b->id])
        ->set('type', 'driver')->call('save')
        ->assertHasErrors(['driver'])
        ->assertDispatched('dania-invalid');

    expect($b->fresh()->transport_type)->toBe(TransportType::None)->and($b->fresh()->driver_assignment_id)->toBeNull();

    // BKG-03 field 19: the form keeps the choice and says E-001 on save (no draft is made)
    draftFormStep1()->set('transport_type', 'driver')->call('saveDraft')->assertHasErrors(['transport_key']);
    expect(Booking::query()->where('event_type_id', $this->wedding->id)->where('status', BookingStatus::Draft)->count())->toBe(0);
});

it('US-037-c AC-3 a freelancer chosen as driver opens BKG-09 with the role «سائق»; saving makes his assignment and payable', function () {
    $b = transEvent();
    $key = 'freelancer:'.$this->tarek->id;

    Livewire::actingAs(test()->em)->test(TransportWindow::class, ['bookingId' => $b->id])
        ->set('type', 'driver')->set('driver', $key)->call('save')
        ->assertDispatched('open-driver-assign', fn ($name, $p) => $p['key'] === $key);

    // nothing is saved until BKG-09 is saved
    expect($b->fresh()->transport_type)->toBe(TransportType::None)->and(BookingAssignment::count())->toBe(0);

    transPage($b)->call('openDriverAssign', $key)
        ->assertSet('assigning', true)->assertSet('driverKey', $key);

    Livewire::actingAs(test()->em)->test(TeamAssignment::class, ['bookingId' => $b->id, 'driverKey' => $key])
        ->assertSet('role', 'سائق')
        ->assertSet('personId', $this->tarek->id)
        ->assertSet('amount', Money::forInput(15_000))
        ->call('save')->assertHasNoErrors()->assertDispatched('team-closed');

    $a = BookingAssignment::sole();
    $b->refresh();
    expect($a->freelancer_id)->toBe($this->tarek->id)
        ->and($a->role?->name)->toBe('سائق')
        ->and((int) $a->amount_fils)->toBe(15_000)
        ->and($b->transport_type)->toBe(TransportType::Driver)
        ->and($b->driver_assignment_id)->toBe($a->id)
        ->and($a->payable)->not->toBeNull()
        ->and($a->payable->type)->toBe(PayableType::Freelancer)
        ->and((int) $a->payable->amount_fils)->toBe(15_000)
        ->and(Message::query()->where('template_code', 'N-02')->where('recipient_id', $this->tarek->id)->where('status', Message::LOGGED)->exists())->toBeTrue();
});

it('US-037-c AC-3 an AD or a staff member as driver: an assignment with amount 0, no payable, N-27 when confirmed', function () {
    $b = transEvent();

    Livewire::actingAs(test()->em)->test(TransportWindow::class, ['bookingId' => $b->id])
        ->set('type', 'driver')->set('driver', 'user:'.$this->ad->id)->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('transport-closed');

    $a = BookingAssignment::sole();
    expect($a->person_type)->toBe(PersonType::User)
        ->and($a->user_id)->toBe($this->ad->id)
        ->and($a->role?->name)->toBe('سائق')
        ->and((int) $a->amount_fils)->toBe(0)
        ->and($a->payable_id)->toBeNull()
        ->and($b->fresh()->driver_assignment_id)->toBe($a->id)
        ->and(Notification::query()->where('user_id', $this->ad->id)->where('code', 'N-27')->exists())->toBeTrue();
});

it('US-037-c AC-4 the same driver can serve two bookings at the same time, with no warning', function () {
    $first = transEvent();
    $second = transEvent(['venue' => 'قاعة أخرى']);
    transTeam($first, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    transTeam($second, 'freelancer', $this->tarek->id, 'سائق', '15.000');

    BookingTransport::set($first, TransportType::Driver, 'freelancer:'.$this->tarek->id, $this->em);
    BookingTransport::set($second, TransportType::Driver, 'freelancer:'.$this->tarek->id, $this->em);

    expect($first->fresh()->driver?->freelancer_id)->toBe($this->tarek->id)
        ->and($second->fresh()->driver?->freelancer_id)->toBe($this->tarek->id);
});

it('US-037-c a driver who leaves the team: N-04 is sent and the booking has no driver', function () {
    $b = transEvent();
    $row = transTeam($b, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    BookingTransport::set($b, TransportType::Driver, 'freelancer:'.$this->tarek->id, $this->em);
    expect($b->fresh()->driver_assignment_id)->toBe($row->id);

    transPage($b)->call('removeRow', $row->id);

    expect($b->fresh()->transport_type)->toBe(TransportType::None)
        ->and($b->fresh()->driver_assignment_id)->toBeNull()
        ->and($row->fresh()->trashed())->toBeTrue()
        ->and(Message::query()->where('template_code', 'N-04')->where('recipient_id', $this->tarek->id)->exists())->toBeTrue();
});

it('US-037-c changing the driver removes the old one (N-04) and links the new one', function () {
    $b = transEvent();
    $old = transTeam($b, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    BookingTransport::set($b, TransportType::Driver, 'freelancer:'.$this->tarek->id, $this->em);

    BookingTransport::set($b->fresh(), TransportType::Driver, 'user:'.$this->ad->id, $this->em);

    $b->refresh();
    expect($old->fresh()->trashed())->toBeTrue()
        ->and($b->driver?->user_id)->toBe($this->ad->id)
        ->and(Message::query()->where('template_code', 'N-04')->where('recipient_id', $this->tarek->id)->exists())->toBeTrue();
});

it('US-037-c «بدون» or «تطبيق نقل» takes the driver away with N-04', function () {
    $b = transEvent();
    transTeam($b, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    BookingTransport::set($b, TransportType::Driver, 'freelancer:'.$this->tarek->id, $this->em);

    BookingTransport::set($b->fresh(), TransportType::App, null, $this->em);

    $b->refresh();
    expect($b->transport_type)->toBe(TransportType::App)
        ->and($b->driver_assignment_id)->toBeNull()
        ->and(BookingAssignment::count())->toBe(0)
        ->and(Message::query()->where('template_code', 'N-04')->exists())->toBeTrue();
});

it('US-037-c BKG-03 field 19: a freelancer driver opens BKG-09 with the role «سائق», and the draft keeps him', function () {
    $key = 'freelancer:'.$this->tarek->id;

    draftFormStep1()->set('transport_type', 'driver')->set('transport_key', $key)
        ->assertSet('pending_driver', $key)
        ->assertNotSet('teamWindow', null)
        ->call('saveTeamRow', ['id' => null, 'kind' => 'freelancer', 'person_id' => $this->tarek->id, 'role' => 'سائق', 'amount' => '15.000', 'color_id' => null, 'note' => ''], null)
        ->assertSet('pending_driver', '')
        ->assertSet('transport_key', $key)
        ->call('saveDraft')->assertHasNoErrors();

    $b = Booking::query()->where('event_type_id', $this->wedding->id)->sole();
    expect($b->transport_type)->toBe(TransportType::Driver)
        ->and($b->driver?->freelancer_id)->toBe($this->tarek->id)
        ->and($b->driver?->role?->name)->toBe('سائق')
        ->and(Message::count())->toBe(0);
});

it('US-037-c BKG-03 field 19: a driver not chosen in BKG-09 is not kept', function () {
    $key = 'freelancer:'.$this->tarek->id;

    draftFormStep1()->set('transport_type', 'driver')->set('transport_key', $key)
        ->call('closeTeam')
        ->assertSet('transport_key', '')
        ->assertSet('pending_driver', '');
});

it('US-037-c BKG-03 #24 «لون اللباس للمجموعة» colours the checked rows of the form, saved with the booking', function () {
    $form = draftFormStep1()
        ->call('saveTeamRow', ['id' => null, 'kind' => 'freelancer', 'person_id' => $this->hiba->id, 'role' => 'طبالة', 'amount' => '25.000', 'color_id' => null, 'note' => ''], null)
        ->call('saveTeamRow', ['id' => null, 'kind' => 'freelancer', 'person_id' => $this->tarek->id, 'role' => 'سائق', 'amount' => '15.000', 'color_id' => null, 'note' => ''], null);

    $form->call('openColour')->assertSet('colouring', true)
        ->call('applyColourRows', [0], $this->red->id)->assertSet('colouring', false);

    $team = $form->get('team');
    expect($team[0]['color_id'])->toBe($this->red->id)->and($team[1]['color_id'])->toBeNull();
});

it('US-037-c the team tab and the summary show the transport: «بدون», «تطبيق نقل» or «سائق: الاسم»', function () {
    $b = transEvent();
    transPage($b)->assertSee('المواصلات')->assertSee('بدون');

    transTeam($b, 'freelancer', $this->tarek->id, 'سائق', '15.000');
    BookingTransport::set($b, TransportType::Driver, 'freelancer:'.$this->tarek->id, $this->em);

    transPage($b)->assertSee('سائق: طارق');
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertSeeHtml('data-transport-summary>سائق: طارق');
});

it('US-037-c the warehouse cannot change the transport: every request is refused', function () {
    $b = transEvent();
    $wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'phone' => '962790000009']);

    Livewire::actingAs($wh)->test(TransportWindow::class, ['bookingId' => $b->id])->assertForbidden();

    expect($b->fresh()->transport_type)->toBe(TransportType::None);
});

it('US-037-c the warehouse cannot open the colour window either', function () {
    $wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'phone' => '962790000008']);

    Livewire::actingAs($wh)->test(GroupColour::class, ['members' => []])->assertForbidden();
});
