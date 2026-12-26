<?php

/*
 * US-059 · WH-04 الشحنات الواردة and WH-05 استلام شحنة.
 * AC-1: an order shows on WH-04 as «منتظرة», and WH-05 lists its products and quantities.
 * AC-2: without a photo «تأكيد الاستلام» is not shown (BR-065).
 * AC-3: a shipment of 20 of a product with 5 in stock: after the receipt the quantity is 25 and N-16 goes out (BR-161).
 * Review changes: no price reaches the pages (BR-004); N-16 goes once to each manager and to whoever recorded the order;
 * the warehouse note is part of N-16; a shipment is received once, under a lock and a version check.
 */

use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Livewire\Warehouse\ShipmentPage;
use App\Livewire\Warehouse\ShipmentsPage;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseLine;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Photos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->admin = User::factory()->create(['role' => Role::AD]);
    $this->creator = User::factory()->create(['role' => Role::EM]);
    $this->wh = User::factory()->create(['role' => Role::WH]);
    $this->otherWh = User::factory()->create(['role' => Role::WH]);
    $this->supplier = Supplier::factory()->create(['name' => 'مطبعة الأمل']);
});

/** An order with its lines, as US-033 saves them: [product, qty, unit cost in fils]. */
function shipment(array $lines, array $attrs = []): Purchase
{
    $p = Purchase::factory()->create(array_merge([
        'supplier_id' => test()->supplier->id,
        'created_by' => test()->creator->id,
        'expected_date' => now()->addDays(2)->toDateString(),
    ], $attrs));
    foreach ($lines as $i => [$product, $qty, $unit]) {
        PurchaseLine::create(['purchase_id' => $p->id, 'product_id' => $product->id, 'qty' => $qty, 'unit_cost_fils' => $unit, 'total_fils' => $qty * $unit, 'sort' => $i]);
    }

    return $p->refresh();
}

/** A photo of the shipment, saved as the keeper's upload is. */
function shipPhoto(Purchase $p): void
{
    Photos::store(UploadedFile::fake()->image('shipment.jpg', 40, 30), $p, Purchase::PHOTOS, 0, test()->wh->id);
}

/** WH-05 opened for the shipment. */
function receiptPage(Purchase $p, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->wh)->test(ShipmentPage::class, ['purchase' => (string) $p->id]);
}

it('US-059 AC-1 an order shows on WH-04 as awaiting, and WH-05 lists its products and quantities without any price', function () {
    $trays = Product::factory()->create(['name' => 'علب شوكولا']);
    $bags = Product::factory()->create(['name' => 'أكياس حنة']);
    $p = shipment([[$trays, 20, 4321], [$bags, 5, 1500]]);

    $list = Livewire::actingAs($this->wh)->test(ShipmentsPage::class);
    $list->assertSeeHtml('data-shipment="'.$p->id.'"')
        ->assertSee($p->number)
        ->assertSee('مطبعة الأمل')
        ->assertSee('منتظرة');

    $page = receiptPage($p);
    $page->assertSee('علب شوكولا')->assertSee('أكياس حنة')->assertSee('الكمية المطلوبة');

    // BR-004: no unit cost, line total or order total reaches the screens (the rendered page and the Livewire snapshot)
    foreach ([$list->html(), $page->html()] as $html) {
        expect($html)->not->toContain('4.321')->not->toContain('4321')->not->toContain('93.920')->not->toContain('93920');
    }
    expect(json_encode(get_object_vars($page->instance())))->not->toContain('4321')->not->toContain('93920');
});

it('US-059 AC-2 without a photo the confirmation is not shown, and it appears after the first photo', function () {
    $p = shipment([[Product::factory()->create(), 5, 1000]]);

    receiptPage($p)->assertDontSeeHtml('data-confirm-job');

    shipPhoto($p);

    receiptPage($p)->assertSeeHtml('data-confirm-job');
});

it('US-059 AC-3 receiving 20 of a product with 5 in stock makes 25, the average moves, and N-16 goes out', function () {
    $tray = Product::factory()->create(['quantity' => 5, 'avg_cost_fils' => 2000]);
    $p = shipment([[$tray, 20, 3000]]);
    shipPhoto($p);

    receiptPage($p)->set('note', 'ناقص علبتين')->call('confirm')
        ->assertRedirect(route('wh04'));

    $tray->refresh();
    expect($tray->quantity)->toBe(25)
        ->and((int) $tray->avg_cost_fils)->toBe(2800)   // (5 × 2000 + 20 × 3000) ÷ 25
        ->and((int) $tray->last_purchase_cost_fils)->toBe(3000);
    expect($tray->movements()->where('reason', InventoryMovement::RECEIPT)->where('qty_change', 20)->count())->toBe(1);

    $p->refresh();
    expect($p->status)->toBe(PurchaseStatus::Received)
        ->and($p->received_by)->toBe($this->wh->id)
        ->and($p->received_at)->not->toBeNull();

    // N-16 to every manager and to whoever recorded the order, once each; the warehouse note is appended
    $sent = Notification::query()->where('code', 'N-16')->get();
    expect($sent->pluck('user_id')->sort()->values()->all())->toBe(collect([$this->admin->id, $this->creator->id])->sort()->values()->all());
    expect($sent->first()->text)->toBe('تم استلام الشحنة '.$p->number.' من مطبعة الأمل — ملاحظة: ناقص علبتين.');
    expect($sent->first()->link)->toBe(parse_url(route('sup05', $p->id), PHP_URL_PATH));

    expect(AuditLog::query()->where('action', 'confirm_receipt')->where('entity_id', $p->id)->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'stock_movement')->where('entity_id', $tray->id)->exists())->toBeTrue();
});

