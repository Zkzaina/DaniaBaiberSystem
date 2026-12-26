<?php

/*
 * US-069 · Leave a rating after the event (WEB-09, N-24, BR-131, BR-132, A-87, A-88).
 * AC-1: a review link not yet used, submitted without stars: E-740 shows and nothing is saved.
 * AC-2: a submitted review, the link opened again: W-740 shows and no form.
 * AC-3: 3 stars submitted: the review is saved with its values, and N-24 reaches the responsible staff member and every manager.
 * The REV-01 listing is US-070's (its test is there). English texts and the «English» button are manual QA (the browser).
 * Review changes: a wrong link shows E-741; one review per booking (a second submit shows W-740); a rate limit of 10 requests
 * a minute per link and address (NFR-09, to approve); the booking is not changed; the audit line's actor is the customer
 * through the link.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Notification;
use App\Models\Review;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962790000099', 'is_active' => true]);
    $this->am = User::factory()->role(Role::AD)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->em = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->other = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962790000020', 'whatsapp' => null]);
    $this->wedding = EventType::create(['name' => 'زفاف', 'name_en' => 'Wedding', 'sort' => 1, 'is_active' => true]);
});

afterEach(fn () => Settings::forget());

/** A completed event of the customer, with its review link (N-12 gives it). */
function reviewBooking(array $extra = []): Booking
{
    return Booking::factory()->create($extra + [
        'type' => BookingType::Event, 'status' => BookingStatus::Completed,
        'branch_id' => test()->branch->id, 'customer_id' => test()->customer->id,
        'event_type_id' => test()->wedding->id, 'responsible_user_id' => test()->em->id,
        'created_by' => test()->em->id,
        'review_token' => Str::random(40),
    ]);
}

/** The values of a valid form: 3 stars and the details. */
function reviewForm(array $extra = []): array
{
    return $extra + [
        'stars' => 3,
        'comment' => 'الصالة كانت حلوة والتنظيم ممتاز.',
        'name' => 'ليلى الحمدان',
        'phone' => '0791234567',
        'event_type_id' => test()->wedding->id,
    ];
}

it('US-069 AC-1 a link not yet used, submitted without stars: E-740 shows and nothing is saved', function () {
    $b = reviewBooking();

    $this->followingRedirects()->post('/review/'.$b->review_token, reviewForm(['stars' => null]))
        ->assertSeeText('اختر عدد النجوم.');

    expect(Review::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('entity_type', 'review')->count())->toBe(0);
});

it('US-069 AC-2 a submitted review, the link opened again: W-740 shows and no form', function () {
    $b = reviewBooking();
    // the browser follows the redirect after the submit (S-740 once); a later visit to the link is the W-740 state
    $this->followingRedirects()->post('/review/'.$b->review_token, reviewForm())
        ->assertSeeText('شكراً لك! وصلنا تقييمك.');

    $this->get('/review/'.$b->review_token)
        ->assertOk()
        ->assertSeeText('وصلنا تقييمك لهذا الحجز مسبقاً، شكراً لك.')
        ->assertDontSeeHtml('name="stars"');
});

it('US-069 AC-3 3 stars: the review is saved with its values, and N-24 reaches the responsible staff member and every manager', function () {
    $b = reviewBooking();
    $before = $b->fresh()->only(['status', 'final_price_fils', 'responsible_user_id', 'event_type_id', 'version']);

    $this->post('/review/'.$b->review_token, reviewForm())->assertRedirect();

    $review = Review::query()->sole();
    expect($review->booking_id)->toBe($b->id)
        ->and($review->stars)->toBe(3)
        ->and($review->comment)->toBe('الصالة كانت حلوة والتنظيم ممتاز.')
        ->and($review->name)->toBe('ليلى الحمدان')
        ->and($review->phone)->toBe('962791234567')
        ->and($review->event_type_id)->toBe($this->wedding->id)
        ->and($review->submitted_at)->not->toBeNull();

    $notified = Notification::query()->where('code', 'N-24')->pluck('user_id')->sort()->values()->all();
    expect($notified)->toEqualCanonicalizing([$this->em->id, $this->am->id])
        ->and(Notification::query()->where('code', 'N-24')->where('user_id', $this->em->id)->value('text'))
        ->toBe('تقييم جديد: 3 من 5 للحجز '.$b->number.'.');

    expect($b->fresh()->only(['status', 'final_price_fils', 'responsible_user_id', 'event_type_id', 'version']))->toBe($before);
});

