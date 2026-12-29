<?php

/*
 * US-087a · Edit a confirmed or postponed booking (BKG-03 edit mode, the «تعديل» entry on BKG-07 and BKG-01). AC-3 and
 * AC-4 are the criteria of this part; AC-1, AC-2 and AC-5 (change messages, C-113, supplier N-11) are US-087b.
 * Team decisions here: the lines and the team are read only in edit mode (answered 25-12-2026); rental and sale edits
 * stay «قيد البناء»; a saved change sends no message yet.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Bookings\EventBookingForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
});

/** A confirmed event on 20/06/2027, 19:00–23:00, with 600 د.أ final price and 350 د.أ paid. */
function editEvent(array $attrs = []): Booking
{
    return Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'venue' => 'قاعة الياسمين', 'final_price_fils' => 600_000, 'paid_fils' => 350_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
}

/** The BKG-03 form opened on a saved booking, as the «تعديل» entry opens it. */
function editForm(Booking $b)
{
    return Livewire::actingAs(test()->em)->test(EventBookingForm::class, ['booking' => $b]);
}

it('US-087 AC-3 a final price of 600 changed to 550 is saved, and the audit holds 600 and 550 with the user and the time', function () {
    $b = editEvent(['final_price_fils' => 600_000]);

    editForm($b)->set('final_price', '550')->call('saveChanges')
        ->assertHasNoErrors()
        ->assertRedirect(route('bkg07', $b));
    expect(session('toast'))->toBe(['text' => msg('S-103', ['الرقم' => $b->number]), 'kind' => 's']);

    expect($b->fresh()->final_price_fils)->toBe(550_000)
        ->and($b->fresh()->status)->toBe(BookingStatus::Confirmed);

    $line = AuditLog::query()->where('action', 'update')->where('entity_type', Booking::class)->where('entity_id', $b->id)->sole();
    expect($line->user_id)->toBe(test()->em->id)
        ->and($line->created_at)->not->toBeNull()
        ->and(collect($line->changes)->firstWhere('field', 'السعر النهائي'))->toEqualCanonicalizing(['field' => 'السعر النهائي', 'from' => money(600_000), 'to' => money(550_000)]);
});

it('US-087 AC-4 a completed or cancelled booking shows E-118 and opens read-only in BKG-07', function () {
    foreach ([BookingStatus::Completed, BookingStatus::Cancelled] as $status) {
        $b = editEvent(['status' => $status]);

        $this->actingAs(test()->em)->get(route('bkg03', $b))
            ->assertRedirect(route('bkg07', $b))
            ->assertSessionHas('toast', ['text' => msg('E-118'), 'kind' => 'e']);
    }
});

it('US-087 the lines and the team are read only in edit mode, and the change summary is shown without payment fields', function () {
    $b = editEvent();

    $this->actingAs(test()->em)->get(route('bkg03', $b))
        ->assertOk()
        ->assertSee('تعديل الحجز '.$b->number)
        ->assertDontSeeHtml('data-act="add-service"')
        ->assertDontSeeHtml('data-act="assign-form"')
        ->assertDontSeeHtml('data-method=')
        ->assertSee('إدارة الفريق من صفحة الحجز')
        ->assertSeeHtml('data-act="manage-team"');

    editForm($b)->set('venue', 'قاعة الفل')
        ->assertSee('مراجعة التغييرات')
        ->assertSee('قاعة الفل');
});

it('US-087 edit mode saves only the basics and the final price: the status, the creator and the follower stay', function () {
    $b = editEvent();
    $before = [$b->status, $b->created_by, $b->responsible_user_id, $b->number];

    editForm($b)->set('venue', 'قاعة الفل')->call('saveChanges')->assertHasNoErrors();

    $fresh = $b->fresh();
    expect($fresh->venue)->toBe('قاعة الفل')
        ->and([$fresh->status, $fresh->created_by, $fresh->responsible_user_id, $fresh->number])->toBe($before);
});

it('US-087 a postponed event is edited in the same form and keeps its status', function () {
    $b = editEvent(['status' => BookingStatus::Postponed, 'postponed_from' => '2027-06-18', 'postponed_at' => now(), 'postpone_reason' => 'طلب العميل']);

    editForm($b)->set('start', '8:00 م')->call('saveChanges')->assertHasNoErrors();

    expect($b->fresh()->status)->toBe(BookingStatus::Postponed)
        ->and($b->fresh()->starts_at->format('H:i'))->toBe('20:00');
});

it('US-087 E-905 when the booking changed after the form opened: nothing is saved', function () {
    $b = editEvent();
    $form = editForm($b);
    Booking::query()->whereKey($b->id)->update(['version' => $b->version + 1]);

    $form->set('final_price', '550')->call('saveChanges')
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-905'));

    expect($b->fresh()->final_price_fils)->toBe(600_000);
});

it('US-087 the draft actions are refused on a confirmed booking, so a draft save cannot change it', function () {
    $b = editEvent();

    editForm($b)->set('venue', 'قاعة الفل')->call('saveDraft');

    expect($b->fresh()->venue)->toBe('قاعة الياسمين')
        ->and($b->fresh()->status)->toBe(BookingStatus::Confirmed);
});

it('US-087 E-021 and no save when a required confirmation field is empty', function () {
    $b = editEvent();

    editForm($b)->set('venue', '')->call('saveChanges')->assertHasErrors(['venue']);

    expect($b->fresh()->venue)->toBe('قاعة الياسمين');
});

it('US-087 the «تعديل» entry on BKG-07 and BKG-01 opens the event form for confirmed and postponed events, and the henna form for henna', function () {
    $event = editEvent();
    $postponed = editEvent(['status' => BookingStatus::Postponed]);
    $henna = Booking::factory()->create(['type' => BookingType::Henna, 'status' => BookingStatus::Confirmed, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id]);

    expect(BookingsPage::editUrl($event))->toBe(route('bkg03', $event->id))
        ->and(BookingsPage::editUrl($postponed))->toBe(route('bkg03', $postponed->id))
        ->and(BookingsPage::editUrl($henna))->toBe(route('bkg04', $henna->id));

    $this->actingAs(test()->em)->get(route('bkg07', $event))
        ->assertSeeHtml('data-act="edit" href="'.route('bkg03', $event->id).'"');
});

it('US-087 a postponed event with no date is not edited here: its date is set in BKG-13 first (US-040)', function () {
    $b = editEvent(['status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'event_date' => null, 'starts_at' => null, 'ends_at' => null, 'postponed_from' => '2027-06-18', 'postponed_at' => now(), 'postpone_reason' => 'طلب العميل']);

    expect(BookingsPage::editUrl($b))->toBeNull();
    $this->actingAs(test()->em)->get(route('bkg03', $b))->assertRedirect(route('bkg07', $b));
});

it('US-087 a rental and a sale are edited in their own forms, and completed bookings have no edit entry', function () {
    $rental = Booking::factory()->rental()->create(['status' => BookingStatus::Confirmed, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id]);
    $done = editEvent(['status' => BookingStatus::Completed]);

    expect(BookingsPage::editUrl($rental))->toBe(route('bkg05', $rental->id))
        ->and(BookingsPage::editUrl($done))->toBeNull();
});