it('US-059 a shipment without a photo is refused and changes nothing', function () {
    $tray = Product::factory()->create(['quantity' => 5]);
    $p = shipment([[$tray, 20, 3000]]);

    receiptPage($p)->call('confirm');

    expect($p->refresh()->status)->toBe(PurchaseStatus::Awaiting)
        ->and($tray->refresh()->quantity)->toBe(5)
        ->and(Notification::query()->where('code', 'N-16')->exists())->toBeFalse();
});

it('US-059 a cancelled shipment says so, offers no confirmation and cannot be received', function () {
    $tray = Product::factory()->create(['quantity' => 5]);
    $p = shipment([[$tray, 20, 3000]], ['status' => PurchaseStatus::Cancelled]);
    shipPhoto($p);

    $page = receiptPage($p);
    $page->assertSee('أُلغيت هذه الشحنة.')->assertDontSeeHtml('data-confirm-job');
    $page->call('confirm');

    expect($p->refresh()->status)->toBe(PurchaseStatus::Cancelled)
        ->and($tray->refresh()->quantity)->toBe(5);
});

it('US-059 a shipment received meanwhile is not received twice', function () {
    $tray = Product::factory()->create(['quantity' => 5]);
    $p = shipment([[$tray, 20, 3000]]);
    shipPhoto($p);

    $page = receiptPage($p);   // opened while it was awaiting
    $p->update(['status' => PurchaseStatus::Received, 'received_at' => now(), 'received_by' => $this->otherWh->id]);
    $page->call('confirm');

    expect($tray->refresh()->quantity)->toBe(5);
});

it('US-059 a version change since the page was opened stops the receipt (E-905)', function () {
    $tray = Product::factory()->create(['quantity' => 5]);
    $p = shipment([[$tray, 20, 3000]]);
    shipPhoto($p);

    $page = receiptPage($p);
    $p->update(['expected_date' => now()->addDays(5)->toDateString()]);   // someone else changed the order
    $page->call('confirm');

    expect($p->refresh()->status)->toBe(PurchaseStatus::Awaiting)
        ->and($tray->refresh()->quantity)->toBe(5);
});

it('US-059 WH-04 lists the awaiting shipments by expected date with the late one tagged, and the received ones of the last 30 days', function () {
    $tray = Product::factory()->create();
    $late = shipment([[$tray, 1, 1]], ['expected_date' => now()->subDays(2)->toDateString()]);
    $soon = shipment([[$tray, 1, 1]], ['expected_date' => now()->addDay()->toDateString()]);
    $old = shipment([[$tray, 1, 1]], ['status' => PurchaseStatus::Received, 'received_at' => now()->subDays(40)]);
    $recent = shipment([[$tray, 1, 1]], ['status' => PurchaseStatus::Received, 'received_at' => now()->subDays(3)]);
    $cancelled = shipment([[$tray, 1, 1]], ['status' => PurchaseStatus::Cancelled]);

    $list = Livewire::actingAs($this->wh)->test(ShipmentsPage::class);
    $list->assertSeeHtml('data-shipment="'.$late->id.'"')
        ->assertSeeHtml('data-shipment="'.$soon->id.'"')
        ->assertDontSeeHtml('data-shipment="'.$old->id.'"')
        ->assertDontSeeHtml('data-shipment="'.$cancelled->id.'"')
        ->assertSee('متأخرة');

    $html = $list->html();
    expect(strpos($html, 'data-shipment="'.$late->id.'"'))->toBeLessThan(strpos($html, 'data-shipment="'.$soon->id.'"'));

    $list->call('show', 'received')
        ->assertSeeHtml('data-shipment="'.$recent->id.'"')
        ->assertDontSeeHtml('data-shipment="'.$old->id.'"')
        ->assertDontSeeHtml('data-shipment="'.$late->id.'"');
});

it('US-059 only the keeper and SA open WH-04 and WH-05', function () {
    $p = shipment([[Product::factory()->create(), 1, 1]]);

    $this->actingAs($this->wh)->get(route('wh04'))->assertOk();
    $this->actingAs($this->wh)->get(route('wh05', $p->id))->assertOk();
    $this->actingAs($this->admin)->get(route('wh04'))->assertForbidden();
    $this->actingAs($this->creator)->get(route('wh05', $p->id))->assertForbidden();
});

it('US-059 the keeper can open the photos of a shipment', function () {
    $p = shipment([[Product::factory()->create(), 1, 1]]);
    $photo = Photos::store(UploadedFile::fake()->image('shipment.jpg', 40, 30), $p, Purchase::PHOTOS, 0, $this->wh->id);

    $this->actingAs($this->wh)->get(route('media.show', $photo->id))->assertOk();
});
