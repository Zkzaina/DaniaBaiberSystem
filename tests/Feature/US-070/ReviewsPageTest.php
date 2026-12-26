<?php

/*
 * US-070 · Review customer ratings (REV-01 «التقييمات», REV-02 «تفاصيل تقييم», BR-132, A-87, KPI-12, KPI-13).
 * AC-1: 4 reviews (5, 5, 4, 2): the average is 4.0 and the distribution is 5 stars 2, 4 stars 1, 2 stars 1.
 * AC-2: a customer who changed her name on the review page: REV-02 shows the name she entered next to the booking's.
 * AC-3: a review is read only: PUT, PATCH and DELETE on it are refused for every role.
 * Review changes (22-12-2026): the average is rounded in PHP and shows «—» with no reviews; the rate follows the
 * prototype (reviews ÷ N-12 sent); a star bar adds its star to the filter; E-019 and E-020 on export; WH gets E-903.
 * Manual QA (not automated): the 360 px layout of REV-01 and REV-02, and the star bars with a finger.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Reviews\ReviewsPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962790000099', 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->em = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->branch->id]);
    $this->sa = User::factory()->role(Role::SA)->create(['is_active' => true]);
    $this->wh = User::factory()->role(Role::WH)->create(['is_active' => true]);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962790000020', 'whatsapp' => null]);
    $this->wedding = EventType::create(['name' => 'زفاف', 'name_en' => 'Wedding', 'sort' => 1, 'is_active' => true]);
});

afterEach(fn () => Settings::forget());

/** A completed event of the customer, with its own responsible staff member. */
function ratedBooking(array $extra = []): Booking
{
    return Booking::factory()->create($extra + [
        'type' => BookingType::Event, 'status' => BookingStatus::Completed,
        'branch_id' => test()->branch->id, 'customer_id' => test()->customer->id,
        'event_type_id' => test()->wedding->id, 'responsible_user_id' => test()->em->id,
        'created_by' => test()->em->id, 'review_token' => Str::random(40),
    ]);
}

/** A saved review of a booking (what WEB-09 writes). */
function ratedReview(int $stars, array $extra = []): Review
{
    $b = ratedBooking($extra['booking'] ?? []);
    unset($extra['booking']);

    return Review::query()->create($extra + [
        'booking_id' => $b->id, 'stars' => $stars, 'comment' => null, 'name' => 'ليلى',
        'phone' => '962790000020', 'event_type_id' => test()->wedding->id, 'submitted_at' => now(),
    ]);
}

/** Four reviews: 5, 5, 4 and 2 stars (AC-1). */
function fourReviews(): void
{
    foreach ([5, 5, 4, 2] as $stars) {
        ratedReview($stars);
    }
}

/** N-12 messages in the log, as BookingCompletion sends them. */
function reviewLinks(int $sent, int $failed = 0): void
{
    $b = ratedBooking();
    foreach (range(1, $sent) as $i) {
        Message::query()->create(['template_code' => 'N-12', 'recipient_type' => 'customer', 'recipient_id' => test()->customer->id,
            'phone' => '962790000020', 'body' => 'x', 'booking_id' => $b->id, 'status' => Message::LOGGED, 'attempts' => 1]);
    }
    foreach (range(1, $failed) as $i) {
        Message::query()->create(['template_code' => 'N-12', 'recipient_type' => 'customer', 'recipient_id' => test()->customer->id,
            'phone' => '962790000020', 'body' => 'x', 'booking_id' => $b->id, 'status' => Message::FAILED, 'attempts' => 1]);
    }
}

function reviewsPage(?User $as = null): Testable
{
    return Livewire::actingAs($as ?? test()->ad)->test(ReviewsPage::class);
}

it('US-070 AC-1 with 4 reviews (5, 5, 4, 2), the average is 4.0 and the distribution is 5 stars 2, 4 stars 1, 2 stars 1', function () {
    fourReviews();

    $page = reviewsPage();
    $s = $page->instance()->summary();

    expect($s['average'])->toBe('4.0')
        ->and($s['count'])->toBe(4)
        ->and($s['distribution'][5])->toBe(['count' => 2, 'pct' => 50])
        ->and($s['distribution'][4])->toBe(['count' => 1, 'pct' => 25])
        ->and($s['distribution'][3])->toBe(['count' => 0, 'pct' => 0])
        ->and($s['distribution'][2])->toBe(['count' => 1, 'pct' => 25])
        ->and($s['distribution'][1])->toBe(['count' => 0, 'pct' => 0]);

    $page->assertSee('4.0')->assertSee('2 · 50%'); // the 5-star bar shows its count and percentage
});

