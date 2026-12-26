<?php

/*
 * US-062 · DSH-01 «لوحة التحكم»: the management dashboard for the manager (AD) and the administrator (SA).
 * AC-1: a confirmed event 30 hours ahead with no team shows red in «بدون فري لانسر» (alert 48, and not with 24).
 * AC-2: choosing «فرع المول» makes every figure count the Mall's bookings and movements only (cards 1, 5, 9, and more).
 * AC-3: an employee (EM) opening DSH-01 gets the no-permission state (E-903).
 * AC-4: «تسجيل دفعة» on a card opens BKG-10 for that booking.
 * Manual QA: the pull-down gesture on a phone (DSH-01 #3) and the look on 360 px (browser tests cover the markup).
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Dashboards\ManagementCard;
use App\Livewire\Dashboards\ManagementPage;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Message;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\AmmanTime;
use App\Support\ManagementCards;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::query()->where('name', 'فرع السوق')->first() ?? Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'المديرة']);
});

/** A booking of the souq unless told otherwise; a confirmed event on day +5 at 19:00 by default. */
function dashBooking(array $over = []): Booking
{
    $start = CarbonImmutable::parse('2026-12-29 19:00', 'Asia/Amman');

    return Booking::factory()->create($over + [
        'starts_at' => $start, 'ends_at' => $start->addHours(3), 'event_date' => $start->toDateString(),
        'final_price_fils' => 500_000, 'paid_fils' => 0,
    ]);
}

function dashAt(string $when): CarbonImmutable
{
    return CarbonImmutable::parse($when, 'Asia/Amman');
}

function dashAlert(int $hours): void
{
    Settings::put('alert_hours', (string) $hours);
}

/** A booking with a team member unconfirmed: a user assignment (no money) with an unconfirmed status. */
function dashTeam(Booking $b): BookingAssignment
{
    return BookingAssignment::factory()->create([
        'booking_id' => $b->id, 'person_type' => PersonType::User, 'user_id' => User::factory()->create()->id,
        'amount_fils' => 0, 'confirmation_status' => ConfirmationStatus::Unconfirmed,
    ]);
}

test('US-062 AC-1 a confirmed event in 30 hours with no team shows red in «بدون فري لانسر»', function () {
    dashAlert(48);
    dashBooking(['starts_at' => dashAt('2026-12-25 16:00'), 'event_date' => '2026-12-25', 'type' => BookingType::Event]);

    $data = ManagementCards::for('nofl', null);
    expect($data['count'])->toBe(1)->and($data['bad'])->toBeTrue();

    Livewire::actingAs($this->ad)->test(ManagementCard::class, ['card' => 'nofl'])
        ->call('$refresh')
        ->assertSee('بدون فري لانسر')
        ->assertSeeHtml('dcard-bad')
        ->assertSeeHtml('class="dbig bad"');
});

test('US-062 AC-1 the same event is not red when SET-07 alert hours is 24', function () {
    dashAlert(24);
    dashBooking(['starts_at' => dashAt('2026-12-25 16:00'), 'event_date' => '2026-12-25']);

    $data = ManagementCards::for('nofl', null);
    expect($data['count'])->toBe(1)->and($data['bad'])->toBeFalse();

    Livewire::actingAs($this->ad)->test(ManagementCard::class, ['card' => 'nofl'])
        ->call('$refresh')
        ->assertSee('بدون فري لانسر')
        ->assertSeeHtml('class="dbig"')
        ->assertDontSeeHtml('dcard-bad');
});

