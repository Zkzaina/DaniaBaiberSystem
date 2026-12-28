<?php

/*
 * US-041 · Cancel a booking: BKG-14 «إلغاء الحجز», a window over BKG-07 (action #12 of «المزيد»).
 * AC-1 to AC-4 are the story's criteria. AC-5 (a sale's ready products go back to stock) moved to US-047 by the review
 * change, so it is not here. The other tests pin the cancellation effects with no criterion of their own: no customer
 * keeps the paid money as revenue (A-13), partly paid payables stay, warehouse tasks are cancelled with N-18, N-05 texts
 * without the reason, the warehouse is refused, E-905, and the audit lines.
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\PayableStatus;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\CancelWindow;
use App\Livewire\Customers\CustomerPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\CreditEntry;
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
use App\Support\BookingCancellation;
use App\Support\BookingTeam;
use App\Support\ConfirmationEffects;
use App\Support\PaymentRecorder;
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
    $this->drum = FreelancerRole::factory()->create(['name' => 'طبالة']);
    $this->hiba = Freelancer::factory()->withRole($this->drum, 25_000)->create(['name' => 'هبة', 'whatsapp' => '962791110001']);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
    Settings::put('commission_rate', '200');
});

/** A confirmed event on 20/06/2027 with a 100 JOD deposit paid by the customer. */
function cxEvent(array $attrs = [], bool $deposit = true): Booking
{
    $b = Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'venue' => 'قاعة الياسمين', 'final_price_fils' => 650_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
    if ($deposit) {
        BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 100_000]);
    }

    return $b->fresh();
}

/** The cancel window over BKG-07, opened with the booking's version. */
function cxWindow(Booking $b, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(CancelWindow::class, ['bookingId' => $b->id, 'version' => Booking::find($b->id)->version]);
}

/** A freelancer on the team of a booking (BKG-09 saves it: N-02 and the payable). */
function cxFreelancer(Booking $b, Freelancer $f, string $amount): void
{
    BookingTeam::save($b, null, ['kind' => 'freelancer', 'person_id' => $f->id, 'role' => 'طبالة', 'amount' => $amount, 'color_id' => null, 'note' => null], test()->em);
}

it('US-041 AC-1 a confirmed booking whose customer paid the 100 JOD deposit: cancelled with a reason, her credit grows by 100 and shows in CUS-03', function () {
    $b = cxEvent();

    cxWindow($b)->set('reason', 'طلب العميل')->call('save')->assertDispatched('confirm-cancel')
        ->call('confirmAnswer')->assertDispatched('cancel-closed');

    expect(Booking::find($b->id))->status->toBe(BookingStatus::Cancelled)
        ->and(Booking::find($b->id)->cancel_reason)->toBe('طلب العميل');
    expect(PaymentRecorder::creditOf($this->customer->id))->toBe(100_000);
    $line = CreditEntry::query()->where('booking_id', $b->id)->sole();
    expect($line->direction)->toBe(CreditDirection::In)
        ->and($line->amount_fils)->toBe(100_000)
        ->and($line->customer_id)->toBe($this->customer->id);

    // CUS-03 «سجل الرصيد» lists the credit book: the line shows with the booking it came from
    Livewire::actingAs(User::factory()->role(Role::AD)->create())
        ->test(CustomerPage::class, ['customer' => $this->customer->id])
        ->call('show', 'credit')
        ->assertSee('إلغاء الحجز '.$b->number);
});

it('US-041 AC-2 a commission counted in an earlier month: a negative line of the same amount appears in this month', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-15 10:00', 'Asia/Amman'));
    $b = cxEvent(['status' => BookingStatus::Confirmed, 'created_by' => $this->em->id], deposit: false);
    ConfirmationEffects::apply($b, $this->em);
    $counted = Commission::query()->where('booking_id', $b->id)->sole();
    expect($counted->month)->toBe('2026-11')->and($counted->amount_fils)->toBe(13_000);

    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    cxWindow($b)->set('reason', 'تغيير الخطة')->call('save')->call('confirmAnswer');

    $reversal = Commission::query()->where('booking_id', $b->id)->where('month', '2026-12')->sole();
    expect($reversal->amount_fils)->toBe(-13_000)
        ->and($reversal->rate)->toBe(200)
        ->and(Commission::query()->where('booking_id', $b->id)->sum('amount_fils'))->toBe(0);
});

