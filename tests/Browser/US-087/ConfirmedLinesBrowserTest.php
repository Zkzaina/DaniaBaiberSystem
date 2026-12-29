<?php

/*
 * US-087 in a browser on a phone (360 px): the lines of a confirmed event. «تعديل» on a supplier item opens BKG-08 over the form,
 * the new quantity changes the price, «حفظ التعديلات» asks C-113 with the supplier's name, and «حفظ وإرسال» sends N-11.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
});

it('US-087 browser: a supplier item of a confirmed event changes on a phone, after C-113', function () {
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $supplier = Supplier::factory()->create(['name' => 'زهور الشمال', 'phone' => '962796666666']);
    $b = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => $branch->id, 'customer_id' => null, 'venue' => 'قاعة الياسمين',
        'event_type_id' => EventType::factory()->create(['name' => 'عرس'])->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'final_price_fils' => 30_000, 'created_by' => $em->id, 'responsible_user_id' => $em->id,
    ]);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'supplier_id' => $supplier->id, 'name_snapshot' => 'كراسي ذهبية', 'qty' => 10,
        'unit_price_fils' => 3_000, 'total_fils' => 30_000, 'cost_fils' => 2_000, 'supplier_receive_at' => null, 'supplier_return_at' => null, 'supplier_return_status' => 'ordered']);
    $this->actingAs($em);

    $page = visit(route('bkg03', $b->id))->resize(360, 740)->click('[data-step="2"]')->assertSee('كراسي ذهبية');
    expect($page->script('document.documentElement.scrollWidth <= 360'))->toBeTrue();

    $page->click('[data-act="edit-line"]')->assertSee('تعديل البند')
        ->fill('#qty', '12')->click('[data-line-window] [data-ok]')
        ->assertSee('12 × 3')
        ->click('[data-step="4"]')->assertSee('كمية «كراسي ذهبية»')
        ->click('[data-bm] [data-save-changes]')
        ->assertSee(msg('C-113', ['القائمة' => 'زهور الشمال']))
        ->click('[data-confirm="C-113"] [data-ok]')
        ->assertSee(msg('S-103', ['الرقم' => $b->number]))
        ->assertNoJavaScriptErrors();

    expect($b->items()->sole()->qty)->toBe(12)->and((int) $b->fresh()->final_price_fils)->toBe(36_000)
        ->and(Message::sole()->template_code)->toBe('N-11');
});
