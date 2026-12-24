<?php

/*
 * US-033 · SUP-04 المشتريات and SUP-05 نموذج أمر شراء.
 * AC-1: the WH-04 view of the shipment comes with US-059; here the shipment is the awaiting order itself (A-80).
 */

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Livewire\Purchases\PurchaseForm;
use App\Livewire\Purchases\PurchasesPage;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Audit;
use App\Support\PurchaseNumbers;
use App\Support\PurchaseOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => Role::AD]);
    $this->wh1 = User::factory()->create(['role' => Role::WH]);
    $this->wh2 = User::factory()->create(['role' => Role::WH]);
    $this->supplier = Supplier::factory()->create(['name' => 'مطبعة الأمل']);
    $this->boxes = Product::factory()->create(['name' => 'علب شوكولا', 'last_purchase_cost_fils' => 1_500]);
    $this->bags = Product::factory()->create(['name' => 'أكياس حنة', 'last_purchase_cost_fils' => 2_000]);
    $this->actingAs($this->admin);
});

/** SUP-05 with the given lines: [product, qty, unit as typed]. */
function poForm(array $lines, array $set = [])
{
    $c = Livewire::test(PurchaseForm::class);
    foreach (array_keys($c->get('lines')) as $k) {
        $c->call('removeLine', (int) substr($k, 1));
    }
    foreach ($lines as [$product, $qty, $unit]) {
        $c->call('addLine', (string) $product->id, (string) $qty, (string) $unit);
    }
    foreach ($set as $k => $v) {
        $c->set($k, $v);
    }

    return $c;
}

it('US-033 AC-1 saving an order creates its payable and an awaiting shipment with both lines', function () {
    poForm([[$this->boxes, 30, '2'], [$this->bags, 20, '3']], ['supplier_id' => (string) $this->supplier->id, 'expected_date' => now()->addDays(2)->format('d/m/Y')])
        ->call('save')->assertHasNoErrors()->assertRedirect(route('sup04'));

    $p = Purchase::with('lines')->sole();
    expect($p->status)->toBe(PurchaseStatus::Awaiting)
        ->and($p->number)->toMatch('/^PO-\d{4}-0001$/')
        ->and((int) $p->total_fils)->toBe(120_000)
        ->and($p->lines->map(fn ($l) => [$l->product_id, $l->qty, (int) $l->unit_cost_fils])->all())
        ->toBe([[$this->boxes->id, 30, 2_000], [$this->bags->id, 20, 3_000]]);

    $pay = Payable::sole();
    expect($pay->type)->toBe(PayableType::Purchase)
        ->and($pay->purchase_id)->toBe($p->id)
        ->and($pay->supplier_id)->toBe($this->supplier->id)
        ->and((int) $pay->amount_fils)->toBe(120_000)
        ->and($pay->due_date->toDateString())->toBe(now()->addDays(2)->toDateString())
        ->and($pay->status)->toBe(PayableStatus::Due)
        ->and($pay->description)->toBe('أمر شراء '.$p->number);

    // the average cost does not change on save (BR-161: on receipt)
    expect((int) $this->boxes->fresh()->avg_cost_fils)->toBe((int) $this->boxes->avg_cost_fils);
    expect(session('toast.text'))->toBe(msg('S-602'));
});

it('US-033 AC-2 editing a total below what was paid shows E-603', function () {
    $p = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 60, 2_000]], paidFils: 100_000)->create();

    $c = Livewire::test(PurchaseForm::class, ['purchase' => $p]);
    $key = array_key_first($c->get('lines'));
    $c->set("lines.$key.qty", '40')->call('save')
        ->assertHasErrors(['lines'])->assertSee('الإجمالي الجديد أقل من المدفوع لهذا الأمر (100 د.أ).');

    expect((int) $p->fresh()->total_fils)->toBe(120_000)
        ->and((int) $p->payable->fresh()->amount_fils)->toBe(120_000);
});

it('US-033 AC-3 a received order has no «إلغاء الأمر» and opens read-only', function () {
    $received = Purchase::factory()->for($this->supplier)->received()->withLines([[$this->boxes, 5, 1_000]])->create();
    $awaiting = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 5, 1_000]])->create();

    $html = Livewire::test(PurchasesPage::class)->html();
    expect($html)->toContain('data-kebab="'.$awaiting->id.'"')
        ->and($html)->not->toContain('data-kebab="'.$received->id.'"');

    Livewire::test(PurchaseForm::class, ['purchase' => $received])
        ->assertSee('لا يمكن تعديل الأمر بعد الاستلام.')->assertDontSeeHtml('data-save');

    // and the server refuses it anyway
    Livewire::test(PurchasesPage::class)->call('cancel', $received->id)->assertDispatched('dania-toast', text: msg('E-605'), kind: 'e');
    expect($received->fresh()->status)->toBe(PurchaseStatus::Received);
});