test('US-062 AC-2 choosing «فرع المول» makes today, unpaid and money count the Mall only', function () {
    dashBooking(['branch_id' => $this->souq->id, 'starts_at' => dashAt('2026-12-24 20:00'), 'event_date' => '2026-12-24', 'final_price_fils' => 300_000]);
    $mallToday = dashBooking(['branch_id' => $this->mall->id, 'starts_at' => dashAt('2026-12-24 21:00'), 'event_date' => '2026-12-24', 'final_price_fils' => 700_000]);
    dashBooking(['branch_id' => $this->mall->id, 'starts_at' => dashAt('2026-12-22 18:00'), 'event_date' => '2026-12-22',
        'final_price_fils' => 400_000, 'paid_fils' => 100_000]);

    $mall = (string) $this->mall->id;
    expect(ManagementCards::for('today', ManagementCards::scope($mall))['count'])->toBe(1)
        ->and(ManagementCards::for('today', null)['count'])->toBe(2);

    // card 5: the Mall owes 700 (today) + 300 (the 22nd); the souq 300; all 1,300
    expect(ManagementCards::for('unpaid', ManagementCards::scope($mall))['big'])->toBe('1,000 د.أ')
        ->and(ManagementCards::for('unpaid', null)['big'])->toBe('1,300 د.أ');

    // card 9: a Mall cash receipt today counts for the Mall only
    Transaction::factory()->forBooking($mallToday)->confirmed()->create(['branch_id' => $this->mall->id, 'amount_fils' => 250_000]);
    Transaction::factory()->create(['branch_id' => $this->souq->id, 'amount_fils' => 90_000, 'status' => TransactionStatus::Confirmed, 'box_date' => '2026-12-24']);

    expect(ManagementCards::for('money', ManagementCards::scope($mall))['big'])->toBe('250 د.أ')
        ->and(ManagementCards::for('money', null)['big'])->toBe('340 د.أ');

    Livewire::actingAs($this->ad)->test(ManagementCard::class, ['card' => 'today', 'branch' => $mall])
        ->call('$refresh')
        ->assertSeeHtml('data-big>1<');
});

test('US-062 AC-2 the branch filter reloads every card', function () {
    Livewire::actingAs($this->ad)->test(ManagementPage::class)
        ->assertSet('version', 0)
        ->set('branch', (string) $this->mall->id)
        ->assertSet('version', 1)
        ->call('refresh')
        ->assertSet('version', 2);
});

test('US-062 AC-3 an employee who opens DSH-01 gets the no-permission state', function () {
    $em = User::factory()->role(Role::EM)->create();

    $this->actingAs($em)->get(route('dsh01'))
        ->assertForbidden()
        ->assertSee('بدون صلاحية')
        ->assertSee('ليس لديك صلاحية لفتح هذه الصفحة.');

});

test('US-062 AC-3 the warehouse has no access either, and the administrator and the manager do', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh)->get(route('dsh01'))->assertForbidden();

    $sa = User::factory()->role(Role::SA)->create();
    $this->actingAs($sa)->get(route('dsh01'))->assertOk()->assertSee('لوحة التحكم');
    $this->actingAs($this->ad)->get(route('dsh01'))->assertOk();
});

test('US-062 AC-4 «تسجيل دفعة» on the unpaid card opens BKG-10 for that booking', function () {
    $b = dashBooking(['final_price_fils' => 500_000, 'paid_fils' => 0, 'starts_at' => dashAt('2026-12-26 19:00'), 'event_date' => '2026-12-26']);

    Livewire::actingAs($this->ad)->test(ManagementCard::class, ['card' => 'unpaid'])
        ->call('$refresh')
        ->assertSee('تسجيل دفعة')
        ->assertSeeHtml('href="'.route('bkg10', $b).'"');

    $this->actingAs($this->ad)->get(route('bkg10', $b))->assertOk();
});

test('US-062 card 2 counts the counted bookings from tomorrow to 7 days on, and not today or the 8th day', function () {
    dashBooking(['starts_at' => dashAt('2026-12-24 20:00'), 'event_date' => '2026-12-24']);   // today: card 1
    dashBooking(['starts_at' => dashAt('2026-12-25 20:00'), 'event_date' => '2026-12-25']);   // tomorrow
    dashBooking(['starts_at' => dashAt('2027-01-01 20:00'), 'event_date' => '2027-01-01']);   // day 8: not counted
    dashBooking(['status' => BookingStatus::Draft, 'starts_at' => dashAt('2026-12-27 20:00'), 'event_date' => '2026-12-27']);

    expect(ManagementCards::for('next', null)['count'])->toBe(1)
        ->and(ManagementCards::for('today', null)['count'])->toBe(1);
});

test('US-062 card 4 counts the unconfirmed team and supplier lines that start within the alert hours', function () {
    dashAlert(48);
    $soon = dashBooking(['starts_at' => dashAt('2026-12-25 10:00'), 'event_date' => '2026-12-25']);     // 24h
    $late = dashBooking(['starts_at' => dashAt('2027-01-05 10:00'), 'event_date' => '2027-01-05']);     // far away
    dashTeam($soon);
    dashTeam($late);
    $supplier = Supplier::factory()->create(['phone' => '962791234567', 'whatsapp' => '962791234567']);
    BookingItem::factory()->externalItem()->create(['booking_id' => $soon->id, 'supplier_id' => $supplier->id, 'supplier_confirmed_at' => null]);

    $data = ManagementCards::for('unconf', null);
    expect($data['count'])->toBe(2)
        ->and(collect($data['rows'])->pluck('phone')->filter()->values()->all())->toContain('962791234567');
});

