<?php

/*
 * US-034-b · Add own stock items and products to a booking: BKG-03 #11 «+ غرض من المخزون» and #13 «+ منتج», and BKG-08
 * for a stock item or a product (fields 2, 4, 5, 8, 9). AC-1 to AC-3 are the story's criteria, tested in the event form
 * through BKG-08. The rules around them: inactive items are not offered, W-101 ignores drafts, the stock the form already
 * holds is counted, the made-to-order delivery date, C-117 re-prices items and products, the audit of a changed date, and
 * a package's made-to-order content.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\LineEditor;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Support\BookingLines;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->chairs = InventoryItem::factory()->withPrices([$this->souq->id => 5_000, $this->mall->id => 6_000])
        ->create(['name' => 'كرسي', 'quantity' => 10]);
    $this->rose = Product::factory()->withPrices([$this->souq->id => 2_000, $this->mall->id => 2_500])
        ->create(['name' => 'وردة', 'quantity' => 3]);
});

/** The event form with the step 1 fields a draft needs, at the Souq branch, for 20/06/2027. */
function stockForm(?Booking $b = null)
{
    $lw = Livewire::actingAs(test()->em)->test(EventBookingForm::class, $b ? ['booking' => $b] : []);
    if ($b) {
        return $lw;
    }

    return $lw->set('branch_id', (string) test()->souq->id)->set('event_type_id', (string) test()->wedding->id)
        ->set('event_date', '20/06/2027');
}

/** The same form with the event's times set: 9 pm to midnight (A-22). */
function stockNightForm()
{
    return stockForm()->set('start', '9 م')->set('end', '12 ص')->set('ends_next_day', true);
}

