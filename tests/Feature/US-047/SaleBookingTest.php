<?php

/*
 * US-047 · Record a product sale: BKG-06 «نموذج بيع منتجات», the «تغيير الحالة» action of BKG-07 (#24) for a made-to-order
 * line, and the completion check E-126 of BKG-15 (US-042). AC-1 to AC-4 are the story's criteria. Review changes tested here:
 * a sale is saved Confirmed at once, a shortage refuses (the stock is never taken below zero), a cancelled sale returns its
 * ready products (A-33, moved from US-041), each stock change writes «حركة مخزون», the product cost is the average cost of
 * the sale (BR-161), and a sale gives no commission (BR-150).
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PayableType;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\CompletionWindow;
use App\Livewire\Bookings\LineEditor;
use App\Livewire\Bookings\SaleBookingForm;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Message;
use App\Models\Payable;
use App\Models\Product;
use App\Models\User;
use App\Support\BookingCancellation;
use App\Support\BookingCompletion;
use App\Support\BookingLines;
use App\Support\ConfirmationEffects;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    Settings::put('auto_review_link', '1');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['branch_id' => $this->souq->id]);
    // a ready product with 3 in stock, average cost 2.000 JOD (the factory's default)
    $this->rose = Product::factory()->withPrices(10_000)->create(['name' => 'وردة', 'quantity' => 3]);
    // a made-to-order product: no stock, a lead time
    $this->bouquet = Product::factory()->madeToOrder()->withPrices(15_000)->create(['name' => 'بوكيه حسب الطلب']);
    $this->ali = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
});

/** The sale's fields: a sale of 20.000 JOD paid in full, unless the test changes them. */
function saleFields(array $over = []): array
{
    return array_merge(['final_price' => '20.000', 'paid_now' => '20.000'], $over);
}

/** A product row as BKG-08 hands it back. */
function saleRow(Product $p, int $qty, ?string $due = null): array
{
    return ['type' => LineType::Product->value, 'ref_id' => $p->id, 'name' => $p->name, 'qty' => $qty,
        'unit' => 10_000, 'edited' => false, 'options' => null, 'note' => null, 'due' => $due, 'id' => null];
}

/** A sale form with the fields set and the rows added (through the line-saved path). */
function saleForm(array $fields = [], array $rows = [])
{
    $component = Livewire::actingAs(test()->em)->test(SaleBookingForm::class);
    foreach ($fields as $name => $value) {
        $component->set($name, $value);
    }
    foreach ($rows as $row) {
        $component->call('saveLine', $row);
    }

    return $component;
}

/** The sale saved by the form, with one made-to-order bouquet (due 30/12) and, when asked, paid in full. */
function saleWithMadeToOrder(bool $paid = false): Booking
{
    $fields = $paid ? saleFields(['final_price' => '15.000', 'paid_now' => '15.000']) : saleFields(['final_price' => '15.000', 'paid_now' => '']);
    saleForm($fields, [saleRow(test()->bouquet, 1, '2026-12-30')])->call('save')->assertHasNoErrors();

    return Booking::query()->where('type', BookingType::Sale->value)->sole();
}

it('US-047 AC-1 a ready product with 3 in stock: a quantity of 5 shows E-109, and the sale refuses the same quantity', function () {
    Livewire::actingAs(test()->em)->test(LineEditor::class, ['branchId' => test()->souq->id, 'kind' => 'product'])
        ->call('pick', (string) test()->rose->id)->set('qty', '5')->call('save')
        ->assertHasErrors(['qty'])
        ->assertSee(msg('E-109', ['المنتج' => 'وردة', 'المتوفر' => 3]));

    saleForm(saleFields(), [saleRow(test()->rose, 5)])->call('save')
        ->assertHasErrors(['lines'])
        ->assertSee(msg('E-109', ['المنتج' => 'وردة', 'المتوفر' => 3]));
    expect(Booking::query()->where('type', BookingType::Sale->value)->count())->toBe(0);
});

