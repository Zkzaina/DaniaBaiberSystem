<?php

/*
 * US-042 · Confirm booking completion and send the review link: BKG-15 «تأكيد انتهاء الحجز», a window over BKG-07
 * (action #13 of «المزيد», and the action bar's «تأكيد الانتهاء» when nothing is left and the day has come).
 * AC-1 to AC-5 are the story's criteria. Review changes tested here: E-108 before the event day, the setting «إرسال رابط
 * التقييم تلقائياً» off sends no N-12, the review link opens the placeholder until US-069, and the warehouse is refused.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\CompletionWindow;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Message;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\BookingCompletion;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\Settings;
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
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
    Settings::put('auto_review_link', '1');
});

/** A confirmed event today at 19:00 with the given amount paid (the full price by default). */
function cdEvent(array $attrs = [], ?int $paid = 650_000): Booking
{
    $b = Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2026-12-24', 'starts_at' => '2026-12-24 19:00',
        'ends_at' => '2026-12-24 23:00', 'venue' => 'قاعة الياسمين', 'final_price_fils' => 650_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
    if ($paid !== null && $paid > 0) {
        BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => $paid]);
    }

    return $b->fresh();
}

/** The completion window over BKG-07, opened with the booking's version. */
function cdWindow(Booking $b, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(CompletionWindow::class, ['bookingId' => $b->id, 'version' => Booking::find($b->id)->version]);
}

it('US-042 AC-1 a confirmed event with 0 remaining dated today: «تأكيد الانتهاء» shows in the action bar', function () {
    $b = cdEvent();

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertSeeHtml('data-act="complete"');
    expect(BookingPage::showsComplete($b))->toBeTrue();
});

it('US-042 AC-2 a remaining balance of 50: the balance check shows ✗ with E-107 and «إنهاء الحجز» is disabled', function () {
    $b = cdEvent([], 600_000);

    $html = cdWindow($b)->html();
    expect($html)->toContain(msg('E-107', ['المتبقي' => Money::number(50_000)]))
        ->and($html)->toMatch('/<button[^>]*disabled[^>]*data-save[^>]*>|<button[^>]*data-save[^>]*disabled[^>]*>/');

    cdWindow($b)->call('save')->assertNotDispatched('confirm-complete');
    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-042 AC-3 0 remaining and an unconfirmed return task: W-102 shows and the booking can still be completed', function () {
    $b = cdEvent();
    WarehouseTask::create([
        'number' => 'T-9101', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Return,
        'status' => WarehouseTaskStatus::Awaiting, 'due_at' => CarbonImmutable::parse('2026-12-25 10:00', 'Asia/Amman'),
    ]);

    cdWindow($b)->assertSee('توجد أغراض لم يُؤكَّد إرجاعها')->call('save')->assertDispatched('confirm-complete')
        ->call('confirmAnswer')->assertDispatched('complete-closed');

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Completed)
        ->and(Booking::find($b->id)->completed_at)->not->toBeNull();
});

it('US-042 AC-4 a customer with no number: no message is sent and no review link is created', function () {
    $this->customer->update(['phone' => null, 'whatsapp' => null]);
    $b = cdEvent();

    cdWindow($b)->call('save')->call('confirmAnswer');

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Completed)
        ->and(Booking::find($b->id)->review_token)->toBeNull();
    expect(Message::query()->where('template_code', 'N-12')->count())->toBe(0);
});

it('US-042 AC-5 a completed booking with a customer number and the link on: N-12 with a review link that stays valid until used', function () {
    $b = cdEvent();

    cdWindow($b)->call('save')->call('confirmAnswer');

    $token = Booking::find($b->id)->review_token;
    expect($token)->toHaveLength(40);

    $message = Message::query()->where('template_code', 'N-12')->where('recipient_type', 'customer')->sole();
    expect($message->body)->toBe('شكراً لاختيارك دانيا بيبرس. يسعدنا تقييمك لمناسبتك: '.route('review.show', ['token' => $token]));

    // the link opens for anyone with it, and stays valid (A-88)
    $this->get(route('review.show', ['token' => $token]))->assertOk();
    $this->get(route('review.show', ['token' => $token]))->assertOk();
});

