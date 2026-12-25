<?php

/*
 * US-044-a · Copy a booking to a new date: BKG-17 «نسخ الحجز» (BR-03A, WF-22), opened from BKG-07 «المزيد» #16 and the
 * BKG-01 row menu #15. A henna or a sale opens its create form pre-filled instead (review change 22-12-2026).
 * AC-1 to AC-3 are the story's criteria; the other tests are the rules around them.
 */

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Livewire\Bookings\CopyWindow;
use App\Livewire\Bookings\HennaBookingForm;
use App\Livewire\Bookings\SaleBookingForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\BookingSecurity;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Message;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingCopy;
use App\Support\BookingTeam;
use App\Support\PaymentRecorder;
use App\Support\Refusal;
use App\Support\SecurityDeposits;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Thursday 24 Dec 2026: the copy goes to Friday 25 Dec
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ليان', 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'branch_id' => $this->souq->id]);
    $this->henna = EventType::create(['name' => 'حنة', 'sort' => 1, 'is_active' => true]);
    $this->wedding = EventType::create(['name' => 'عرس', 'sort' => 2, 'is_active' => true]);
    $this->customer = Customer::create(['name' => 'ريم', 'phone' => '0790000001']);
});

/** A henna-day event of 200 JOD on Thursday, with a 50 JOD deposit paid and a team member. */
function hennaEvent(): Booking
{
    $b = Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'event_type_id' => test()->henna->id,
        'event_date' => '2026-12-24', 'starts_at' => '2026-12-24 18:00', 'ends_at' => '2026-12-24 23:00',
        'customer_id' => test()->customer->id, 'venue' => 'قاعة الزهرة', 'map_url' => 'https://maps.example/zahra',
        'final_price_fils' => 200_000, 'created_by' => test()->ad->id, 'responsible_user_id' => test()->ad->id,
    ]);
    PaymentRecorder::record($b->id, [
        'amount' => 50_000, 'method' => PaymentMethod::Cash, 'branch_id' => test()->souq->id,
        'paid_at' => CarbonImmutable::parse('2026-12-23 09:00', AmmanTime::ZONE), 'received_by' => test()->ad->id,
        'reference_no' => null, 'note' => null,
    ], test()->ad);
    BookingTeam::syncDraft($b->fresh(), [['id' => null, 'kind' => 'user', 'person_id' => test()->em->id, 'role' => 'مصورة', 'amount' => '', 'color_id' => null, 'note' => '']], test()->ad);

    return $b->fresh();
}

/** The copy's data as the window sends it, for a copy of the given source. */
function copyData(array $over = []): array
{
    return array_merge([
        'new_date' => CarbonImmutable::parse('2026-12-25', AmmanTime::ZONE), 'start' => null, 'end' => null,
        'event_type_id' => test()->wedding->id, 'lines' => true, 'team' => true, 'elements' => true,
    ], $over);
}

test('US-044-a AC-1 a henna on Thursday with a deposit is copied to Friday as «عرس»: a new draft with the same customer, venue and team, without payment, and no message before it is confirmed', function () {
    $src = hennaEvent();
    $messagesBefore = Message::count();   // the source's own team message (it is confirmed) is not the copy's

    $copy = BookingCopy::create($src, copyData(), $this->ad);

    expect($copy->status)->toBe(BookingStatus::Draft)
        ->and($copy->customer_id)->toBe($this->customer->id)
        ->and($copy->venue)->toBe('قاعة الزهرة')
        ->and($copy->map_url)->toBe('https://maps.example/zahra')
        ->and($copy->event_type_id)->toBe($this->wedding->id)
        ->and($copy->event_date->toDateString())->toBe('2026-12-25')
        ->and($copy->final_price_fils)->toBe(200_000)
        ->and($copy->assignments()->pluck('user_id')->all())->toBe([$this->em->id])   // the same team
        ->and(BookingPayment::where('booking_id', $copy->id)->count())->toBe(0)        // no payment
        ->and(BookingSecurity::where('booking_id', $copy->id)->count())->toBe(0)
        ->and(Message::count())->toBe($messagesBefore);                                // no message before confirmation
});

test('US-044-a AC-2 a copy gets a new number and opens in its form', function () {
    $src = hennaEvent();

    Livewire::actingAs($this->ad)->test(CopyWindow::class, ['booking' => $src])
        ->set('new_date', '25/12/2026')
        ->set('event_type_id', (string) $this->wedding->id)
        ->call('save')
        ->assertHasNoErrors();

    $copy = Booking::where('copied_from_id', $src->id)->firstOrFail();
    expect($copy->number)->not->toBe($src->number)
        ->and($copy->number)->toStartWith('DB-2026-');

    $this->actingAs($this->ad)->get(route('bkg03', ['booking' => $copy->id, 'step' => 4]))
        ->assertOk()
        ->assertSee($copy->number);
});

test('US-044-a AC-3 a cancelled or completed booking offers «نسخ الحجز» in its «المزيد» menu', function (BookingStatus $status) {
    $b = Booking::factory()->event()->create([
        'branch_id' => $this->souq->id, 'status' => $status, 'event_type_id' => $this->henna->id, 'event_date' => '2026-12-20',
        'final_price_fils' => 100_000, 'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id,
    ]);

    $this->actingAs($this->ad)->get(route('bkg07', $b->id))->assertOk()->assertSee('نسخ الحجز');
})->with([BookingStatus::Cancelled, BookingStatus::Completed]);