it('US-033 AC-4 cancelling an awaiting order with payments shows E-602', function () {
    $p = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 10, 2_000]], paidFils: 5_000)->create();

    Livewire::test(PurchasesPage::class)->call('cancel', $p->id);

    expect($p->fresh()->status)->toBe(PurchaseStatus::Awaiting)
        ->and($p->payable->fresh()->status)->toBe(PayableStatus::Due)
        ->and(Notification::count())->toBe(0);
    expect(PurchaseOrders::cancel($p->id, $this->admin))->toBe('E-602');
});

it('US-033 AC-5 a new order sends N-25 to every warehouse user', function () {
    $off = User::factory()->create(['role' => Role::WH, 'is_active' => false]);

    poForm([[$this->boxes, 30, '2'], [$this->bags, 20, '3']], ['supplier_id' => (string) $this->supplier->id, 'expected_date' => now()->addDays(2)->format('d/m/Y')])
        ->call('save')->assertHasNoErrors();

    $p = Purchase::sole();
    $n = Notification::where('code', 'N-25')->get();
    expect($n->pluck('user_id')->sort()->values()->all())->toBe(collect([$this->wh1->id, $this->wh2->id])->sort()->values()->all())
        ->and($n->first()->text)->toBe('شحنة منتظرة من مطبعة الأمل بتاريخ '.now()->addDays(2)->format('d/m/Y').' (2 أصناف).')
        ->and($n->first()->link)->toBe('/warehouse/shipments/'.$p->id)
        ->and(Notification::where('user_id', $off->id)->exists())->toBeFalse();
});

/* ---------- the rest of the story ---------- */

it('US-033 cancels an awaiting unpaid order, its payable, with S-603, an audit line and N-18', function () {
    $p = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 10, 2_000]])->create();

    Livewire::test(PurchasesPage::class)->call('cancel', $p->id);

    $p->refresh();
    expect($p->status)->toBe(PurchaseStatus::Cancelled)
        ->and($p->cancelled_by)->toBe($this->admin->id)
        ->and($p->payable->status)->toBe(PayableStatus::Cancelled)
        ->and(AuditLog::where('action', 'cancel')->where('entity_id', $p->id)->exists())->toBeTrue()
        ->and(Notification::where('code', 'N-18')->pluck('text')->unique()->all())->toBe(['أُلغيت الشحنة '.$p->number.'.'])
        ->and(Notification::where('code', 'N-18')->count())->toBe(2);
});

it('US-033 checks the form: E-001, E-604, E-008, E-004, E-016', function () {
    poForm([], ['supplier_id' => ''])->call('save')->assertHasErrors(['supplier_id', 'lines']);
    expect(msg('E-604'))->toBe('أضف صنفاً واحداً على الأقل.');

    poForm([[$this->boxes, 0, '2']], ['supplier_id' => (string) $this->supplier->id])->call('save')
        ->assertSee(msg('E-008'));
    poForm([[$this->boxes, 1, '-1']], ['supplier_id' => (string) $this->supplier->id])->call('save')
        ->assertSee(msg('E-004'));
    poForm([[$this->boxes, 1, '1']], ['supplier_id' => (string) $this->supplier->id, 'order_date' => now()->format('d/m/Y'), 'expected_date' => now()->subDay()->format('d/m/Y')])
        ->call('save')->assertHasErrors(['expected_date']);

    expect(Purchase::count())->toBe(0);
});

it('US-033 a chosen product starts at its last purchase price; a zero price is allowed', function () {
    $c = poForm([[$this->bags, 1, '']]);
    $c->set('lines.l2.product_id', (string) $this->boxes->id);
    expect($c->get('lines.l2.unit'))->toBe('1.5');

    poForm([[$this->boxes, 3, '0']], ['supplier_id' => (string) $this->supplier->id])->call('save')->assertHasNoErrors();
    expect((int) Purchase::sole()->total_fils)->toBe(0);
});

it('US-033 opens from INV-03 with the product on the first line', function () {
    $c = Livewire::withQueryParams(['product' => $this->bags->id])->test(PurchaseForm::class);
    expect(array_values($c->get('lines')))->toBe([['product_id' => (string) $this->bags->id, 'qty' => '1', 'unit' => '2']]);
});

