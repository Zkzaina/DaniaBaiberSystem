<?php

/*
 * US-037-b · Mark team confirmations and resend failed messages: BKG-07 #30 «تأشير كمؤكد» and #31 «إعادة الإرسال» on a team
 * row and on the messages tab. AC-1 and AC-2 are the story's criteria. AC-3 (a draft sends nothing until it is confirmed)
 * moved to US-037-a, so it is not repeated here. The provider failure is simulated with the WhatsApp fake (review change).
 */

use App\Enums\BookingStatus;
use App\Enums\ConfirmationStatus;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Message;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'phone' => '962790000002', 'branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->drum = FreelancerRole::factory()->create(['name' => 'طبالة']);
    $this->hiba = Freelancer::factory()->withRole($this->drum, 25_000)->create(['name' => 'هبة', 'whatsapp' => '962791110001']);
});

/** A confirmed event booking for 20/06/2027 with one freelancer in its team, unconfirmed unless $attrs says otherwise. */
function confTeam(array $attrs = []): BookingAssignment
{
    $b = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'venue' => 'قاعة الياسمين', 'final_price_fils' => 650_000, 'paid_fils' => 0,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);

    return BookingAssignment::factory()->create(array_merge([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => test()->hiba->id, 'user_id' => null,
        'role_id' => test()->drum->id, 'amount_fils' => 25_000,
    ], $attrs));
}

/** A freelancer message of the booking that failed at the provider. */
function confFailed(BookingAssignment $a, ?string $phone = '962791110001', string $status = Message::FAILED): Message
{
    return Message::create([
        'template_code' => 'N-02', 'recipient_type' => 'freelancer', 'recipient_id' => $a->freelancer_id, 'phone' => $phone,
        'body' => 'مرحباً هبة، تم تعيينك (طبالة).', 'booking_id' => $a->booking_id, 'status' => $status,
        'attempts' => 1, 'failure_reason' => $status === Message::FAILED ? 'تعذّر الاتصال' : null,
    ]);
}

/** BKG-07 on the team tab, as the page opens it. */
function confPage(Booking $b)
{
    return Livewire::actingAs(test()->em)->test(BookingPage::class, ['booking' => $b->id])->set('tab', 'team');
}

it('US-037-b AC-1 «تأشير كمؤكد» shows the assignment as confirmed, with who marked it and when', function () {
    $a = confTeam();

    confPage($a->booking)->assertSee('غير مؤكد')->assertSee('تأشير كمؤكد')
        ->call('confirmAssignment', $a->id)
        ->assertSee('مؤكد')->assertSee('بواسطة ريم')->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === 'تم التأشير كمؤكد.')
        ->assertDontSee('تأشير كمؤكد');

    $a->refresh();
    expect($a->confirmation_status)->toBe(ConfirmationStatus::Confirmed)
        ->and($a->confirmed_by)->toBe(test()->em->id)
        ->and($a->confirmed_at)->not->toBeNull();
});

it('US-037-b AC-2 «إعادة الإرسال» of a failed message sends it again: a new line in the log, the failed one kept, S-124', function () {
    $a = confTeam();
    $failed = confFailed($a);

    confPage($a->booking)->assertSee('فشلت')->assertSee('إعادة الإرسال')
        ->call('resendMessage', $failed->id)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === 'أُعيد إرسال الرسالة.')
        ->assertSee('أُرسلت')
        ->assertDontSee('إعادة الإرسال');

    expect($this->wa->sent)->toHaveCount(1)
        ->and($this->wa->sent[0]['phone'])->toBe('962791110001')
        ->and(Message::query()->where('booking_id', $a->booking_id)->count())->toBe(2)
        ->and($failed->fresh()->status)->toBe(Message::FAILED)
        ->and(Message::query()->where('booking_id', $a->booking_id)->where('status', Message::LOGGED)->value('body'))
        ->toBe($failed->body);
});

it('US-037-b a resend the provider refuses shows E-122 and adds nothing to the log', function () {
    $a = confTeam();
    $failed = confFailed($a);
    $this->wa->refuse = true;

    confPage($a->booking)->call('resendMessage', $failed->id)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === 'تعذّر إرسال الرسالة. حاول لاحقاً.');

    expect(Message::query()->where('booking_id', $a->booking_id)->count())->toBe(1)
        ->and($failed->fresh()->status)->toBe(Message::FAILED);
});

it('US-037-b a message with no number cannot be resent: no button, nothing sent', function () {
    $a = confTeam();
    $noNumber = confFailed($a, null, Message::NO_NUMBER);

    confPage($a->booking)->assertSee('لم تُرسل — لا يوجد رقم')->assertDontSee('إعادة الإرسال')
        ->call('resendMessage', $noNumber->id);

    expect($this->wa->sent)->toHaveCount(0)
        ->and(Message::query()->where('booking_id', $a->booking_id)->count())->toBe(1);
});

it('US-037-b a confirmed assignment shows no «تأشير كمؤكد» button, and a second confirmation changes nothing', function () {
    $a = confTeam(['confirmation_status' => ConfirmationStatus::Confirmed, 'confirmed_by' => test()->em->id, 'confirmed_at' => now()]);

    confPage($a->booking)->assertDontSee('تأشير كمؤكد')->assertSee('بواسطة ريم');

    $when = $a->fresh()->confirmed_at;
    $this->travel(5)->minutes();
    Livewire::actingAs(test()->em)->test(BookingPage::class, ['booking' => $a->booking_id])
        ->call('confirmAssignment', $a->id);

    expect($a->fresh()->confirmed_at->equalTo($when))->toBeTrue();
});

it('US-037-b the messages tab resends a failed message too', function () {
    $a = confTeam();
    $failed = confFailed($a);

    confPage($a->booking)->set('tab', 'messages')
        ->assertSee('إعادة الإرسال')
        ->call('resendMessage', $failed->id);

    expect($this->wa->sent)->toHaveCount(1);
});