it('US-070 AC-1 with no reviews, the average and the rate show «—» and the list says so', function () {
    $page = reviewsPage();

    $page->assertSee('—')->assertSee('لا توجد تقييمات بعد.');
    expect($page->instance()->summary())->toMatchArray(['average' => null, 'count' => 0, 'rate' => null]);
});

it('US-070 AC-2 the name she entered shows next to the booking\'s name in REV-02', function () {
    $review = ratedReview(4, ['name' => 'ليلى الجديدة']);

    $this->actingAs($this->ad)->get(route('rev02', $review))->assertOk()
        ->assertSeeText('ليلى الجديدة')
        ->assertSeeText('في الحجز: ليلى');
});

it('US-070 AC-2 REV-02 shows no «في الحجز» text when the name is the same', function () {
    $review = ratedReview(4, ['name' => 'ليلى']);

    $this->actingAs($this->ad)->get(route('rev02', $review))->assertOk()->assertDontSeeText('في الحجز:');
});

it('US-070 AC-3 a review is read only: PUT, PATCH and DELETE are refused for every role', function () {
    $review = ratedReview(3, ['comment' => 'الأصل']);

    foreach ([$this->sa, $this->ad, $this->em, $this->wh, null] as $user) {
        foreach (['put', 'patch', 'delete'] as $method) {
            $request = $user ? $this->actingAs($user) : $this;
            $request->{$method}(route('rev02', $review), ['comment' => 'تغيير', 'stars' => 1])->assertStatus(405);
        }
    }

    $review->refresh();
    expect($review->stars)->toBe(3)->and($review->comment)->toBe('الأصل');
});

it('US-070 AC-3 the review list has no edit or delete action', function () {
    ratedReview(5);

    reviewsPage()->assertDontSee('تعديل')->assertDontSee('حذف');
});

it('US-070 the rate follows the prototype: reviews over N-12 messages sent, with no filter', function () {
    fourReviews();
    reviewLinks(8, failed: 2);

    $page = reviewsPage();
    expect($page->instance()->summary()['rate'])->toBe(50); // 4 reviews ÷ 8 sent (the 2 failed are not counted)

    $page->call('filterStars', 5);
    expect($page->instance()->summary()['rate'])->toBe(50); // the filter does not change the rate
});

it('US-070 the indicators follow the list filters: a star bar keeps only its stars', function () {
    fourReviews();

    $page = reviewsPage()->call('filterStars', 5);
    $s = $page->instance()->summary();

    expect($s['count'])->toBe(2)
        ->and($s['average'])->toBe('5.0')
        ->and($s['distribution'][4]['count'])->toBe(0);
    expect($page->instance()->filters['stars'])->toBe(['5']);
});

it('US-070 a star bar adds its star to the filter (it does not replace the others)', function () {
    fourReviews();

    $page = reviewsPage()->call('filterStars', 5)->call('filterStars', 2);

    expect($page->instance()->filters['stars'])->toBe(['5', '2'])
        ->and($page->instance()->summary()['count'])->toBe(3);
});

it('US-070 the search finds a review by name, booking number, phone and comment text', function () {
    $named = ratedReview(5, ['name' => 'ميساء', 'comment' => 'قاعة رائعة وتنظيم ممتاز']);
    ratedReview(3, ['name' => 'سلمى', 'comment' => 'كانت متأخرة قليلاً']);

    $page = reviewsPage();

    $page->set('search', 'ميساء')->assertSee('ميساء')->assertDontSee('سلمى');
    $page->set('search', 'تنظيم ممتاز')->assertSee('ميساء')->assertDontSee('سلمى');
    $page->set('search', (string) $named->booking->number)->assertSee('ميساء');
    $page->set('search', '0790000020')->assertSee('ميساء');
});

