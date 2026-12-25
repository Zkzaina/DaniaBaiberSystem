<?php

/*
 * US-038 · the security deposit on BKG-03 (fields 26–28, «+ تأمين»): an amount needs a type (E-120); a draft keeps the deposit
 * unrecorded (team decision 4); «حفظ وتأكيد» records it in the same transaction as the booking and its «عربون».
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Livewire\Bookings\EventBookingForm;
use App\Models\Booking;
use App\Models\BookingSecurity;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'ريم']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
});

/** Every confirmation field filled, final price 500, no deposit yet (as in SaveAndConfirmTest). */
function secFilled()
{
    return Livewire::actingAs(test()->em)->test(EventBookingForm::class)
        ->set('branch_id', (string) test()->souq->id)
        ->set('event_type_id', (string) test()->wedding->id)->set('event_date', '20/06/2027')
        ->set('start', '7:00 م')->set('end', '11:00 م')->set('venue', 'قاعة الياسمين')
        ->set('final_price', '500');
}

test('US-038 AC-1 on BKG-03 an amount without a type gives E-120 under «النوع»', function () {
    secFilled()->set('deposit', '100')->set('pay_method', 'cash')->set('security', '100')
        ->call('checkConfirm')->assertHasErrors(['security_type']);

    expect(BookingSecurity::count())->toBe(0);
});

test('US-038 a draft keeps its deposit unrecorded: no revenue entry until «حفظ وتأكيد»', function () {
    secFilled()->set('security', '100')->set('security_type', 'refundable')->call('saveDraft')->assertHasNoErrors();

    $b = Booking::sole();
    expect($b->status)->toBe(BookingStatus::Draft);
    $row = BookingSecurity::sole();
    expect($row->transaction_id)->toBeNull()->and($row->amount_fils)->toBe(100_000);
    expect(Transaction::where('kind', 'security')->count())->toBe(0);
});

test('US-038 «حفظ وتأكيد» records the deposit with the booking and its «عربون» (pending, outside the remaining)', function () {
    secFilled()->set('deposit', '100')->set('pay_method', 'cash')
        ->set('security', '50')->set('security_type', 'refundable')->set('security_method', 'cash')
        ->call('checkConfirm')->assertHasNoErrors()
        ->call('saveConfirm')->assertHasNoErrors();

    $b = Booking::sole();
    expect($b->status)->toBe(BookingStatus::Confirmed);
    $tx = Transaction::where('kind', 'security')->sole();
    expect($tx->amount_fils)->toBe(50_000)->and($tx->status->value)->toBe('pending');
    expect(BookingSecurity::sole()->transaction_id)->toBe($tx->id);
    // the deposit is not part of the remaining: 500 less the 100 «عربون» only (A-56)
    expect(BookingBalance::remaining($b))->toBe(400_000);
});
