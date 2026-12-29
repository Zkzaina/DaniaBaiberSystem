<?php

/*
 * US-081 · COM-01 «العمولات الشهرية»: the monthly commissions and henna shares of each staff member.
 * AC-1: two confirmed event bookings in March at 1000 and 1500 JOD at 2% → her commission is 50 JOD.
 * AC-2: henna bookings of 40 JOD on the 5th and 30 JOD on the 6th → her share is 12 JOD on the 5th, «دون الحد» on the 6th.
 * AC-4: an EM opens COM-01 → only her own row shows, and she cannot open another row, use the filters or export.
 * Extra rules of the screen: E-781 for a future month, WH refused, a cancelled booking is not counted, export (SA, AD),
 * and the commission so far on DSH-02 (US-063 AC-4).
 * AC-3 (A-90): a price change in a paid month keeps the paid line and writes the difference as an adjustment this month;
 * in an unpaid month the line itself takes the change. A cancellation after an adjustment leaves the total at 0.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Livewire\Commissions\CommissionsPage;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\PayrollSheet;
use App\Models\User;
use App\Support\BookingCancellation;
use App\Support\BookingChanges;
use App\Support\BookingLines;
use App\Support\Money;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    Settings::put('henna_threshold', '31000');
    Settings::put('henna_rate', '3000');
    $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'ليلى الحسن']);
    $this->otherEm = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'مريم الخطيب']);
    $this->ad = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['branch_id' => $this->souq->id]);
});

afterEach(fn () => Settings::forget());

/** A booking created by $creator on $day (a confirmed event by default). */
function comBooking(User $creator, string $day, array $over = []): Booking
{
    return Booking::factory()->create($over + [
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'created_by' => $creator->id,
        'branch_id' => $creator->branch_id, 'event_date' => $day, 'final_price_fils' => 500_000, 'paid_fils' => 0,
    ]);
}

/** One commission line, written the way ConfirmationEffects and HennaShare write it (the amount rounded to the fil). */
function comLine(User $user, string $month, CommissionKind $kind, int $base, int $rate, ?Booking $booking = null, ?string $day = null, ?int $amount = null): Commission
{
    return Commission::create([
        'user_id' => $user->id,
        'month' => $month,
        'kind' => $kind,
        'booking_id' => $booking?->id,
        'source_date' => $day ?? $month.'-15',
        'base_fils' => $base,
        'rate' => $rate,
        'amount_fils' => $amount ?? intdiv($base * $rate + 5000, 10000),
    ]);
}

it('US-081 AC-1 two event bookings at 1000 and 1500 JOD at 2% give a commission of 50 JOD in March', function () {
    $one = comBooking($this->em, '2026-03-05', ['final_price_fils' => 1_000_000]);
    $two = comBooking($this->em, '2026-03-20', ['final_price_fils' => 1_500_000]);
    comLine($this->em, '2026-03', CommissionKind::Commission, 1_000_000, 200, $one, '2026-03-05');
    comLine($this->em, '2026-03', CommissionKind::Commission, 1_500_000, 200, $two, '2026-03-20');

    Livewire::actingAs($this->ad)->test(CommissionsPage::class)
        ->set('month', '2026-03')
        ->assertSee($this->em->name)
        ->assertSee(Money::format(50_000))
        ->assertSee(Money::format(2_500_000))
        ->assertSeeHtml('data-count>2</td>');
});

it('US-081 AC-2 henna of 40 JOD on the 5th gives a share of 12 JOD, and 30 JOD on the 6th is below the threshold', function () {
    comBooking($this->em, '2026-03-05', ['type' => BookingType::Henna, 'final_price_fils' => 40_000]);
    comBooking($this->em, '2026-03-06', ['type' => BookingType::Henna, 'final_price_fils' => 30_000]);
    comLine($this->em, '2026-03', CommissionKind::Henna, 40_000, 3000, null, '2026-03-05', 12_000);
    comLine($this->em, '2026-03', CommissionKind::Henna, 30_000, 3000, null, '2026-03-06', 0);

    Livewire::actingAs($this->ad)->test(CommissionsPage::class)
        ->set('month', '2026-03')
        ->call('toggle', $this->em->id)
        ->call('showTab', 'henna')
        ->assertSee('05/03/2026')
        ->assertSee(Money::format(12_000))
        ->assertSee('دون الحد');
});

it('US-081 AC-4 an EM opening COM-01 sees only her own row, and cannot open the others, filter or export', function () {
    comLine($this->em, '2026-03', CommissionKind::Commission, 1_000_000, 200, comBooking($this->em, '2026-03-05'), '2026-03-05');
    comLine($this->otherEm, '2026-03', CommissionKind::Commission, 2_000_000, 200, comBooking($this->otherEm, '2026-03-07'), '2026-03-07');

    Livewire::actingAs($this->em)->test(CommissionsPage::class)
        ->set('month', '2026-03')
        ->assertSee($this->em->name)
        ->assertDontSee($this->otherEm->name)
        ->assertDontSee('data-export')
        ->assertDontSee('data-filter-branch')
        ->call('toggle', $this->otherEm->id)
        ->assertSet('open', null)
        ->set('withInactive', true)
        ->set('search', 'مريم')
        ->assertDontSee($this->otherEm->name);
});

it('US-081 a month after the current one is refused with E-781, and «التالي» on the current month too', function () {
    Livewire::actingAs($this->ad)->test(CommissionsPage::class)
        ->call('next')
        ->assertSet('month', '2026-12')
        ->assertSee(msg('E-781'));

    Livewire::actingAs($this->ad)->test(CommissionsPage::class)
        ->set('month', '2027-01')
        ->assertSee(msg('E-781'))
        ->assertSee('لا توجد عمولات في هذا الشهر.');
});

