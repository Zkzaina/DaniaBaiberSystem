<?php

/*
 * US-034-d · Add other requests and external payments to a booking: BKG-03 #14 «+ طلب آخر», #15 «+ مدفوع خارجي» and
 * BKG-08 fields 15–17. AC-1 and AC-2 are the story's criteria; AC-3 is the review change: a draft creates no payable,
 * the payable comes on confirmation (US-036). Profit is BookingProfit::of() (BR-084), the one service the story asks for.
 */

use App\Enums\Role;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\LineEditor;
use App\Models\Booking;
use App\Models\BookingExternalPayment;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Payable;
use App\Models\User;
use App\Support\BookingLines;
use App\Support\BookingProfit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
});

/** The event form at the Souq branch for 20/06/2027, as a new draft. */
function x34dForm()
{
    return Livewire::actingAs(test()->em)->test(EventBookingForm::class)
        ->set('branch_id', (string) test()->souq->id)->set('event_type_id', (string) test()->wedding->id)
        ->set('event_date', '20/06/2027')->set('venue', 'قاعة الياسمين');
}

/** A line window (BKG-08) for an other request or an external payment, as the form opens it. */
function x34dWindow(string $kind)
{
    return Livewire::actingAs(test()->em)->test(LineEditor::class, [
        'branchId' => test()->souq->id, 'kind' => $kind,
    ]);
}

/** The row the window dispatched on «إضافة». */
function x34dRowOf($window): array
{
    $row = null;
    $window->assertDispatched('line-saved', function ($name, $params) use (&$row) {
        $row = $params['row'];

        return true;
    });

    return $row;
}

it('US-034-d AC-1 an external payment does not change the suggested price, and the booking profit drops by its amount', function () {
    $form = x34dForm()
        ->call('saveLine', x34dRowOf(x34dWindow('other_request')->set('extName', 'أجرة نقل')->set('unit', '200')->call('save')), null)
        ->assertHasNoErrors();
    expect($form->instance()->suggested())->toBe(200_000);

    $payment = x34dWindow('external_payment')->set('extName', 'إضاءة')->set('unit', '40')->set('payee', 'شركة الضوء')
        ->call('save')->assertHasNoErrors();
    $form->call('saveLine', x34dRowOf($payment), null)->call('saveDraft')->assertHasNoErrors();

    // The suggested price is the same: the payment is a cost, not a customer line (BR-083, A-36).
    expect($form->instance()->suggested())->toBe(200_000);

    $booking = Booking::query()->firstOrFail();
    $profit = BookingProfit::of($booking);
    expect($profit['price'])->toBe(200_000)
        ->and($profit['extpay'])->toBe(40_000)
        ->and($profit['total'])->toBe(200_000 - 40_000);

    // The payment is saved with its payee, outside the booking lines.
    expect(BookingExternalPayment::query()->where('booking_id', $booking->id)->value('payee'))->toBe('شركة الضوء')
        ->and($booking->items()->where('line_type', 'external_payment')->exists())->toBeFalse();
});

it('US-034-d AC-2 an other request raises the suggested price by its price', function () {
    $form = x34dForm()
        ->call('saveLine', x34dRowOf(x34dWindow('other_request')->set('extName', 'أجرة نقل')->set('unit', '200')->call('save')), null);
    expect($form->instance()->suggested())->toBe(200_000);

    $form->call('saveLine', x34dRowOf(x34dWindow('other_request')->set('extName', 'رسوم تعديل')->set('unit', '15')->call('save')), null);
    expect($form->instance()->suggested())->toBe(215_000);
});

it('US-034-d AC-3 on a draft: an external payment creates no payable (review change, A-25)', function () {
    $payment = x34dWindow('external_payment')->set('extName', 'إضاءة')->set('unit', '40')->call('save')->assertHasNoErrors();

    x34dForm()->call('saveLine', x34dRowOf($payment), null)->call('saveDraft')->assertHasNoErrors();

    expect(Payable::query()->count())->toBe(0)
        ->and(BookingExternalPayment::query()->whereNull('payable_id')->count())->toBe(1);
});

it('US-034-d an external payment must be more than zero (E-003)', function () {
    x34dWindow('external_payment')->set('extName', 'إضاءة')->set('unit', '0')->call('save')->assertHasErrors(['unit']);
});

it('US-034-d an other request may be zero (E-004 not raised)', function () {
    x34dWindow('other_request')->set('extName', 'هدية')->set('unit', '0')->call('save')
        ->assertHasNoErrors()->assertDispatched('line-saved');
});

it('US-034-d the name is required and at most 100 characters (E-001, E-009)', function () {
    x34dWindow('other_request')->set('extName', '')->set('unit', '5')->call('save')->assertHasErrors(['extName']);
    x34dWindow('external_payment')->set('extName', str_repeat('ا', 101))->set('unit', '5')->call('save')->assertHasErrors(['extName']);
});

it('US-034-d the payee is at most 100 characters and only for external payments', function () {
    x34dWindow('external_payment')->set('extName', 'إضاءة')->set('unit', '5')->set('payee', str_repeat('ا', 101))
        ->call('save')->assertHasErrors(['payee']);

    $row = x34dRowOf(x34dWindow('other_request')->set('extName', 'أجرة نقل')->set('unit', '5')->call('save'));
    expect($row['payee'])->toBeNull();
});

it('US-034-d neither kind shows a quantity field', function () {
    x34dWindow('other_request')->assertDontSee('data-qty');
    x34dWindow('external_payment')->assertDontSee('data-qty');
});

it('US-034-d a saved external payment comes back in the form with its payee and is not in the price', function () {
    x34dForm()->call('saveLine', x34dRowOf(x34dWindow('external_payment')->set('extName', 'إضاءة')->set('unit', '40')->set('payee', 'شركة الضوء')->call('save')), null)
        ->call('saveDraft')->assertHasNoErrors();

    $rows = BookingLines::rowsOf(Booking::query()->firstOrFail());
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['type'])->toBe(BookingLines::EXTERNAL_PAYMENT)
        ->and($rows[0]['payee'])->toBe('شركة الضوء')
        ->and($rows[0]['unit'])->toBe(40_000)
        ->and(BookingLines::suggested($rows))->toBe(0);
});

it('US-034-d a removed external payment is soft-deleted with the booking', function () {
    x34dForm()->call('saveLine', x34dRowOf(x34dWindow('external_payment')->set('extName', 'إضاءة')->set('unit', '40')->call('save')), null)
        ->call('saveDraft')->assertHasNoErrors();

    // Reopen the saved draft (its edit page), remove the payment, save again.
    $booking = Booking::query()->firstOrFail();
    Livewire::actingAs(test()->em)->test(EventBookingForm::class, ['booking' => $booking])
        ->call('dropLine', 0)
        ->call('saveDraft')->assertHasNoErrors();

    expect(BookingExternalPayment::query()->count())->toBe(0)
        ->and(BookingExternalPayment::withTrashed()->count())->toBe(1);
});