it('US-047 AC-2 a sale of 2 ready products paid in full with «إنهاء البيع الآن» ticked is completed, and the stock falls by 2', function () {
    saleForm(saleFields(['customer_id' => test()->ali->id]), [saleRow(test()->rose, 2)])
        ->set('complete_now', true)
        ->call('save')
        ->assertHasNoErrors();

    $b = Booking::query()->where('type', BookingType::Sale->value)->sole();
    expect($b->status)->toBe(BookingStatus::Completed);
    expect(Product::find(test()->rose->id)->quantity)->toBe(1);

    // each stock change writes one «حركة مخزون» line and one movement; the line keeps the average cost of the sale (BR-161)
    expect((int) InventoryMovement::query()->where('reason', InventoryMovement::SALE)->sum('qty_change'))->toBe(-2);
    expect(AuditLog::query()->where('action', 'stock_movement')->count())->toBe(1);
    expect((int) $b->items()->where('line_type', LineType::Product->value)->sole()->cost_fils)->toBe(4_000);

    // no commission on a sale (BR-150); N-12 goes to the customer with a number when she completes it (the team's N-12 rule)
    expect(Commission::query()->count())->toBe(0);
    expect(Message::query()->where('template_code', 'N-12')->where('recipient_type', 'customer')->count())->toBe(1);
});

it('US-047 AC-3 a made-to-order line «مطلوب» offers only its next state, and each change is saved (S-122)', function () {
    $b = saleWithMadeToOrder();
    $line = $b->items()->where('line_type', LineType::Product->value)->sole();
    expect($line->product_status)->toBe('ordered');

    $page = Livewire::actingAs(test()->em)->test(BookingPage::class, ['booking' => $b->id])->call('show', 'lines')
        ->assertSee('مطلوب')
        ->assertSee('data-advance-product', false);

    $page->call('advanceProduct', $line->id)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('S-122', ['الحالة' => 'قيد التجهيز']));
    expect($line->fresh()->product_status)->toBe('in_preparation');

    $page->call('advanceProduct', $line->id);
    expect($line->fresh()->product_status)->toBe('ready');

    $page->call('advanceProduct', $line->id);
    expect($line->fresh()->product_status)->toBe('delivered');

    // a delivered line has no next state: no button, and a call changes nothing
    $page->assertDontSee('data-advance-product', false)
        ->call('advanceProduct', $line->id);
    expect($line->fresh()->product_status)->toBe('delivered');
    expect(AuditLog::query()->where('action', 'product_status')->count())->toBe(3);
});