it('US-081 the warehouse keeper has no access to COM-01', function () {
    $this->actingAs($this->wh)->get(route('com01'))->assertForbidden();
});

it('US-081 a cancelled booking is not counted in the count or the sales; its reversal keeps the commission correct', function () {
    $live = comBooking($this->em, '2026-03-05', ['final_price_fils' => 1_000_000]);
    $cancelled = comBooking($this->em, '2026-03-09', ['final_price_fils' => 500_000, 'status' => BookingStatus::Cancelled]);
    comLine($this->em, '2026-03', CommissionKind::Commission, 1_000_000, 200, $live, '2026-03-05');
    comLine($this->em, '2026-03', CommissionKind::Commission, 500_000, 200, $cancelled, '2026-03-09');
    comLine($this->em, '2026-03', CommissionKind::Adjustment, -500_000, 200, $cancelled, '2026-03-12', -10_000);

    Livewire::actingAs($this->ad)->test(CommissionsPage::class)
        ->set('month', '2026-03')
        ->assertSeeHtml('data-count>1</td>')
        ->assertSee(Money::format(1_000_000))
        ->assertSee(Money::format(20_000));
});

it('US-081 SA and AD export the two sheets; an EM cannot export', function () {
    comLine($this->em, '2026-03', CommissionKind::Commission, 1_000_000, 200, comBooking($this->em, '2026-03-05'), '2026-03-05');

    Livewire::actingAs($this->ad)->test(CommissionsPage::class)
        ->set('month', '2026-03')
        ->call('export')
        ->assertFileDownloaded();

    // an EM cannot export: the action is refused on the server, so no file goes out
    Livewire::actingAs($this->em)->test(CommissionsPage::class)
        ->set('month', '2026-03')
        ->call('export')
        ->assertNoFileDownloaded();
});

it('US-081 DSH-02 shows the commission so far for the EM, in «إنجازي هذا الشهر» (US-063 AC-4)', function () {
    comLine($this->em, '2026-12', CommissionKind::Commission, 1_000_000, 200, comBooking($this->em, '2026-12-08'), '2026-12-08');

    $this->actingAs($this->em)->get(route('dsh02'))
        ->assertOk()
        ->assertSeeHtml('data-fig="earned"')
        ->assertSee('العمولة حتى اليوم')
        ->assertSee(Money::format(20_000));
});

/** A confirmed event of $creator at 1000 JOD with its February commission line (2%), and optionally February paid. */
function comFebruaryLine(User $creator, bool $paid): Booking
{
    $b = comBooking($creator, '2027-02-20', ['final_price_fils' => 1_000_000]);
    comLine($creator, '2027-02', CommissionKind::Commission, 1_000_000, 200, $b, '2027-02-10');
    if ($paid) {
        PayrollSheet::create(['user_id' => $creator->id, 'month' => '2027-02', 'status' => 'paid', 'paid_on' => now(), 'paid_by' => test()->ad->id]);
    }

    return $b;
}

/** Saves a new price the way BKG-03 does: the plan is taken before the save, the commission is applied after it. */
function comChangePrice(Booking $b, int $priceFils): void
{
    $plan = BookingChanges::plan($b, ['final_price_fils' => $priceFils], BookingLines::rowsOf($b));
    $b->update(['final_price_fils' => $priceFils]);
    BookingChanges::apply($b->fresh(), $plan, [], test()->em);
}

it('US-081 AC-3 a price change in a paid month keeps the paid line and writes the difference as an adjustment this month', function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00', 'Asia/Amman'));
    $b = comFebruaryLine($this->em, paid: true);

    comChangePrice($b, 800_000);

    $feb = Commission::query()->where('booking_id', $b->id)->where('month', '2027-02')->sole();
    expect($feb->base_fils)->toBe(1_000_000)->and($feb->amount_fils)->toBe(20_000);

    $adjustment = Commission::query()->where('booking_id', $b->id)->where('kind', CommissionKind::Adjustment)->sole();
    expect($adjustment->month)->toBe('2027-03')
        ->and($adjustment->user_id)->toBe($this->em->id)
        ->and($adjustment->base_fils)->toBe(-200_000)
        ->and($adjustment->rate)->toBe(200)
        ->and($adjustment->amount_fils)->toBe(-4_000);
    expect((int) Commission::query()->where('booking_id', $b->id)->sum('amount_fils'))->toBe(16_000);
});

it('US-081 AC-3 in an unpaid month the commission line itself takes the change, with no adjustment', function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00', 'Asia/Amman'));
    $b = comFebruaryLine($this->em, paid: false);

    comChangePrice($b, 800_000);

    expect(Commission::query()->where('booking_id', $b->id)->sole())
        ->base_fils->toBe(800_000)
        ->amount_fils->toBe(16_000);
});

it('US-081 AC-3 a cancellation after a paid-month adjustment reverses both lines, so the booking totals 0', function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00', 'Asia/Amman'));
    $b = comFebruaryLine($this->em, paid: true);
    comChangePrice($b, 800_000);

    BookingCancellation::cancel($b->fresh(), $b->fresh()->version, 'تغيير الخطة', $this->ad);

    expect((int) Commission::query()->where('booking_id', $b->id)->sum('amount_fils'))->toBe(0)
        ->and((int) Commission::query()->where('booking_id', $b->id)->sum('base_fils'))->toBe(0);
});
