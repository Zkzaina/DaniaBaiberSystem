<?php

/*
 * US-041 in a browser: «إلغاء الحجز» (BKG-14) with a reason asks C-107, and «إلغاء الحجز» in the dialog really
 * cancels the paid booking. The dialog must call the window's own confirmAnswer(): $wire.commit() is Livewire's
 * own sync and never reaches the server method.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
});

it('US-041 browser: the C-107 answer cancels a paid confirmed booking', function () {
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550099', 'whatsapp' => '962795550099']);
    $b = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => $branch->id,
        'event_type_id' => EventType::factory()->create(['name' => 'عرس'])->id, 'customer_id' => $customer->id,
        'event_date' => '2027-01-19', 'starts_at' => '2027-01-19 19:00', 'ends_at' => '2027-01-19 22:00',
        'final_price_fils' => 200_000, 'paid_fils' => 200_000, 'created_by' => $em->id, 'responsible_user_id' => $em->id,
    ]);
    BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 200_000]);
    $this->actingAs($em);

    visit(route('bkg14', $b->id))->resize(360, 740)
        ->type('#reason', 'طلب العميل')
        ->click('[data-cancel-form] [data-save]')
        ->assertSee(msg('C-107', ['الرقم' => $b->number]))
        ->click('[data-confirm="C-107"] [data-ok]')
        ->assertSee(msg('S-115', ['الرقم' => $b->number]))
        ->assertNoJavaScriptErrors();

    expect(Booking::find($b->id)->status)->toBe(BookingStatus::Cancelled);
});