it('US-033 lists only active suppliers and products for a new order', function () {
    $off = Supplier::factory()->create(['name' => 'مورد معطل', 'is_active' => false]);
    $gone = Product::factory()->create(['name' => 'منتج معطل', 'is_active' => false]);

    $c = Livewire::test(PurchaseForm::class);
    expect($c->instance()->suppliers())->not->toHaveKey($off->id)
        ->and($c->instance()->products())->not->toHaveKey($gone->id);
});

it('US-033 numbers orders per year from a locked counter', function () {
    expect(PurchaseNumbers::next())->toEndWith('-0001')->and(PurchaseNumbers::next())->toEndWith('-0002');
});

it('US-033 editing an awaiting order updates its payable, audits the change and sends N-18', function () {
    $p = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 10, 2_000]])->create();

    $c = Livewire::test(PurchaseForm::class, ['purchase' => $p]);
    $key = array_key_first($c->get('lines'));
    $c->set("lines.$key.qty", '15')->set('expected_date', now()->addDays(5)->format('d/m/Y'))->call('save')->assertHasNoErrors();

    $p->refresh();
    expect((int) $p->total_fils)->toBe(30_000)
        ->and((int) $p->payable->amount_fils)->toBe(30_000)
        ->and($p->payable->due_date->toDateString())->toBe(now()->addDays(5)->toDateString());

    $rows = collect(AuditLog::where('action', Audit::UPDATE)->where('entity_id', $p->id)->sole()->changes)->pluck('field')->all();
    expect($rows)->toContain('التاريخ المتوقع', 'الإجمالي', 'الأصناف');
    expect(Notification::where('code', 'N-18')->value('text'))->toBe('تم تعديل الشحنة '.$p->number.': الموعد، الأصناف تغيّر.');
});

it('US-033 editing only the notes sends no N-18', function () {
    $p = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 10, 2_000]])->create();
    Livewire::test(PurchaseForm::class, ['purchase' => $p])->set('notes', 'بكرتونتين')->call('save')->assertHasNoErrors();

    expect($p->fresh()->notes)->toBe('بكرتونتين')->and(Notification::count())->toBe(0);
});

it('US-033 a received order cannot be saved: E-605', function () {
    $p = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 10, 2_000]])->create();
    $c = Livewire::test(PurchaseForm::class, ['purchase' => $p]);
    $p->forceFill(['status' => PurchaseStatus::Received])->saveQuietly();

    $c->set('notes', 'x')->call('save');
    expect($p->fresh()->notes)->toBeNull();
    expect(msg('E-605'))->toBe('لا يمكن تعديل أمر شراء بعد استلام شحنته.');
});

it('US-033 lists, searches and filters purchase orders, newest first', function () {
    $old = Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 1, 1_000]])->create(['order_date' => now()->subDays(10)->toDateString()]);
    $new = Purchase::factory()->for(Supplier::factory()->create(['name' => 'مورد آخر']))->withLines([[$this->bags, 1, 1_000]], paidFils: 500)->create();

    $list = Livewire::test(PurchasesPage::class);
    expect($list->instance()->listRows()->pluck('id')->all())->toBe([$new->id, $old->id]);

    $list->set('search', 'اكياس');
    expect($list->instance()->listRows()->pluck('id')->all())->toBe([$new->id]);

    $list->set('search', '')->call('openFilters')->set('draft.pay', ['part'])->call('applyFilters');
    expect($list->instance()->listRows()->pluck('id')->all())->toBe([$new->id]);

    $list->call('clearFilters')->call('openFilters')->set('draft.sup', [(string) $this->supplier->id])->call('applyFilters');
    expect($list->instance()->listRows()->pluck('id')->all())->toBe([$old->id]);
});

it('US-033 shows the empty text', function () {
    Livewire::test(PurchasesPage::class)->assertSee('لا توجد أوامر شراء بعد.');
});

it('US-033 refuses SUP-04 and SUP-05 to the warehouse', function () {
    $this->actingAs($this->wh1)->get(route('sup04'))->assertForbidden();
    $this->actingAs($this->wh1)->get(route('sup05.new'))->assertForbidden();
});

it('US-033 a supplier or product used by an order counts as used', function () {
    Purchase::factory()->for($this->supplier)->withLines([[$this->boxes, 1, 1_000]])->create();
    expect($this->supplier->hasMovements())->toBeTrue()->and($this->boxes->isUsed())->toBeTrue()->and($this->bags->isUsed())->toBeFalse();
});
