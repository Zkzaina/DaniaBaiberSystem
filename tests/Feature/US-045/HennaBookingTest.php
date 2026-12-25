<?php

/*
 * US-045 · Book a henna session: BKG-04 «نموذج حجز رسم حنة», a short form (BR-022). AC-1 to AC-5 are the story's criteria.
 * Review changes tested here: the henna share is recalculated at once on save, edit and cancellation (BR-151, A-31),
 * the threshold and the rate come from SET-07, «حفظ وإضافة آخر» opens a new form with the same branch and date,
 * «حفظ التعديلات» recalculates the old and the new day, the edit of a cancelled or completed booking says E-118,
 * and the warehouse is refused.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\PaymentKind;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Bookings\HennaBookingForm;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Support\BookingCancellation;
use App\Support\HennaShare;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    Settings::put('henna_threshold', '31000');
    Settings::put('henna_rate', '3000');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['branch_id' => $this->souq->id]);
});

/** The form's fields for one drawing today (10:00 to 11:00), with no payment unless given. */
function hennaFields(array $over = []): array
{
    return array_merge([
        'branch_id' => (string) test()->souq->id,
        'event_date' => '24/12/2026',
        'start' => '10:00',
        'end' => '11:00',
        'venue' => 'في الفرع',
        'final_price' => '20.000',
        'paid_now' => '0',
    ], $over);
}

function formSave(array $fields, string $action = 'save')
{
    $component = Livewire::actingAs(test()->em)->test(HennaBookingForm::class);
    foreach ($fields as $name => $value) {
        $component->set($name, $value);
    }

    return $component->call($action);
}

function hennaShareOn(User $user, string $day): ?Commission
{
    return Commission::query()->where('user_id', $user->id)->where('kind', CommissionKind::Henna)
        ->whereDate('source_date', $day)->first();
}