it('US-069 a wrong link shows E-741 with «زوروا موقعنا»', function () {
    $this->get('/review/'.Str::random(40))
        ->assertNotFound()
        ->assertSeeText('هذا الرابط غير صالح.')
        ->assertSeeText('زوروا موقعنا');
});

it('US-069 the thank-you state shows S-740 right after a submit', function () {
    $b = reviewBooking();

    $this->followingRedirects()->post('/review/'.$b->review_token, reviewForm())
        ->assertSeeText('شكراً لك! وصلنا تقييمك.');
});

it('US-069 the form starts with the booking’s customer and event type', function () {
    $b = reviewBooking();

    $this->get('/review/'.$b->review_token)
        ->assertOk()
        ->assertSeeHtml('value="ليلى"')
        ->assertSeeHtml('value="079 000 0020"')
        ->assertSeeHtml('<option value="'.$this->wedding->id.'" selected');
});

it('US-069 a wrong phone shows E-002 and a comment over 1000 characters shows E-009', function () {
    $b = reviewBooking();

    $this->followingRedirects()->post('/review/'.$b->review_token, reviewForm(['phone' => '12345']))
        ->assertSeeText('رقم الهاتف غير صحيح.');
    $this->followingRedirects()->post('/review/'.$b->review_token, reviewForm(['comment' => str_repeat('ا', 1001)]))
        ->assertSeeText('النص أطول من المسموح (1000 حرفاً).');

    expect(Review::query()->count())->toBe(0);
});

it('US-069 a second submit at the same time keeps one review and shows W-740', function () {
    $b = reviewBooking();
    $this->post('/review/'.$b->review_token, reviewForm(['stars' => 5]));

    $this->followingRedirects()->post('/review/'.$b->review_token, reviewForm(['stars' => 1]))
        ->assertSeeText('وصلنا تقييمك لهذا الحجز مسبقاً، شكراً لك.');

    expect(Review::query()->count())->toBe(1)
        ->and(Review::query()->value('stars'))->toBe(5);
});

it('US-069 the audit line of a review is written by the customer through the link', function () {
    $b = reviewBooking();
    $this->post('/review/'.$b->review_token, reviewForm());

    $line = AuditLog::query()->where('entity_type', (new Review)->getMorphClass())->sole();
    expect($line->actor_type)->toBe('customer')
        ->and($line->user_id)->toBeNull()
        ->and($line->action)->toBe('create');
});

it('US-069 a link makes at most 10 requests a minute: the 11th shows E-900', function () {
    $b = reviewBooking();
    for ($i = 0; $i < 10; $i++) {
        $this->get('/review/'.$b->review_token)->assertOk();
    }

    $this->get('/review/'.$b->review_token)
        ->assertStatus(429)
        ->assertSeeText('حدث خطأ غير متوقع. حاول مرة أخرى.');

    RateLimiter::clear('review|'.$b->review_token.'|127.0.0.1');
});

it('US-069 the page is not indexed and is not in the sitemap', function () {
    $b = reviewBooking();

    $this->get('/review/'.$b->review_token)->assertSeeHtml('<meta name="robots" content="noindex">');
    $this->get('/sitemap.xml')->assertDontSee($b->review_token);
});

it('US-069 the link of N-24 opens REV-02 for a manager (its window, built in US-070)', function () {
    $b = reviewBooking();
    $this->post('/review/'.$b->review_token, reviewForm());

    $link = Notification::query()->where('code', 'N-24')->where('user_id', $this->am->id)->value('link');
    expect($link)->toContain('/reviews/');

    $this->actingAs($this->am)->get($link)->assertOk()->assertSeeText('تفاصيل تقييم')->assertDontSeeText('قيد البناء');
});
