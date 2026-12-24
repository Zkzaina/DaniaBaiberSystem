<?php

/*
 * US-048b in a browser, at phone width 360 px: BKG-07 opens a tab on click, «تسجيل دفعة» opens BKG-10 as a window over
 * the page, the payment is recorded with S-109, and «إغلاق» closes the window and refreshes the strip and «الدفعات».
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
});

it('US-048 on a phone: the tabs open on click, and «تسجيل دفعة» records a payment in a window over the page', function () {
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $b = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => $branch->id, 'event_type_id' => EventType::factory()->create(['name' => 'عرس'])->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'final_price_fils' => 650_000, 'paid_fils' => 0, 'created_by' => $em->id, 'responsible_user_id' => $em->id,
    ]);
    $this->actingAs($em);

    $page = visit('/bookings/'.$b->id)->resize(360, 740);
    $page->assertSee($b->number)
        ->assertSee(money(650_000))
        ->click('[data-tab="payments"]')
        ->assertSee('لا توجد دفعات بعد.')
        ->click('[data-tab="warehouse"]')
        ->assertSee('لا توجد مهام مستودع لهذا الحجز.')
        ->assertMissing('[data-payment-form]')
        ->click('[data-act="pay"]')
        ->assertVisible('[data-payment-form]')
        ->assertSee('المتبقي:')
        ->type('#amount', '100')
        ->click('[data-payment-form] [data-submit]')
        ->assertSee(msg('S-109', ['المبلغ' => '100']))
        ->click('[data-payment-form] [data-done]')
        ->assertMissing('[data-payment-form]')
        ->assertScript('document.querySelector(\'[data-fig="paid"]\').textContent.trim()', money(100_000))
        ->assertScript('document.querySelector(\'[data-fig="remaining"]\').textContent.trim()', money(550_000))
        ->click('[data-tab="payments"]')
        ->assertSee('عربون')
        ->assertDontSee('لا توجد دفعات بعد.')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();

    expect((int) BookingPayment::where('booking_id', $b->id)->sum('amount_fils'))->toBe(100_000)
        ->and($b->fresh()->paid_fils)->toBe(100_000);
});