test('US-045 AC-1 two henna drawings today of 20 and 15 JOD give a share of 10.500 JOD', function () {
    formSave(hennaFields(['final_price' => '20.000']))->assertHasNoErrors();
    formSave(hennaFields(['final_price' => '15.000', 'start' => '12:00', 'end' => '13:00']))->assertHasNoErrors();

    expect(Booking::query()->where('type', BookingType::Henna)->count())->toBe(2)
        ->and(HennaShare::total($this->em->id, '2026-12-24'))->toBe(35000)
        ->and(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(10500)
        ->and(hennaShareOn($this->em, '2026-12-24')->kind)->toBe(CommissionKind::Henna);
});

test('US-045 AC-2 a henna total of 30 JOD today gives a share of 0', function () {
    formSave(hennaFields(['final_price' => '15.000']))->assertHasNoErrors();
    formSave(hennaFields(['final_price' => '15.000', 'start' => '12:00', 'end' => '13:00']))->assertHasNoErrors();

    expect(HennaShare::total($this->em->id, '2026-12-24'))->toBe(30000)
        ->and(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(0);
});

test('US-045 AC-3 an amount of 20 paid in cash today with the finish box saves a completed booking and a 20 JOD revenue entry', function () {
    formSave(hennaFields([
        'final_price' => '20.000',
        'paid_now' => '20.000',
        'pay_method' => 'cash',
        'cash_branch_id' => (string) $this->souq->id,
        'complete_now' => true,
    ]))->assertHasNoErrors();

    $booking = Booking::query()->where('type', BookingType::Henna)->firstOrFail();
    $entry = Transaction::query()->where('kind', PaymentKind::Henna->value)->firstOrFail();

    expect($booking->status)->toBe(BookingStatus::Completed)
        ->and($booking->completed_at)->not->toBeNull()
        ->and($entry->amount_fils)->toBe(20000)
        ->and($entry->status)->toBe(TransactionStatus::Pending);
});

test('US-045 AC-4 cancelling one of two drawings brings the day total to 20 JOD and the share to 0', function () {
    formSave(hennaFields(['final_price' => '20.000']))->assertHasNoErrors();
    formSave(hennaFields(['final_price' => '15.000', 'start' => '12:00', 'end' => '13:00']))->assertHasNoErrors();
    expect(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(10500);

    $fifteen = Booking::query()->where('final_price_fils', 15000)->firstOrFail();
    expect(BookingCancellation::cancel($fifteen, (int) $fifteen->version, 'تغيّر موعد الزبونة', $this->em))->toBeTrue();

    expect(HennaShare::total($this->em->id, '2026-12-24'))->toBe(20000)
        ->and(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(0);
});

test('US-045 AC-5 a henna booking saves without a customer', function () {
    formSave(hennaFields())->assertHasNoErrors();

    $booking = Booking::query()->where('type', BookingType::Henna)->firstOrFail();

    expect($booking->customer_id)->toBeNull()
        ->and($booking->status)->toBe(BookingStatus::Confirmed);
});

test('US-045 the share needs the threshold from SET-07: 31 JOD counts, 30.999 does not', function () {
    formSave(hennaFields(['final_price' => '30.999']))->assertHasNoErrors();
    expect(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(0);

    formSave(hennaFields(['final_price' => '1.001', 'start' => '12:00', 'end' => '13:00']))->assertHasNoErrors();
    expect(HennaShare::total($this->em->id, '2026-12-24'))->toBe(32000)
        ->and(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(9600);   // 30% of 32.000
});

test('US-045 «حفظ وإضافة آخر» saves and opens a new form with the same branch and date', function () {
    formSave(hennaFields(['branch_id' => (string) $this->mall->id]), 'saveAndNew')
        ->assertRedirect(route('bkg04.new', ['branch' => $this->mall->id, 'date' => '2026-12-24']));

    expect(Booking::query()->where('branch_id', $this->mall->id)->count())->toBe(1);
});

test('US-045 the edit route recalculates the share of the old and the new day, and says S-103', function () {
    formSave(hennaFields(['final_price' => '20.000']))->assertHasNoErrors();
    formSave(hennaFields(['final_price' => '15.000', 'start' => '12:00', 'end' => '13:00']))->assertHasNoErrors();
    expect(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(10500);

    $fifteen = Booking::query()->where('final_price_fils', 15000)->firstOrFail();
    Livewire::actingAs($this->em)->test(HennaBookingForm::class, ['booking' => $fifteen->id])
        ->set('event_date', '25/12/2026')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('S-103'));

    expect(hennaShareOn($this->em, '2026-12-24')->amount_fils)->toBe(0)
        ->and(hennaShareOn($this->em, '2026-12-24')->base_fils)->toBe(20000)
        ->and(hennaShareOn($this->em, '2026-12-25')->base_fils)->toBe(15000);
});

test('US-045 the edit of a cancelled or completed henna booking says E-118 and saves nothing', function () {
    formSave(hennaFields(['final_price' => '20.000']))->assertHasNoErrors();
    $booking = Booking::query()->firstOrFail();
    BookingCancellation::cancel($booking, (int) $booking->version, 'سبب', $this->em);

    Livewire::actingAs($this->em)->test(HennaBookingForm::class, ['booking' => $booking->id])
        ->assertSet('blocked', msg('E-118'))
        ->set('final_price', '50.000')
        ->call('save');

    expect($booking->fresh()->final_price_fils)->toBe(20000);
});

test('US-045 the warehouse gets no henna form', function () {
    $this->actingAs($this->wh)->get(route('bkg04.new'))->assertForbidden();
});

test('US-045 the form opens on the new route and shows the day total line', function () {
    $this->actingAs($this->em)->get(route('bkg04.new'))
        ->assertOk()
        ->assertSee('data-henna-total', false)
        ->assertSee('النسبة تُستحق من')
        ->assertDontSee('قيد البناء');
});

test('US-045 the customer, when chosen, is kept on the booking', function () {
    $customer = Customer::factory()->create(['name' => 'ليلى']);

    formSave(hennaFields(['customer_id' => $customer->id]))->assertHasNoErrors();

    expect(Booking::query()->firstOrFail()->customer_id)->toBe($customer->id);
});