it('US-041 AC-3 an unpaid freelancer payable: the payable becomes «ملغى» and the freelancer receives N-05', function () {
    $b = cxEvent(deposit: false);
    cxFreelancer($b, $this->hiba, '25.000');
    $payable = Payable::query()->where('booking_id', $b->id)->sole();

    cxWindow($b)->set('reason', 'عدم الدفع')->call('save')->call('confirmAnswer');

    expect($payable->fresh()->status)->toBe(PayableStatus::Cancelled);
    $text = Message::query()->where('template_code', 'N-05')->where('recipient_type', 'freelancer')->where('recipient_id', $this->hiba->id)->sole()->body;
    expect($text)->toBe('تم إلغاء مناسبة يوم 20/06/2027 الساعة '.AmmanTime::time('19:00').'. نعتذر عن أي إزعاج.');
    expect(Message::query()->where('template_code', 'N-05')->where('recipient_type', 'customer')->count())->toBe(1);
    expect(Message::query()->where('body', 'like', '%عدم الدفع%')->exists())->toBeFalse();   // the reason is never sent
});

it('US-041 AC-4 an empty reason: «إلغاء الحجز» is disabled, and enabled once a reason is typed', function () {
    $b = cxEvent();

    $empty = cxWindow($b)->html();
    expect($empty)->toMatch('/<button[^>]*disabled[^>]*data-save[^>]*>إلغاء الحجز<\/button>|<button[^>]*data-save[^>]*disabled[^>]*>إلغاء الحجز<\/button>/');

    $typed = cxWindow($b)->set('reason', 'أخرى')->html();
    expect($typed)->not->toMatch('/<button[^>]*disabled[^>]*data-save/');
});

it('US-041 the save with an empty reason shows E-001 under the field and asks nothing', function () {
    $b = cxEvent();

    cxWindow($b)->set('reason', '   ')->call('save')->assertHasErrors(['reason'])->assertSee(msg('E-001'))
        ->assertNotDispatched('confirm-cancel');

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-041 a reason longer than 255 characters shows E-009', function () {
    $b = cxEvent();

    cxWindow($b)->set('reason', str_repeat('س', 256))->call('save')->assertHasErrors(['reason'])->assertSee(msg('E-009', ['الحد' => 255]));
});

it('US-041 the warehouse is refused on every request', function () {
    $b = cxEvent();

    cxWindow($b, $this->wh)->assertForbidden();

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-041 a booking with no customer keeps its paid money as revenue: no credit line (A-13)', function () {
    $b = cxEvent(['customer_id' => null]);

    cxWindow($b)->set('reason', 'أخرى')->call('save')->call('confirmAnswer');

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Cancelled);
    expect(CreditEntry::query()->where('booking_id', $b->id)->exists())->toBeFalse();
    expect(BookingPayment::query()->where('booking_id', $b->id)->count())->toBe(1);
});

it('US-041 a partly paid payable stays; an unpaid one is cancelled', function () {
    $b = cxEvent(deposit: false);
    cxFreelancer($b, $this->hiba, '25.000');
    $payable = Payable::query()->where('booking_id', $b->id)->sole();
    $payable->update(['paid_fils' => 5_000]);

    cxWindow($b)->set('reason', 'أخرى')->call('save')->call('confirmAnswer');

    expect($payable->fresh()->status)->toBe(PayableStatus::Due);
});

it('US-041 the open warehouse tasks are cancelled and the warehouse is told with N-18', function () {
    $b = cxEvent(deposit: false);
    $task = WarehouseTask::create([
        'number' => 'T-9001', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Prep,
        'status' => WarehouseTaskStatus::New, 'due_at' => CarbonImmutable::parse('2027-06-19 10:00', 'Asia/Amman'),
    ]);

    cxWindow($b)->set('reason', 'طلب العميل')->call('save')->call('confirmAnswer');

    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Cancelled);
    expect(Notification::query()->where('code', 'N-18')->where('user_id', $this->wh->id)->value('text'))
        ->toBe('أُلغيت مهمة T-9001.');
});

it('US-041 the audit keeps the cancel with its reason and a line for each financial effect', function () {
    $b = cxEvent();

    cxWindow($b)->set('reason', 'طلب العميل')->call('save')->call('confirmAnswer');

    $log = AuditLog::query()->where('action', 'cancel')->where('entity_id', $b->id)->sole();
    $json = json_encode($log->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    expect($json)->toContain('طلب العميل')->toContain('رصيد العميل');
});

it('US-041 a booking changed by someone else since the window opened: E-905 and nothing is cancelled', function () {
    $b = cxEvent();
    $window = cxWindow($b)->set('reason', 'أخرى')->call('save');
    Booking::query()->whereKey($b->id)->update(['version' => $b->version + 1]);

    $window->call('confirmAnswer')->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-905'));

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-041 a completed booking cannot be cancelled: the service refuses it and nothing is written', function () {
    $b = cxEvent(['status' => BookingStatus::Completed]);

    expect(BookingCancellation::cancel($b, $b->version, 'أخرى', $this->em))->toBeFalse();
    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Completed);
});

it('US-041 «إلغاء الحجز» opens BKG-14 over the page for a confirmed booking, from the route', function () {
    $b = cxEvent();

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id, 'cancel' => true])
        ->assertSet('cancelling', true);
});