/** A booking that holds $qty chairs from 19:00 to 23:00 on the same day, with the given status. */
function stockHolder(BookingStatus $status, int $qty): Booking
{
    $b = Booking::factory()->event()->create([
        'status' => $status, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'final_price_fils' => 300_000, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    $b->items()->create([
        'line_type' => LineType::InventoryItem->value, 'ref_id' => test()->chairs->id, 'name_snapshot' => 'كرسي',
        'qty' => $qty, 'unit_price_fils' => 5_000, 'total_fils' => 5_000 * $qty,
    ]);

    return $b;
}

/** A form row as BKG-08 hands it back. */
function stockRow(string $type, int $refId, string $name, int $qty, int $unit, ?string $due = null, ?string $id = null): array
{
    return ['type' => $type, 'ref_id' => $refId, 'name' => $name, 'qty' => $qty, 'unit' => $unit, 'edited' => false,
        'options' => null, 'note' => null, 'due' => $due, 'id' => $id];
}

/** The row BKG-08 dispatched, captured from its event. */
function stockRowOf($window): array
{
    $row = null;
    $window->assertDispatched('line-saved', function ($name, $params) use (&$row) {
        $row = $params['row'];

        return true;
    });

    return $row;
}

function stockWindow(string $kind, array $extra = [])
{
    return Livewire::actingAs(test()->em)->test(LineEditor::class, [
        'branchId' => test()->souq->id, 'kind' => $kind, ...$extra,
    ]);
}

it('US-034-b AC-1 10 chairs with 8 booked at the same time: adding 5 shows W-101, and the line can still be added', function () {
    $holder = stockHolder(BookingStatus::Confirmed, 8);
    $form = stockNightForm();
    $warning = msg('W-101', ['الغرض' => 'كرسي', 'الحجز' => $holder->number, 'المتاح' => 2]);

    $window = stockWindow('inventory_item', [
        'timing' => $form->instance()->timing(), 'held' => BookingLines::heldElsewhere($form->get('lines')),
    ])->call('pick', (string) test()->chairs->id)->set('qty', '5')
        ->assertSee($warning)
        ->call('save')->assertHasNoErrors();

    $form->call('saveLine', stockRowOf($window), null)
        ->assertSee($warning)
        ->assertSet('lines.0.ref_id', test()->chairs->id)
        ->assertSet('lines.0.qty', 5);
});

it('US-034-b AC-2 a ready product with 3 in stock: a quantity of 5 shows E-109, and 3 is accepted', function () {
    $window = stockWindow('product')->call('pick', (string) test()->rose->id)->set('qty', '5')->call('save')
        ->assertHasErrors(['qty'])
        ->assertSee(msg('E-109', ['المنتج' => 'وردة', 'المتوفر' => 3]));

    $window->set('qty', '3')->call('save')->assertHasNoErrors();
    expect(stockRowOf($window))->toMatchArray(['type' => 'product', 'ref_id' => test()->rose->id, 'qty' => 3, 'due' => null]);
});

it('US-034-b AC-3 a made-to-order product needs a delivery date: an empty one shows E-001 under it', function () {
    $cake = Product::factory()->madeToOrder(7)->withPrices([$this->souq->id => 30_000])->create(['name' => 'تنسيق']);

    stockWindow('product', ['eventDate' => '2027-06-20'])->call('pick', (string) $cake->id)
        ->assertSet('due', '31/12/2026')
        ->set('due', '')->call('save')
        ->assertHasErrors(['due'])
        ->assertSee(msg('E-001'));
});

/* ---------- the rules around the three criteria ---------- */

it('US-034-b the delivery date starts at the booking date when the product has no lead days (A-72)', function () {
    $cake = Product::factory()->madeToOrder(null)->withPrices([$this->souq->id => 30_000])->create(['name' => 'تحلية']);

    stockWindow('product', ['eventDate' => '2027-06-20'])->call('pick', (string) $cake->id)
        ->assertSet('due', '20/06/2027');
});

it('US-034-b a typed delivery date is checked (E-005) and saved as a date', function () {
    $cake = Product::factory()->madeToOrder(7)->withPrices([$this->souq->id => 30_000])->create(['name' => 'تنسيق']);

    $window = stockWindow('product', ['eventDate' => '2027-06-20'])->call('pick', (string) $cake->id)
        ->set('due', '31/02/2027')->call('save')->assertHasErrors(['due'])->assertSee(msg('E-005'));

    $window->set('due', '10/01/2027')->call('save')->assertHasNoErrors();
    expect(stockRowOf($window)['due'])->toBe('2027-01-10');
});

it('US-034-b inactive stock items and products are not offered', function () {
    InventoryItem::factory()->inactive()->create(['name' => 'غرض معطّل']);
    Product::factory()->inactive()->create(['name' => 'منتج معطّل']);

    stockWindow('inventory_item')->assertSee('كرسي')->assertDontSee('غرض معطّل');
    stockWindow('product')->assertSee('وردة')->assertDontSee('منتج معطّل');
});

it('US-034-b the option of a stock item or a ready product shows what is in stock, and a made-to-order one shows «حسب الطلب»', function () {
    $cake = Product::factory()->madeToOrder(7)->withPrices([$this->souq->id => 30_000])->create(['name' => 'تنسيق']);

    stockWindow('product')->assertSee('المتوفر 3')->assertSee('تنسيق')->assertSee('حسب الطلب');
});

it('US-034-b the window shows the product type of a product (field 8)', function () {
    stockWindow('product')->call('pick', (string) test()->rose->id)->assertSee('نوع المنتج')->assertSee('جاهز');
});

it('US-034-b a draft holding the same stock item does not show W-101 (A-24)', function () {
    stockHolder(BookingStatus::Draft, 10);
    $form = stockNightForm();

    stockWindow('inventory_item', ['timing' => $form->instance()->timing()])
        ->call('pick', (string) test()->chairs->id)->set('qty', '5')
        ->assertDontSee('تعارض');
});

it('US-034-b the stock another line of this booking already holds is counted for E-109', function () {
    $form = stockForm()->call('saveLine', stockRow('product', test()->rose->id, 'وردة', 2, 2_000), null);

    stockWindow('product', ['held' => BookingLines::heldElsewhere($form->get('lines'))])
        ->call('pick', (string) test()->rose->id)->set('qty', '2')->call('save')
        ->assertHasErrors(['qty'])
        ->assertSee(msg('E-109', ['المنتج' => 'وردة', 'المتوفر' => 1]));

});

it('US-034-b C-117: a branch change re-prices stock items and products too', function () {
    $form = stockForm()
        ->call('saveLine', stockRow('inventory_item', test()->chairs->id, 'كرسي', 2, 5_000), null)
        ->call('saveLine', stockRow('product', test()->rose->id, 'وردة', 1, 2_000), null);

    $form->call('changeBranch', (string) test()->mall->id);

    expect($form->get('lines')[0])->toMatchArray(['type' => 'inventory_item', 'unit' => 6_000, 'edited' => false]);
    expect($form->get('lines')[1])->toMatchArray(['type' => 'product', 'unit' => 2_500]);
});

it('US-034-b the delivery date is saved with the line, and a changed date is audited', function () {
    $cake = Product::factory()->madeToOrder(7)->withPrices([$this->souq->id => 30_000])->create(['name' => 'تنسيق']);
    stockForm()->call('saveLine', stockRow('product', $cake->id, 'تنسيق', 1, 30_000, '2026-12-31'), null)
        ->set('venue', 'قاعة الياسمين')->call('saveDraft')->assertHasNoErrors();

    $item = BookingItem::where('ref_id', $cake->id)->sole();
    expect($item->delivery_due_at->toDateString())->toBe('2026-12-31');

    $b = Booking::sole();
    stockForm($b)->call('saveLine', stockRow('product', $cake->id, 'تنسيق', 1, 30_000, '2027-01-10', (string) $item->id), 0)
        ->call('saveDraft')->assertHasNoErrors();

    expect($item->fresh()->delivery_due_at->toDateString())->toBe('2027-01-10');
    $audited = AuditLog::query()->get()->contains(fn ($l) => str_contains(json_encode($l->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '31/12/2026'));
    expect($audited)->toBeTrue();
});

it('US-034-b the content of a package that is a made-to-order product gets the default delivery date', function () {
    $cake = Product::factory()->madeToOrder(7)->withPrices([$this->souq->id => 30_000])->create(['name' => 'تنسيق']);
    $pkg = Package::factory()->withPrices([$this->souq->id => 100_000])->withItems([[$cake, 1]])->create(['name' => 'باقة']);

    stockForm()->call('addPackage', $pkg->id)
        ->assertSet('lines.1.type', 'product')
        ->assertSet('lines.1.due', '2026-12-31');
});

it('US-034-b the booking form offers «+ غرض من المخزون» and «+ منتج» beside the service and kosha buttons', function () {
    stockForm()->assertSeeHtml('data-act="add-inventory"')->assertSeeHtml('data-act="add-product"');
});
