<?php

/*
 * US-036 · the external payments of a booking become payables when it is confirmed (BR-083, BR-091). This is the part of
 * US-034-d AC-3 that moved here (review change): a draft creates no payable, the confirmation does. The profit (BR-084)
 * counts each payment once, before and after the payable exists.
 */

use App\Enums\BookingStatus;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingExternalPayment;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Payable;
use App\Models\User;
use App\Support\BookingProfit;
use App\Support\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962791230011']);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
});

/** A draft for 20/06/2027 with final price 500 JOD, created by the staff member. */
function extDraft(): Booking
{
    return Booking::factory()->create([
        'status' => BookingStatus::Draft, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'venue' => 'قاعة الياسمين', 'final_price_fils' => 500_000, 'paid_fils' => 0,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
}

/** A «مدفوع خارجي» row of the booking, as BKG-08 saves it with the booking. */
function extPayment(Booking $b, string $name, int $fils, ?string $payee = null): BookingExternalPayment
{
    return $b->externalPayments()->create(['name' => $name, 'payee' => $payee, 'amount_fils' => $fils, 'sort_order' => 1]);
}

/** The first payment in BKG-10 confirms the draft (US-035, US-036b). */
function extConfirm(Booking $b): void
{
    PaymentRecorder::record($b->id, [
        'amount' => 100_000, 'method' => PaymentMethod::Cash, 'branch_id' => $b->branch_id,
        'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => test()->em->id, 'reference_no' => null, 'note' => null,
    ], test()->em);
}

it('US-036 AC-3 external payment: a payable is due on the event day for each one when the booking is confirmed, linked to its row', function () {
    $b = extDraft();
    $pay = extPayment($b, 'إضاءة', 40_000, 'شركة الضوء');
    extPayment($b, 'أجرة سائق', 15_000);

    // A draft creates no payable (A-25).
    expect(Payable::query()->where('type', PayableType::ExternalPayment)->count())->toBe(0);

    extConfirm($b);

    $payables = Payable::query()->where('type', PayableType::ExternalPayment)->orderBy('id')->get();
    expect($payables)->toHaveCount(2)
        ->and($payables[0]->amount_fils)->toBe(40_000)
        ->and($payables[0]->description)->toBe('إضاءة — شركة الضوء')
        ->and($payables[0]->due_date->toDateString())->toBe('2027-06-20')
        ->and($payables[0]->status)->toBe(PayableStatus::Due)
        ->and($payables[0]->booking_id)->toBe($b->id)
        ->and($payables[1]->description)->toBe('أجرة سائق')
        ->and($pay->fresh()->payable_id)->toBe($payables[0]->id);
});

it('US-036 AC-3 external payment: the profit counts each payment once, before and after confirmation', function () {
    $b = extDraft();
    extPayment($b, 'إضاءة', 40_000);

    expect(BookingProfit::of($b->fresh())['extpay'])->toBe(40_000);

    extConfirm($b);

    $after = BookingProfit::of($b->fresh());
    expect($after['extpay'])->toBe(40_000)
        ->and($after['total'])->toBe(500_000 - 40_000)
        ->and(Booking::query()->find($b->id)->status)->toBe(BookingStatus::Confirmed);
});

it('US-036 AC-3 external payment: a cancelled payable leaves the profit, and the row is not counted again', function () {
    $b = extDraft();
    extPayment($b, 'إضاءة', 40_000);
    extConfirm($b);

    Payable::query()->where('type', PayableType::ExternalPayment)->update(['status' => PayableStatus::Cancelled]);

    expect(BookingProfit::of($b->fresh())['extpay'])->toBe(0);
});
