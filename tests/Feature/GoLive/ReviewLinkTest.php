<?php

/*
 * Go-live without WhatsApp (Zeina, 31-12-2026): while no provider is connected N-12 reaches nobody, so BKG-07 has
 * «نسخ رابط التقييم» in its action bar and the staff send the customer's review link themselves. Not in the prototype.
 * - A finished booking with its link and no review yet: the button carries the link N-12 carries, for SA, AD and EM.
 * - No button once the review is in, with no link (no number, or «إرسال رابط التقييم تلقائياً» off), or before the end.
 * - The warehouse never opens BKG-07 (BR-004), so never reads the link.
 * The copying itself runs in a browser: tests/Browser/GoLive/ReviewLinkTest.php.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use App\Support\BookingCompletion;
use App\Support\Reviews;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
    Settings::put('auto_review_link', '1');
});

afterEach(fn () => Settings::forget());

/** A confirmed event of today, paid in full: ready for «تأكيد الانتهاء». */
function rlEvent(): Booking
{
    $b = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2026-12-24', 'starts_at' => '2026-12-24 19:00',
        'ends_at' => '2026-12-24 23:00', 'final_price_fils' => 650_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 650_000]);

    return $b->fresh();
}

/** The same booking after «إنهاء الحجز», finished the way the system finishes it. */
function rlFinished(): Booking
{
    $b = rlEvent();
    BookingCompletion::complete($b, $b->version, test()->em);

    return $b->fresh();
}

/** BKG-07 of the booking, as the given user (the responsible staff member by default). */
function rlPage(Booking $b, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(BookingPage::class, ['booking' => $b->id]);
}

it('go-live: a finished booking has «نسخ رابط التقييم» with the link its N-12 carries', function (Role $role) {
    $b = rlFinished();
    $link = route('review.show', ['token' => $b->review_token]);

    // nothing is connected: the message is only recorded, and its text ends with the same link
    expect(config('services.whatsapp.driver'))->toBe('log')
        ->and($b->status)->toBe(BookingStatus::Completed)
        ->and(Message::query()->where('template_code', 'N-12')->sole()->body)->toEndWith($link);

    $user = $role === Role::EM ? $this->em : User::factory()->role($role)->create();
    $page = rlPage($b, $user)->assertSeeHtml('data-act="review-link"')->assertSee('نسخ رابط التقييم')->assertSee($link);
    expect($page->viewData('reviewLink'))->toBe($link)->and(Reviews::linkFor($b))->toBe($link);

    $this->actingAs($user)->get(route('bkg07', $b))->assertOk()->assertSee('نسخ رابط التقييم');

    // the link opens the customer's review page
    $this->get($link)->assertOk();
})->with([Role::SA, Role::AD, Role::EM]);

it('go-live: once the customer has sent the review, the button and the link are gone from the booking', function () {
    $b = rlFinished();
    rlPage($b)->assertSeeHtml('data-act="review-link"');

    $this->post(route('review.store', ['token' => $b->review_token]), ['stars' => 5])->assertRedirect();

    expect(Review::query()->where('booking_id', $b->id)->count())->toBe(1)->and(Reviews::linkFor($b))->toBeNull();
    $page = rlPage($b)->assertDontSeeHtml('data-act="review-link"')->assertDontSee('نسخ رابط التقييم')->assertDontSee($b->review_token);
    expect($page->viewData('reviewLink'))->toBeNull();
});

it('go-live: no button when the booking has no link: a customer with no number, or «إرسال رابط التقييم تلقائياً» switched off', function () {
    $this->customer->update(['phone' => null, 'whatsapp' => null]);
    $noNumber = rlFinished();

    $this->customer->update(['phone' => '962795550001', 'whatsapp' => '962795550001']);
    Settings::put('auto_review_link', '0');
    $switchedOff = rlFinished();

    foreach ([$noNumber, $switchedOff] as $b) {
        expect($b->status)->toBe(BookingStatus::Completed)->and($b->review_token)->toBeNull()->and(Reviews::linkFor($b))->toBeNull();
        rlPage($b)->assertDontSeeHtml('data-act="review-link"')->assertDontSee('نسخ رابط التقييم');
    }
});

it('go-live: before the booking is finished there is no link and no button', function () {
    $b = rlEvent();

    expect(Reviews::linkFor($b))->toBeNull();
    rlPage($b)->assertSeeHtml('data-act="complete"')->assertDontSeeHtml('data-act="review-link"')->assertDontSee('نسخ رابط التقييم');
});

it('go-live: the warehouse never opens the booking, so never reads its review link', function () {
    $b = rlFinished();
    $wh = User::factory()->role(Role::WH)->create();

    $this->actingAs($wh)->get(route('bkg07', $b))->assertForbidden()->assertDontSee($b->review_token);
    rlPage($b, $wh)->assertForbidden();
});