test('US-062 card 6 counts overdue return tasks, rentals not back and supplier stock not returned, only', function () {
    $rental = Booking::factory()->rental()->create(['status' => BookingStatus::Delivered, 'return_at' => dashAt('2026-12-23 12:00')]);
    WarehouseTask::create(['number' => 'T-901', 'booking_id' => $rental->id, 'type' => WarehouseTaskType::Return,
        'status' => WarehouseTaskStatus::New, 'due_at' => dashAt('2026-12-23 12:00')]);
    WarehouseTask::create(['number' => 'T-902', 'booking_id' => $rental->id, 'type' => WarehouseTaskType::Prep,
        'status' => WarehouseTaskStatus::New, 'due_at' => dashAt('2026-12-23 12:00')]);      // preparation: not counted
    WarehouseTask::create(['number' => 'T-903', 'booking_id' => $rental->id, 'type' => WarehouseTaskType::Return,
        'status' => WarehouseTaskStatus::Returned, 'due_at' => dashAt('2026-12-23 12:00')]); // done: not counted

    $event = dashBooking();
    BookingItem::factory()->externalItem()->create(['booking_id' => $event->id, 'supplier_return_at' => dashAt('2026-12-20 10:00'),
        'supplier_return_status' => 'received']);
    BookingItem::factory()->externalItem()->create(['booking_id' => $event->id, 'supplier_return_at' => dashAt('2026-12-20 10:00'),
        'supplier_return_status' => 'returned']);                                              // returned: not counted

    expect(ManagementCards::for('overdue', null)['count'])->toBe(3);
});

test('US-062 card 7 counts made-to-order products due within two days or past, not yet delivered', function () {
    $made = Product::factory()->madeToOrder(7)->create();
    $ready = Product::factory()->create();
    $event = dashBooking();

    $line = fn (Product $p, string $at) => BookingItem::factory()->ofType(LineType::Product)->create([
        'booking_id' => $event->id, 'ref_id' => $p->id, 'name_snapshot' => $p->name, 'delivery_due_at' => dashAt($at),
    ]);
    $line($made, '2026-12-26 10:00');        // in 2 days: counted
    $line($made, '2026-12-20 10:00');        // past: counted
    $line($made, '2026-12-30 10:00');        // later: not counted
    $line($ready, '2026-12-25 10:00');       // a ready product: not counted

    expect(ManagementCards::for('mto', null)['count'])->toBe(2);
});

test('US-062 card 8 counts the failed messages of the last 7 days, and a resent one drops out', function () {
    $b = dashBooking();
    $base = ['template_code' => 'N-02', 'recipient_type' => 'freelancer', 'phone' => '962791234567', 'body' => 'نص تجريبي', 'booking_id' => $b->id, 'attempts' => 2];

    $failed = Message::create($base + ['status' => Message::FAILED]);
    $old = Message::create($base + ['status' => Message::FAILED]);                                         // older than 7 days
    $old->forceFill(['created_at' => dashAt('2026-12-10 10:00')])->saveQuietly();
    Message::create($base + ['status' => Message::LOGGED]);

    expect(ManagementCards::for('failed', null)['count'])->toBe(1);

    $failed->update(['status' => Message::LOGGED]);   // a successful resend
    expect(ManagementCards::for('failed', null)['count'])->toBe(0);
});