it('US-042 review change: with «إرسال رابط التقييم تلقائياً» off, no N-12 is sent', function () {
    Settings::put('auto_review_link', '0');
    $b = cdEvent();

    cdWindow($b)->call('save')->call('confirmAnswer');

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Completed)
        ->and(Booking::find($b->id)->review_token)->toBeNull();
    expect(Message::query()->where('template_code', 'N-12')->count())->toBe(0);
});

it('US-042 review change: an event before its day shows E-108 and cannot be completed', function () {
    $b = cdEvent(['event_date' => '2026-12-30', 'starts_at' => '2026-12-30 19:00', 'ends_at' => '2026-12-30 23:00']);

    cdWindow($b)->assertSee(msg('E-108'))->call('save')->assertNotDispatched('confirm-complete');
    expect(BookingCompletion::status($b)['blocked'])->toBe('E-108');

    expect(fn () => BookingCompletion::complete($b, $b->version, $this->em))->toThrow(Refusal::class);
    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-042 review change: a henna is dated too (E-108 before its day); a rental has no date check', function () {
    $henna = Booking::factory()->create([
        'type' => BookingType::Henna, 'status' => BookingStatus::Confirmed, 'branch_id' => $this->souq->id,
        'customer_id' => $this->customer->id, 'event_date' => '2026-12-30', 'final_price_fils' => 50_000,
        'created_by' => $this->em->id, 'responsible_user_id' => $this->em->id,
    ]);
    BookingPayment::factory()->create(['booking_id' => $henna->id, 'amount_fils' => 50_000]);   // paid in full: the day is the only check left
    expect(BookingCompletion::status($henna->fresh())['blocked'])->toBe('E-108');
});

it('US-042 the warehouse is refused on every request', function () {
    $b = cdEvent();

    cdWindow($b, $this->wh)->assertForbidden();

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-042 a booking changed by someone else since the window opened: E-905 and nothing is completed', function () {
    $b = cdEvent();
    $window = cdWindow($b)->call('save');
    Booking::query()->whereKey($b->id)->update(['version' => $b->version + 1]);

    $window->call('confirmAnswer')->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-905'));

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-042 the audit keeps «إنهاء» with the warnings that were shown', function () {
    $b = cdEvent();
    WarehouseTask::create([
        'number' => 'T-9102', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Return,
        'status' => WarehouseTaskStatus::Awaiting, 'due_at' => CarbonImmutable::parse('2026-12-25 10:00', 'Asia/Amman'),
    ]);

    cdWindow($b)->call('save')->call('confirmAnswer');

    $log = AuditLog::query()->where('action', 'complete')->where('entity_id', $b->id)->sole();
    expect(json_encode($log->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->toContain('توجد أغراض لم يُؤكَّد إرجاعها');
});

it('US-042 the completed booking takes no more changes: it is not editable any more', function () {
    $b = cdEvent();
    cdWindow($b)->call('save')->call('confirmAnswer');

    expect(BookingPage::can(Booking::find($b->id), 'edit'))->toBeFalse()
        ->and(BookingPage::can(Booking::find($b->id), 'complete'))->toBeFalse();
});

it('US-042 the window shows each check of the prototype with ✓ or ✗, by the type of the booking', function () {
    $keys = fn (Booking $b) => array_column(cdWindow($b)->viewData('checks'), 'ok', 'key');

    expect($keys(cdEvent([], 600_000)))->toBe(['remaining' => false, 'day' => true, 'returns' => true, 'security' => true])
        ->and($keys(cdEvent(['type' => BookingType::Sale])))->toBe(['remaining' => true, 'products' => true])
        ->and($keys(cdEvent(['type' => BookingType::Rental])))->toBe(['remaining' => true, 'returns' => true, 'security' => true]);
});
