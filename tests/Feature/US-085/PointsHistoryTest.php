<?php

/*
 * US-085 · A customer's points balance and history (CUS-03 «سجل النقاط», CMP-10). AC-1 to AC-4 are the story's criteria.
 * The review changes: AC-1 tests the display with ledger rows written directly (the cancel flow is US-086-a); AC-4 tests
 * only that each customer's tab shows her own lines (the earning rule is US-083); an imported customer with no points
 * shows 0 (moved from US-015-a AC-4).
 */

use App\Enums\BookingStatus;
use App\Enums\PointsKind;
use App\Enums\Role;
use App\Livewire\Bookings\PaymentForm;
use App\Livewire\Customers\CustomerPage;
use App\Livewire\Customers\CustomerPicker;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $this->souq->id]);
    $this->customer = Customer::factory()->create(['name' => 'سارة الخطيب']);
});

/** A line of the points book, written directly (as the earning and the spending rules write them). */
function pointLine(Customer $c, PointsKind $kind, int $points, ?Booking $b = null, ?string $note = null): PointsEntry
{
    return PointsEntry::create([
        'customer_id' => $c->id, 'kind' => $kind, 'points' => $points, 'booking_id' => $b?->id,
        'note' => $note, 'created_by' => test()->em->id,
    ]);
}

function confirmedBooking(Customer $c): Booking
{
    return Booking::factory()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed, 'final_price_fils' => 100_000,
        'paid_fils' => 0, 'customer_id' => $c->id,
    ]);
}

/** CUS-03 opened on a tab, as the user sees it. */
function customerPage(Customer $c, User $as, string $tab = 'points')
{
    return Livewire::actingAs($as)->test(CustomerPage::class, ['customer' => $c->id])->call('show', $tab);
}

test('US-085 AC-1 after a cancelled payment took 5 points back, the history shows the deduction and a balance of −5 in red, and the method is not offered', function () {
    $b = confirmedBooking($this->customer);
    pointLine($this->customer, PointsKind::Earned, 5, $b, 'مكتسبة من الحجز '.$b->number);
    pointLine($this->customer, PointsKind::Earned, 5, $b, 'مكتسبة من الحجز '.$b->number);
    pointLine($this->customer, PointsKind::Redeemed, -10, $b, 'استخدام في الحجز '.$b->number);
    pointLine($this->customer, PointsKind::Deducted, -5, $b, 'خصم بعد إلغاء دفعة');

    customerPage($this->customer, $this->ad)
        ->assertSee('خصم بعد إلغاء دفعة')
        ->assertSeeHtml('class="num err-t" data-balance')
        ->assertSee('−5 نقطة')
        ->assertSeeHtml('data-fig="points" class="err-t"')
        ->assertSee('−5 نقطة = −0.500 د.أ');

    $methods = Livewire::actingAs($this->em)->test(PaymentForm::class, ['booking' => $b])->instance()->methods();
    expect($methods)->not->toHaveKey('loyalty_points');
});

test('US-085 AC-2 the balance shows in CUS-03, in the customer picker and in the payment choices, never in CUS-01', function () {
    pointLine($this->customer, PointsKind::Earned, 52);
    $b = confirmedBooking($this->customer);

    // CUS-03: the figure of the header
    customerPage($this->customer, $this->ad, 'bookings')
        ->assertSeeHtml('data-fig="points"')
        ->assertSee('52 نقطة = 5.200 د.أ');

    // CMP-10: each result shows the points, and the chosen customer gets the line under the field
    Livewire::actingAs($this->em)->test(CustomerPicker::class)
        ->set('q', 'سارة')
        ->assertSee('52 نقطة')
        ->call('choose', $this->customer->id)
        ->assertSee('نقاط الولاء 52 نقطة = 5.200 د.أ');

    // the payment choices: the method with the balance
    $methods = Livewire::actingAs($this->em)->test(PaymentForm::class, ['booking' => $b])->instance()->methods();
    expect($methods)->toHaveKey('loyalty_points', 'نقاط الولاء (52 نقطة = 5.200 د.أ)');

    // CUS-01: the list shows no balance
    $this->actingAs($this->ad)->get(route('cus01'))
        ->assertOk()
        ->assertDontSee('نقاط الولاء')
        ->assertDontSee('نقطة');
});

test('US-085 AC-3 any user who opens the history sees read-only lines and no adjustment action', function () {
    $b = confirmedBooking($this->customer);
    pointLine($this->customer, PointsKind::Earned, 10, $b, 'مكتسبة من الحجز '.$b->number);

    foreach ([$this->ad, $this->em] as $user) {
        $html = customerPage($this->customer, $user)->html();
        preg_match('/data-pane="points".*?<\/section>/su', $html, $pane);

        expect($pane[0] ?? '')->toContain('data-points=')
            ->and($pane[0] ?? '')->not->toContain('<button')
            ->and($pane[0] ?? '')->not->toContain('<form')
            ->and($pane[0] ?? '')->not->toContain('<input')
            ->and($pane[0] ?? '')->not->toContain('wire:click');
    }
});

test('US-085 AC-4 when the booking changes customer, the earned points stay with the first customer', function () {
    $other = Customer::factory()->create(['name' => 'ليلى الحسن']);
    $b = confirmedBooking($this->customer);
    pointLine($this->customer, PointsKind::Earned, 8, $b, 'مكتسبة من الحجز '.$b->number);

    $b->customer_id = $other->id;
    $b->saveQuietly();

    customerPage($this->customer, $this->ad)->assertSee('مكتسبة من الحجز '.$b->number)->assertSee('+8');
    customerPage($other, $this->ad)->assertSee('لا توجد حركات نقاط.')->assertDontSee('مكتسبة من الحجز '.$b->number);
});

test('US-085 the history is newest first, with the balance after each line', function () {
    $b = confirmedBooking($this->customer);
    pointLine($this->customer, PointsKind::Earned, 5, $b, 'أول حركة');
    pointLine($this->customer, PointsKind::Earned, 3, $b, 'ثاني حركة');

    $html = customerPage($this->customer, $this->ad)->html();

    expect(strpos($html, 'ثاني حركة'))->toBeLessThan(strpos($html, 'أول حركة'));
    // after the first line the balance is 5, after the second 8
    expect($html)->toContain('>5 نقطة</b>')->toContain('>8 نقطة</b>');
});

test('US-085 (moved from US-015-a AC-4) a customer with no points shows 0 in CUS-03', function () {
    customerPage($this->customer, $this->ad, 'bookings')
        ->assertSee('0 نقطة = 0 د.أ');
});