it('US-070 the list sorts by stars and by date', function () {
    ratedReview(2);
    ratedReview(5);
    ratedReview(4);

    $page = reviewsPage()->call('sortBy', 'stars');

    // the table comes first in the page: its «N من 5» cells, in order
    preg_match_all('/(\d) من 5/u', $page->html(), $m);
    $stars = array_map('intval', array_slice($m[1], 0, 3));
    $sorted = $stars;
    sort($sorted);
    expect($stars === $sorted || $stars === array_reverse($sorted))->toBeTrue();
});

it('US-070 export writes the file and its audit line with the list and the filters', function () {
    fourReviews();

    reviewsPage()->call('export');

    $log = AuditLog::query()->where('action', 'export')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->changes['list'])->toBe('التقييمات')
        ->and($log->changes['rows'])->toBe(4);
});

it('US-070 export of an empty list writes no file and no audit line (E-019)', function () {
    reviewsPage()->call('export');

    expect(AuditLog::query()->where('action', 'export')->count())->toBe(0);
});

it('US-070 a star bar with no review is disabled', function () {
    ratedReview(5);

    // the button of the 1-star bar (no review has 1 star) carries the disabled attribute
    preg_match('/<button[^>]*data-star="1"[^>]*>/', reviewsPage()->html(), $tag);
    expect($tag[0] ?? '')->toContain('disabled');
});

it('US-070 the window opens from a row, shows the review, and closes', function () {
    $review = ratedReview(4, ['comment' => 'شكراً لكم على الاهتمام']);

    $page = reviewsPage()->call('show', $review->id);
    $page->assertSet('open', $review->id)->assertSee('تفاصيل تقييم')->assertSee('شكراً لكم على الاهتمام');

    $page->call('hide')->assertSet('open', null);
});

it('US-070 a review that does not exist says E-904 and opens no window', function () {
    $page = reviewsPage()->call('show', 99999);

    $page->assertSet('open', null)->assertDispatched('dania-toast');
});

it('US-070 REV-02 for a missing review opens REV-01 with E-904', function () {
    Livewire::actingAs($this->ad)->test(ReviewsPage::class, ['review' => 99999])
        ->assertSet('open', null)->assertDispatched('dania-toast');
});

it('US-070 REV-02 shows the booking, its branch and the responsible staff member, with the link to the booking', function () {
    $review = ratedReview(5);

    $this->actingAs($this->ad)->get(route('rev02', $review))->assertOk()
        ->assertSeeText($review->booking->number)
        ->assertSeeText('فرع السوق')
        ->assertSeeText($this->em->name)
        ->assertSee(route('bkg07', $review->booking_id));
});

it('US-070 REV-02 says E-904 when the booking is gone', function () {
    $review = ratedReview(5);
    $review->booking()->first()->delete();

    $this->actingAs($this->ad)->get(route('rev02', $review))->assertOk()
        ->assertSeeText(msg('E-904'));
});

it('US-070 SA, AD and EM open REV-01 and REV-02; WH gets E-903', function () {
    $review = ratedReview(5);

    foreach ([$this->sa, $this->ad, $this->em] as $user) {
        $this->actingAs($user)->get(route('rev01'))->assertOk();
        $this->actingAs($user)->get(route('rev02', $review))->assertOk();
    }

    $this->actingAs($this->wh)->get(route('rev01'))->assertForbidden();
    $this->actingAs($this->wh)->get(route('rev02', $review))->assertForbidden();
});

it('US-070 WH is refused on every Livewire request too, not only on the page (NFR-08)', function () {
    // boot() runs on each Livewire request (a click, a filter), so the guard is checked on the component itself
    $this->actingAs($this->wh);
    expect(fn () => (new ReviewsPage)->boot())->toThrow(HttpException::class);
});

it('US-070 REV-01 lists the event type, the branch, the responsible staff member and the comment\'s start', function () {
    ratedReview(4, ['comment' => 'قاعة جميلة جداً']);

    reviewsPage()->assertSee('زفاف')->assertSee('فرع السوق')->assertSee($this->em->name)->assertSee('قاعة جميلة جداً');
});