it('US-047 AC-4 a sale with a made-to-order product not yet delivered cannot be completed (E-126, BKG-15)', function () {
    $b = saleWithMadeToOrder(paid: true);
    expect(BookingCompletion::status($b)['blocked'])->toBe('E-126');
    expect(fn () => BookingCompletion::complete($b, (int) $b->version, test()->em))->toThrow(Refusal::class);
    Livewire::actingAs(test()->em)->test(CompletionWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->assertSee(msg('E-126'));

    // once the product is delivered, the completion goes through
    $line = $b->items()->where('line_type', LineType::Product->value)->sole();
    $page = Livewire::actingAs(test()->em)->test(BookingPage::class, ['booking' => $b->id])->call('show', 'lines');
    foreach (range(1, 3) as $_) {
        $page->call('advanceProduct', $line->id);
    }
    expect(BookingCompletion::status($b->fresh())['blocked'])->toBeNull();
    expect(BookingCompletion::complete($b->fresh(), (int) $b->fresh()->version, test()->em))->toBeTrue();
    expect($b->fresh()->status)->toBe(BookingStatus::Completed);
});

it('US-047 E-105 a sale without a product is not saved', function () {
    saleForm(saleFields())->call('save')
        ->assertHasErrors(['lines'])
        ->assertSee(msg('E-105'));

    expect(Booking::query()->where('type', BookingType::Sale->value)->count())->toBe(0);
});

it('US-047 a second sale of the same product is refused when the stock is gone (E-109 at save)', function () {
    saleForm(saleFields(['final_price' => '30.000', 'paid_now' => '30.000']), [saleRow(test()->rose, 3)])->call('save')->assertHasNoErrors();
    expect(Product::find(test()->rose->id)->quantity)->toBe(0);

    saleForm(saleFields(['final_price' => '10.000', 'paid_now' => '10.000']), [saleRow(test()->rose, 1)])->call('save')
        ->assertHasErrors(['lines'])
        ->assertSee(msg('E-109', ['المنتج' => 'وردة', 'المتوفر' => 0]));
    expect(Product::find(test()->rose->id)->quantity)->toBe(0);
});

it('US-047 a sale never takes stock below zero: a shortage at the stock take refuses and nothing is written', function () {
    $b = Booking::factory()->sale()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Confirmed,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    BookingItem::factory()->ofType(LineType::Product)->create([
        'booking_id' => $b->id, 'ref_id' => test()->rose->id, 'name_snapshot' => 'وردة',
        'qty' => 5, 'unit_price_fils' => 10_000, 'total_fils' => 50_000,
    ]);

    expect(fn () => ConfirmationEffects::apply($b->fresh(), test()->em))->toThrow(Refusal::class);
    expect(Product::find(test()->rose->id)->quantity)->toBe(3);
    expect(AuditLog::query()->where('action', 'stock_movement')->count())->toBe(0);
});

it('US-047 AC-5 (moved from US-041) cancelling a sale returns its ready products to stock', function () {
    saleForm(saleFields(['paid_now' => '']), [saleRow(test()->rose, 2)])->call('save')->assertHasNoErrors();
    $b = Booking::query()->where('type', BookingType::Sale->value)->sole();
    expect(Product::find(test()->rose->id)->quantity)->toBe(1);

    expect(BookingCancellation::cancel($b, (int) $b->version, 'تغيير رأي العميلة', test()->em))->toBeTrue();

    expect(Product::find(test()->rose->id)->quantity)->toBe(3);
    expect((int) InventoryMovement::query()->where('reason', InventoryMovement::CANCEL)->sum('qty_change'))->toBe(2);
    // one «حركة مخزون» line for the sale and one for its cancellation
    expect(AuditLog::query()->where('action', 'stock_movement')->count())->toBe(2);
});

it('US-047 a payment above the final price shows E-102 under «المدفوع الآن», and loyalty points are not offered', function () {
    saleForm(saleFields(['paid_now' => '25.000']), [saleRow(test()->rose, 2)])->call('save')
        ->assertHasErrors(['paid_now'])
        ->assertSee(msg('E-102', ['المتبقي' => Money::number(20_000)]));
    expect(Booking::query()->where('type', BookingType::Sale->value)->count())->toBe(0);

    $form = saleForm(['customer_id' => test()->ali->id]);
    expect(array_keys($form->instance()->payMethods()))->not->toContain('loyalty_points');
});

it('US-047 a made-to-order product without a delivery date shows E-001 under the date in BKG-08', function () {
    Livewire::actingAs(test()->em)->test(LineEditor::class, ['branchId' => test()->souq->id, 'kind' => 'product'])
        ->call('pick', (string) test()->bouquet->id)->set('qty', '1')->set('due', '')->call('save')
        ->assertHasErrors(['due'])
        ->assertSee(msg('E-001'));
});

it('US-047 the warehouse has no access to the sale form', function () {
    Livewire::actingAs(test()->wh)->test(SaleBookingForm::class)->assertForbidden();
});

it('US-047 the suggested price counts products and other requests, and the final price follows it until typed by hand (BR-034, BR-085)', function () {
    $form = saleForm(['paid_now' => ''], [saleRow(test()->rose, 2)]);
    $form->call('saveLine', [
        'type' => LineType::OtherRequest->value, 'ref_id' => null, 'name' => 'تزيين الطاولة', 'qty' => 1,
        'unit' => 5_000, 'edited' => false, 'options' => null, 'note' => null, 'due' => null, 'id' => null,
    ]);

    expect($form->instance()->suggested())->toBe(25_000);
    $form->assertSet('final_price', Money::forInput(25_000));

    // typed by hand: the final price no longer follows; «اعتماد السعر المقترح» gives the suggested price back
    $form->set('final_price', '30.000')->call('acceptSuggested')->assertSet('final_price', Money::forInput(25_000));
});

it('US-047 an external payment is a cost: it stays out of the suggested price and makes a payable on save (BR-083)', function () {
    saleForm(saleFields(['final_price' => '20.000', 'paid_now' => '']), [
        saleRow(test()->rose, 2),
        ['type' => BookingLines::EXTERNAL_PAYMENT, 'ref_id' => null, 'name' => 'مصور', 'qty' => 1, 'unit' => 7_000,
            'edited' => false, 'options' => null, 'note' => null, 'due' => null, 'id' => null, 'payee' => 'أحمد'],
    ])->call('save')->assertHasNoErrors();

    $b = Booking::query()->where('type', BookingType::Sale->value)->sole();
    expect((int) $b->final_price_fils)->toBe(20_000);
    expect($b->externalPayments()->sole()->amount_fils)->toBe(7_000);
    expect((int) Payable::query()->where('booking_id', $b->id)->where('type', PayableType::ExternalPayment->value)->sum('amount_fils'))->toBe(7_000);
});