test('US-062 card 9 counts today per branch on the box day, leaving out the movements outside the boxes', function () {
    $b = dashBooking(['branch_id' => $this->souq->id]);
    Transaction::factory()->forBooking($b)->confirmed()->create(['amount_fils' => 100_000]);                      // in box: counts
    Transaction::factory()->forBooking($b)->create(['amount_fils' => 40_000]);                                  // pending: its own line
    Transaction::factory()->forBooking($b)->confirmed()->create(['amount_fils' => 60_000, 'method' => PaymentMethod::CustomerCredit]);
    Transaction::factory()->out()->confirmed()->create(['branch_id' => $this->souq->id, 'amount_fils' => 30_000]);

    $card = ManagementCards::for('money', ManagementCards::scope((string) $this->souq->id));
    expect($card['big'])->toBe('70 د.أ')->and($card['sub'])->toBe('صافي الحركة النقدية');
    expect($card['rows'][0]['meta'])->toBe('مقبوض مؤكد 100 د.أ · بانتظار التأكيد 40 د.أ · مدفوع 30 د.أ')
        ->and($card['rows'][0]['status']['text'])->toBe('مفتوح');

    CashClosing::create(['branch_id' => $this->souq->id, 'closing_date' => '2026-12-24', 'totals' => [], 'closed_by' => $this->ad->id, 'closed_at' => now()]);
    expect(ManagementCards::for('money', ManagementCards::scope((string) $this->souq->id))['rows'][0]['status']['text'])->toBe('مسكّر');
});

test('US-062 card 10 lists every pending revenue entry, oldest first, whatever its day', function () {
    $b = dashBooking();
    Transaction::factory()->forBooking($b)->create(['tx_at' => dashAt('2026-12-20 10:00'), 'box_date' => '2026-12-20']);
    Transaction::factory()->create(['tx_at' => dashAt('2026-12-23 10:00'), 'box_date' => '2026-12-23', 'method' => PaymentMethod::LoyaltyPoints]);
    Transaction::factory()->confirmed()->create();                                              // not pending

    $data = ManagementCards::for('pending', null);
    expect($data['count'])->toBe(2)
        ->and($data['rows'][0]['meta'])->toContain('20/12/2026');
});

test('US-062 an error on one card leaves the others loading and shows E-900 on that card only', function () {
    Livewire::actingAs($this->ad)->test(ManagementCard::class, ['card' => 'nope'])
        ->call('$refresh')
        ->assertSee('حدث خطأ غير متوقع. حاول مرة أخرى.')
        ->assertSee('إعادة المحاولة');

    Livewire::actingAs($this->ad)->test(ManagementCard::class, ['card' => 'today'])
        ->call('$refresh')
        ->assertSee('مناسبات اليوم')
        ->assertDontSee('حدث خطأ غير متوقع');
});

test('US-062 the list page opens from a card with its chip and filters', function () {
    dashBooking(['starts_at' => dashAt('2026-12-29 19:00'), 'event_date' => '2026-12-29']);

    Livewire::actingAs($this->ad)->withQueryParams(['quick' => 'up', 'flags' => ['nofl']])
        ->test(BookingsPage::class)
        ->assertSet('quick', 'up')
        ->assertSet('filters.flags', ['nofl']);
});

test('US-062 the page is the prototype band: the title and today, the branch filter, «+ حجز جديد» and «تحديث»', function () {
    $this->actingAs($this->ad)->get(route('dsh01'))->assertOk()
        ->assertSeeHtml('class="dband"')
        ->assertSee('لوحة التحكم')
        ->assertSee(AmmanTime::dayLabel(now()))
        ->assertSee('كل الفروع')
        ->assertSee('حجز جديد')
        ->assertSee('تحديث');
});

test('US-062 card 2 puts a day heading before the first row of each day', function () {
    dashBooking(['starts_at' => dashAt('2026-12-25 19:00'), 'event_date' => '2026-12-25']);
    dashBooking(['starts_at' => dashAt('2026-12-25 21:00'), 'event_date' => '2026-12-25']);
    dashBooking(['starts_at' => dashAt('2026-12-27 19:00'), 'event_date' => '2026-12-27']);

    $days = collect(ManagementCards::for('next', null)['rows'])->pluck('day')->filter()->values()->all();

    expect($days)->toBe([
        AmmanTime::dayLabel(dashAt('2026-12-25 19:00')),
        AmmanTime::dayLabel(dashAt('2026-12-27 19:00')),
    ]);
});

test('US-062 a card with more than five rows ends with «عرض الكل ←»', function () {
    foreach (range(1, 6) as $hour) {
        dashBooking(['starts_at' => dashAt("2026-12-24 1{$hour}:00"), 'event_date' => '2026-12-24']);
    }

    Livewire::actingAs($this->ad)->test(ManagementCard::class, ['card' => 'today'])
        ->call('$refresh')
        ->assertSee('عرض الكل ←');
});
