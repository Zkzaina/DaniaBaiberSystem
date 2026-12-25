<?php

/*
 * US-034-c · Add supplier items to a booking: BKG-03 #12 «+ غرض من مورد» and BKG-08 for a supplier item (fields 10–14 and
 * the customer's price). AC-1 to AC-3 are the story's criteria, tested in the event form through BKG-08. AC-2 is the
 * review change: a draft sends no message and creates no payable (A-25); the confirmed-booking part moved to US-036 and US-087.
 * The rules around them: the supplier is required, the customer's price is required and a zero cost is allowed, the
 * return to the supplier is not before the pickup (E-106), and a saved line keeps its own supplier even when it is disabled.
 */

use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\LineEditor;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->active = Supplier::factory()->create(['name' => 'مورد نشط للإضاءة']);
    $this->disabled = Supplier::factory()->create(['name' => 'مورد معطّل للإضاءة', 'is_active' => false]);
});

/** The event form at the Souq branch, for 20/06/2027, as a draft. */
function sup34cForm(?Booking $b = null)
{
    $lw = Livewire::actingAs(test()->em)->test(EventBookingForm::class, $b ? ['booking' => $b] : []);
    if ($b) {
        return $lw;
    }

    return $lw->set('branch_id', (string) test()->souq->id)->set('event_type_id', (string) test()->wedding->id)
        ->set('event_date', '20/06/2027');
}

/** BKG-08 for a supplier item, as the form opens it. */
function sup34cWindow(array $extra = [])
{
    return Livewire::actingAs(test()->em)->test(LineEditor::class, [
        'branchId' => test()->souq->id, 'kind' => 'external_item', ...$extra,
    ]);
}

/** Fills the supplier item's fields, as a user does: 2 at 100 to the customer, cost 40, picked up 19/06 6 pm, back 21/06 9 am. */
function sup34cFill($window)
{
    return $window->set('supplierId', (string) test()->active->id)
        ->set('extName', 'كشافات إضاءة')
        ->set('qty', '2')
        ->set('unitCost', '40')
        ->set('unit', '100')
        ->set('pickup', '19/06/2027')->set('pickupTime', '6:00 م')
        ->set('back', '21/06/2027')->set('backTime', '9:00 ص');
}

/** The row BKG-08 dispatched, captured from its event. */
function sup34cRowOf($window): array
{
    $row = null;
    $window->assertDispatched('line-saved', function ($name, $params) use (&$row) {
        $row = $params['row'];

        return true;
    });

    return $row;
}

it('US-034-c AC-1 a supplier item saved with the booking shows «مطلوب», and its cost is not in the customer price', function () {
    $window = sup34cFill(sup34cWindow())->call('save')->assertHasNoErrors();

    $form = sup34cForm()->set('venue', 'قاعة الياسمين')
        ->call('saveLine', sup34cRowOf($window), null)
        ->call('saveDraft')->assertHasNoErrors();

    $line = BookingItem::query()->where('line_type', LineType::ExternalItem->value)->firstOrFail();
    expect($line->supplier_id)->toBe(test()->active->id)
        ->and($line->ref_id)->toBeNull()
        ->and($line->cost_fils)->toBe(40_000)
        ->and($line->unit_price_fils)->toBe(100_000)
        ->and($line->supplier_return_status)->toBe('ordered')
        ->and($line->supplier_confirmed_at)->toBeNull()
        ->and($line->supplier_receive_at?->format('Y-m-d H:i'))->toBe('2027-06-19 18:00')
        ->and($line->supplier_return_at?->format('Y-m-d H:i'))->toBe('2027-06-21 09:00');

    // The customer's price is 2 × 100 = 200. The cost (2 × 40 = 80) is not in it (BR-071).
    expect($form->instance()->suggested())->toBe(200_000);

    // The saved booking shows the line with its status.
    $booking = Booking::query()->firstOrFail();
    sup34cForm($booking)->assertSee('كشافات إضاءة')->assertSee('مطلوب')->assertSee($this->active->name);
});

it('US-034-c AC-2 on a draft: a supplier item sends no message and creates no payable (review change, A-25)', function () {
    $window = sup34cFill(sup34cWindow())->call('save')->assertHasNoErrors();

    sup34cForm()->set('venue', 'قاعة الياسمين')
        ->call('saveLine', sup34cRowOf($window), null)
        ->call('saveDraft')->assertHasNoErrors();

    expect(Message::query()->count())->toBe(0)
        ->and(Payable::query()->count())->toBe(0);
});

it('US-034-c AC-3 an inactive supplier is not offered when a supplier is picked for the line', function () {
    sup34cWindow()
        ->assertSee($this->active->name)
        ->assertDontSee($this->disabled->name);
});

it('US-034-c the supplier is required (E-001)', function () {
    sup34cWindow()->set('extName', 'كشافات')->set('qty', '1')->set('unitCost', '0')->set('unit', '10')
        ->call('save')->assertHasErrors(['supplier']);
});

it('US-034-c the customer price is required (E-001) and a zero cost is allowed', function () {
    sup34cFill(sup34cWindow())->set('unit', '')->call('save')->assertHasErrors(['unit']);

    sup34cFill(sup34cWindow())->set('unitCost', '0')->call('save')->assertHasNoErrors()->assertDispatched('line-saved');
});

it('US-034-c the return to the supplier before the pickup is refused (E-106)', function () {
    sup34cFill(sup34cWindow())
        ->set('pickup', '20/06/2027')->set('pickupTime', '6:00 م')
        ->set('back', '19/06/2027')->set('backTime', '6:00 م')
        ->call('save')->assertHasErrors(['back']);
});

it('US-034-c a saved supplier item keeps its supplier even when that supplier is disabled now', function () {
    $prefill = [
        'type' => LineType::ExternalItem->value, 'ref_id' => null, 'name' => 'مصباح', 'qty' => 1, 'unit' => 50_000,
        'cost' => 20_000, 'supplier' => test()->disabled->id, 'pickup' => null, 'back' => null,
        'due' => null, 'note' => null, 'options' => null, 'id' => 1, 'uid' => 'b1', 'parent' => null,
    ];

    sup34cWindow(['prefill' => $prefill])->assertSee($this->disabled->name);
});

it('US-034-c «+ مورد جديد» returns from SUP-02 with the new supplier chosen', function () {
    $new = Supplier::factory()->create(['name' => 'مورد جديد من النافذة']);

    sup34cWindow()->call('supplierSaved', $new->id, 'line')
        ->assertSet('supplierId', (string) $new->id);
});