test('US-044-a copying a rental moves its pickup and return by the same days', function () {
    $rental = Booking::factory()->rental()->create([
        'branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed,
        'delivery_at' => '2026-12-24 10:00', 'return_at' => '2026-12-26 10:00',
        'starts_at' => '2026-12-24 10:00', 'ends_at' => '2026-12-26 10:00', 'final_price_fils' => 50_000,
        'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id,
    ]);

    $copy = BookingCopy::create($rental, copyData(['new_date' => CarbonImmutable::parse('2026-12-28', AmmanTime::ZONE), 'event_type_id' => null, 'team' => false, 'elements' => false]), $this->ad);

    expect($copy->delivery_at->toDateTimeString())->toBe('2026-12-28 10:00:00')
        ->and($copy->return_at->toDateTimeString())->toBe('2026-12-30 10:00:00')
        ->and($copy->status)->toBe(BookingStatus::Draft);
});

test('US-044-a the copy has the current user as creator and follower, and the audit line «نُسخ من»', function () {
    $src = hennaEvent();
    $other = User::factory()->role(Role::AD)->create(['name' => 'منى', 'branch_id' => $this->souq->id]);

    $copy = BookingCopy::create($src, copyData(), $other);

    expect($copy->created_by)->toBe($other->id)
        ->and($copy->responsible_user_id)->toBe($other->id)
        ->and($copy->copied_from_id)->toBe($src->id);
    expect(AuditLog::where('action', 'copy')->count())->toBe(1);
});

test('US-044-a a copy without the team or the elements keeps neither', function () {
    $src = hennaEvent();

    $copy = BookingCopy::create($src, copyData(['team' => false, 'elements' => false]), $this->ad);

    expect($copy->assignments()->count())->toBe(0)
        ->and($copy->contractElements()->count())->toBe(0);
});

test('US-044-a a deposit or a fine is never copied, only the lines and their prices', function () {
    $src = hennaEvent();
    SecurityDeposits::record($src, 20_000, SecurityType::Refundable, PaymentMethod::Cash, $this->souq->id, CarbonImmutable::now(AmmanTime::ZONE), $this->ad, null);

    $copy = BookingCopy::create($src->fresh(), copyData(), $this->ad);

    expect(BookingSecurity::where('booking_id', $copy->id)->count())->toBe(0)
        ->and((int) $copy->paid_fils)->toBe(0)
        ->and((int) $copy->fines_fils)->toBe(0);
});

test('US-044-a the end time must be after the start (E-007)', function () {
    $src = hennaEvent();

    Livewire::actingAs($this->ad)->test(CopyWindow::class, ['booking' => $src])
        ->set('new_date', '25/12/2026')
        ->set('event_type_id', (string) $this->wedding->id)
        ->set('start', '8:00 م')
        ->set('end', '7:00 م')
        ->call('save')
        ->assertHasErrors(['end']);

    expect(Booking::where('copied_from_id', $src->id)->count())->toBe(0);
});

test('US-044-a an invalid new date says E-005', function () {
    $src = hennaEvent();

    Livewire::actingAs($this->ad)->test(CopyWindow::class, ['booking' => $src])
        ->set('new_date', '99/99/9999')
        ->set('event_type_id', (string) $this->wedding->id)
        ->call('save')
        ->assertHasErrors(['new_date']);
});

test('US-044-a a copy of a henna opens its create form pre-filled and saves nothing until «حفظ»', function () {
    $src = Booking::factory()->henna()->create([
        'branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed, 'customer_id' => $this->customer->id,
        'venue' => 'في الفرع', 'final_price_fils' => 40_000, 'notes' => 'طلب خاص', 'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id,
    ]);
    $before = Booking::count();

    $this->actingAs($this->ad)->get(route('bkg17', $src->id))->assertRedirect(route('bkg04.new', ['copy' => $src->id]));
    Livewire::actingAs($this->ad)->withQueryParams(['copy' => $src->id])->test(HennaBookingForm::class)
        ->assertSet('branch_id', (string) $this->souq->id)
        ->assertSet('customer_id', $this->customer->id)
        ->assertSet('venue', 'في الفرع')
        ->assertSet('notes', 'طلب خاص')
        ->assertSet('event_date', AmmanTime::date(CarbonImmutable::now(AmmanTime::ZONE)));   // the date stays free: today by default

    expect(Booking::count())->toBe($before);   // nothing saved
});

test('US-044-a a copy of a sale opens its create form pre-filled and saves nothing until «حفظ»', function () {
    $src = Booking::factory()->sale()->create([
        'branch_id' => $this->souq->id, 'status' => BookingStatus::Completed, 'customer_id' => $this->customer->id,
        'delivery_method' => 'delivery', 'delivery_address' => 'إربد، شارع الجامعة', 'final_price_fils' => 30_000,
        'created_by' => $this->ad->id, 'responsible_user_id' => $this->ad->id,
    ]);
    $before = Booking::count();

    Livewire::actingAs($this->ad)->withQueryParams(['copy' => $src->id])->test(SaleBookingForm::class)
        ->assertSet('delivery_method', 'delivery')
        ->assertSet('address', 'إربد، شارع الجامعة')
        ->assertSet('customer_id', $this->customer->id)
        ->assertSet('final_price', '30');

    expect(Booking::count())->toBe($before);
});

test('US-044-a warehouse staff cannot copy a booking', function () {
    $src = hennaEvent();

    $this->actingAs($this->wh)->get(route('bkg17', $src->id))->assertForbidden();
});

test('US-044-a the copy window refuses a booking that is gone (E-904)', function () {
    $src = hennaEvent();
    $id = $src->id;
    $src->delete();

    expect(fn () => BookingCopy::create(new Booking(['id' => $id]), copyData(), $this->ad))
        ->toThrow(fn (Refusal $e) => $e->refusal[0] === 'E-904');
});
