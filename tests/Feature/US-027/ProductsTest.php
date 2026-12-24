<?php

/*
 * US-027 · INV-03 المنتجات and INV-04 نموذج منتج.
 * AC-3 needs shipment receipt (WH-05, US-059): per the review, the average cost formula lives in one method
 * (App\Support\AverageCost::after, called by Product::receive) and is tested here; US-059 calls it.
 * AC-4 per the review: for «حسب الطلب» the quantity is hidden and «مدة التجهيز بالأيام» shows empty.
 */

use App\Enums\LineType;
use App\Enums\ProductKind;
use App\Enums\Role;
use App\Livewire\Catalogue\ProductForm;
use App\Livewire\Catalogue\ProductsPage;
use App\Livewire\Settings\RecycleBinPage;
use App\Models\AuditLog;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\Media;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\User;
use App\Support\Audit;
use App\Support\AuditTrail;
use App\Support\AverageCost;
use App\Support\BranchPrices;
use App\Support\WebsiteCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->wh = StockLocation::warehouse();
    $this->em = User::factory()->role(Role::EM)->create();
});

function prdList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(ProductsPage::class);
}

function prdForm(?Product $p = null, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(ProductForm::class, $p ? ['product' => $p] : []);
}

/** A filled new-product form: name and both branch sale prices. */
function prdFilled(string $name = 'علب حنة مزيّنة')
{
    return prdForm()->set('name', $name)
        ->set('prices.'.test()->souq->id, '5')->set('prices.'.test()->mall->id, '6');
}

function prdIds($lw): array
{
    return $lw->instance()->listRows->pluck('id')->all();
}

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/* ---------- acceptance criteria ---------- */

it('US-027 AC-1 the filter «الكمية صفر» lists only ready products with zero quantity', function () {
    $out = Product::factory()->create(['quantity' => 0]);
    Product::factory()->create(['quantity' => 4]);
    Product::factory()->madeToOrder()->create();   // quantity 0, but made to order
    Product::factory()->create(['kind' => ProductKind::MadeToOrder, 'quantity' => 0, 'lead_days' => null]);

    $lw = prdList()->call('clearFilters')->call('openFilters')->set('draft.zero', true)->call('applyFilters');
    expect(prdIds($lw))->toBe([$out->id])
        ->and($lw->instance()->listChips())->toContain(['key' => 'zero', 'value' => null, 'text' => 'الكمية صفر: نعم']);
});

it('US-027 AC-2 «يظهر على الموقع» with no English name: E-001 under the English name', function () {
    prdFilled()->set('show_on_website', true)->call('save')
        ->assertHasErrors(['name_en'])->assertSeeHtml('id="name_en-error"')->assertSee(msg('E-001'));
    expect(Product::count())->toBe(0);
});

it('US-027 AC-3 10 pieces at 2.000 then 10 received at 3.000: average 2.500 and quantity 20 (AverageCost, rounded half up)', function () {
    expect(AverageCost::after(10, 2_000, 10, 3_000))->toBe(2_500)
        ->and(AverageCost::after(0, 0, 5, 1_234))->toBe(1_234)
        ->and(AverageCost::after(2, 1_000, 1, 1_001))->toBe(1_000)   // 1000.333… → 1000
        ->and(AverageCost::after(1, 1_000, 1, 1_001))->toBe(1_001);  // 1000.5 → 1001 (half up)

    $p = Product::factory()->create(['quantity' => 10, 'avg_cost_fils' => 2_000]);
    $p->receive(10, 3_000, $this->em->id, 'PO-9001');

    expect($p->quantity)->toBe(20)->and($p->avg_cost_fils)->toBe(2_500)->and($p->last_purchase_cost_fils)->toBe(3_000)
        ->and($p->movements()->sole()->only(['qty_change', 'reason', 'reference']))->toBe(['qty_change' => 10, 'reason' => InventoryMovement::RECEIPT, 'reference' => 'PO-9001']);
});

it('US-027 AC-4 «حسب الطلب»: the quantity is hidden and «مدة التجهيز بالأيام» shows empty', function () {
    $lw = prdForm()->assertSeeHtml('id="quantity"')->assertDontSeeHtml('id="lead_days"')
        ->set('kind', 'made_to_order')
        ->assertDontSeeHtml('id="quantity"')->assertSeeHtml('id="lead_days"')->assertSet('lead_days', '');

    $lw->set('name', 'لوحة ترحيب خشبية')->set('prices.'.$this->souq->id, '25')->set('prices.'.$this->mall->id, '25')
        ->call('save')->assertHasNoErrors();
    $p = Product::sole();
    expect($p->kind)->toBe(ProductKind::MadeToOrder)->and($p->lead_days)->toBeNull()->and($p->quantity)->toBe(0)
        ->and($p->movements()->count())->toBe(0);
});

/* ---------- INV-04 ---------- */

it('US-027 a new ready product: «جاهز», «المستودع» and 0 by default; the opening cost starts the average (A-71)', function () {
    $lw = prdForm();
    expect($lw->get('kind'))->toBe('ready')->and($lw->get('location_id'))->toBe((string) $this->wh->id)
        ->and($lw->get('quantity'))->toBe('0')->and($lw->get('opening_cost'))->toBe('')->and($lw->get('is_active'))->toBeTrue();

    prdFilled()->set('quantity', '12')->set('opening_cost', '1.250')->set('notes', 'تُغلّف بورق ذهبي')->call('save')
        ->assertHasNoErrors()->assertRedirect(route('inv03'));

    $p = Product::sole();
    expect($p->only(['name', 'quantity', 'opening_cost_fils', 'avg_cost_fils', 'notes']))
        ->toBe(['name' => 'علب حنة مزيّنة', 'quantity' => 12, 'opening_cost_fils' => 1_250, 'avg_cost_fils' => 1_250, 'notes' => 'تُغلّف بورق ذهبي'])
        ->and($p->priceMap())->toEqual([$this->souq->id => 5_000, $this->mall->id => 6_000])
        ->and($p->movements()->sole()->only(['qty_change', 'reason']))->toBe(['qty_change' => 12, 'reason' => 'opening'])
        ->and(session('toast'))->toBe(['text' => msg('S-504'), 'kind' => 's'])
        ->and(AuditLog::where('entity_type', $p->getMorphClass())->where('action', Audit::CREATE)->count())->toBe(1);
});

it('US-027 no opening cost: the average starts at 0', function () {
    prdFilled()->call('save')->assertHasNoErrors();
    expect(Product::sole()->only(['opening_cost_fils', 'avg_cost_fils']))->toBe(['opening_cost_fils' => null, 'avg_cost_fils' => 0]);
});

it('US-027 the opening cost is for creation only: an edit shows the average cost read-only', function () {
    $p = Product::factory()->withPrices()->create(['avg_cost_fils' => 2_500]);

    prdForm($p)->assertDontSeeHtml('id="opening_cost"')->assertSeeHtml('data-avg-cost')->assertSee(money(2_500))
        ->set('opening_cost', '9')->call('save')->assertHasNoErrors();
    expect($p->fresh()->avg_cost_fils)->toBe(2_500);
});

it('US-027 a made-to-order product saves its lead time; 0 is allowed', function (string $typed, ?int $saved) {
    prdFilled()->set('kind', 'made_to_order')->set('lead_days', $typed)->call('save')->assertHasNoErrors();
    expect(Product::sole()->lead_days)->toBe($saved);
})->with([['7', 7], ['0', 0], ['', null]]);

it('US-027 the quantity and the lead time accept zero; a negative or decimal one shows E-008; an empty quantity E-001', function (string $field, string $typed, string $code) {
    $lw = prdFilled();
    if ($field === 'lead_days') {
        $lw->set('kind', 'made_to_order');
    }
    $lw->set($field, $typed)->call('save')->assertHasErrors([$field])->assertSee(msg($code));
})->with([['quantity', '-1', 'E-008'], ['quantity', '2.5', 'E-008'], ['quantity', '', 'E-001'], ['lead_days', '-3', 'E-008'], ['lead_days', '1.5', 'E-008']]);

it('US-027 «حفظ» checks every field: E-001 for the name and an empty price, E-004 for costs, E-009', function () {
    prdForm()->set('prices.'.$this->souq->id, '-1')->set('opening_cost', 'abc')
        ->set('description_ar', str_repeat('ب', 1001))->set('notes', str_repeat('م', 501))->call('save')
        ->assertHasErrors(['name', 'prices.'.$this->souq->id, 'prices.'.$this->mall->id, 'opening_cost', 'description_ar', 'notes'])
        ->assertSee(msg('E-001'))->assertSee(msg('E-004'))->assertSee(msg('E-009', ['الحد' => 1000]))->assertSee(msg('E-009', ['الحد' => 500]));
    prdFilled(str_repeat('ا', 101))->call('save')->assertHasErrors(['name'])->assertSee(msg('E-009', ['الحد' => 100]));
});

it('US-027 a name used by another product: E-014, after the CMP-02 letter folding; a product in the trash frees it', function () {
    Product::factory()->create(['name' => 'أكياس الحنة']);
    prdFilled(' اكياس  الحنه ')->call('save')->assertHasErrors(['name'])->assertSee(msg('E-014'));

    Product::sole()->delete();
    prdFilled('أكياس الحنة')->call('save')->assertHasNoErrors();
});

it('US-027 «يظهر على الموقع» with no photo: E-506; with an English name and a photo it is saved and shown on the website', function () {
    prdFilled()->set('show_on_website', true)->set('name_en', 'Henna boxes')->call('save')
        ->assertHasErrors(['photos'])->assertSee(msg('E-506'));

    $lw = prdFilled()->set('show_on_website', true)->set('name_en', 'Henna boxes');
    expect($lw->get('price_display'))->toBe('from')->and($lw->get('display_price'))->toBe('5');
    $lw->set('photoUpload', UploadedFile::fake()->image('h.jpg'))->call('addPhoto', 'photos')->call('save')->assertHasNoErrors();

    $p = Product::sole();
    expect($p->only(['show_on_website', 'price_display', 'display_price_fils']))->toBe(['show_on_website' => true, 'price_display' => 'from', 'display_price_fils' => 5_000])
        ->and(Media::of($p, Product::PHOTOS)->count())->toBe(1)
        ->and(WebsiteCatalogue::$sources['product'])->toBe(['منتج', Product::class])
        ->and(Product::onWebsite()->pluck('id')->all())->toBe([$p->id]);
});

it('US-027 the quantity changed from 10 to 8: one «تعديل كمية» line and a «manual» movement', function () {
    $p = Product::factory()->withPrices()->create(['quantity' => 10]);

    prdForm($p)->set('quantity', '8')->call('save')->assertHasNoErrors()->assertRedirect(route('inv03'));

    $line = AuditLog::where('entity_type', $p->getMorphClass())->where('action', 'adjust_qty')->sole();
    expect($line->changes)->toEqual([Audit::row('الكمية', '10', '8')])
        ->and(InventoryMovement::where('movable_id', $p->id)->where('movable_type', $p->getMorphClass())->sole()->only(['qty_change', 'reason']))
        ->toBe(['qty_change' => -2, 'reason' => 'manual'])
        ->and(AuditLog::where('entity_type', $p->getMorphClass())->where('action', Audit::UPDATE)->count())->toBe(0);
});

it('US-027 «جاهز» to «حسب الطلب» keeps the quantity, unused; no movement', function () {
    $p = Product::factory()->withPrices()->create(['quantity' => 6]);

    prdForm($p)->set('kind', 'made_to_order')->set('lead_days', '5')->call('save')->assertHasNoErrors();
    $p->refresh();
    expect($p->kind)->toBe(ProductKind::MadeToOrder)->and($p->quantity)->toBe(6)->and($p->lead_days)->toBe(5)
        ->and($p->movements()->count())->toBe(0);

    $line = AuditLog::where('entity_type', $p->getMorphClass())->where('action', Audit::UPDATE)->sole();
    expect($line->changes)->toEqual([Audit::row('نوع المنتج', 'جاهز', 'حسب الطلب'), Audit::row('مدة التجهيز بالأيام', Audit::NONE, '5')]);
});

it('US-027 an edit writes one «تعديل» line with each changed field and price; nothing changed writes none', function () {
    $p = Product::factory()->withPrices(5_000)->create(['name' => 'قديم']);

    prdForm($p)->call('save')->assertHasNoErrors();
    expect($p->fresh()->version)->toBe(1)->and(AuditLog::where('entity_type', $p->getMorphClass())->where('action', Audit::UPDATE)->count())->toBe(0);

    prdForm($p)->set('name', 'جديد')->set('location_id', (string) $this->souq->stockLocation->id)->set('prices.'.$this->mall->id, '7')->call('save');
    $line = AuditLog::where('entity_type', $p->getMorphClass())->where('action', Audit::UPDATE)->sole();
    expect($line->changes)->toEqual([
        Audit::row('الاسم بالعربية', 'قديم', 'جديد'),
        Audit::row('الموقع', 'المستودع', $this->souq->stockLocation->name),
        Audit::row('السعر في فرع المول', money(5_000), money(7_000)),
    ])->and($p->fresh()->version)->toBe(2);
});

it('US-027 E-905 when someone else saved first: no quantity change, no movement', function () use ($toast) {
    $p = Product::factory()->withPrices()->create(['quantity' => 10]);
    $lw = prdForm($p);
    $p->update(['notes' => 'غيّرها غيري']);

    $lw->set('quantity', '3')->call('save')->assertDispatched('dania-toast', $toast('E-905'));
    expect($p->fresh()->quantity)->toBe(10)->and($p->movements()->count())->toBe(0);
});

it('US-027 a product used in a booking cannot be deleted: E-501, from the list and from the form', function () use ($toast) {
    $p = Product::factory()->withPrices()->create();
    BookingItem::factory()->ofType(LineType::Product)->create(['ref_id' => $p->id, 'name_snapshot' => $p->name]);

    prdList()->call('canDelete', $p->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-501'));
    prdForm($p)->call('delete')->assertDispatched('dania-toast', $toast('E-501'));
    expect($p->fresh()->trashed())->toBeFalse();
});

/* ---------- INV-03 ---------- */

it('US-027 the list: type, location, quantity («—» for made to order), average cost, sale prices, website and status', function () {
    $ready = Product::factory()->withPrices([$this->souq->id => 5_000, $this->mall->id => 6_000])
        ->create(['name' => 'أكياس الحنة', 'name_en' => 'Henna bags', 'quantity' => 0, 'avg_cost_fils' => 1_500]);
    Product::factory()->madeToOrder()->withPrices()->create(['name' => 'لوحة ترحيب']);

    prdList()->assertSee('أكياس الحنة')->assertSee('Henna bags')->assertSee('جاهز')->assertSee('حسب الطلب')
        ->assertSee('المستودع')->assertSee(money(1_500))->assertSee(money(6_000))
        ->assertSee('سعر البيع — فرع السوق')->assertSee('على الموقع')
        ->assertSeeHtml('class="err-t">0</span>');
});

it('US-027 sort by quantity, cost and price; search both names', function () {
    $a = Product::factory()->withPrices(3_000)->create(['name' => 'أ', 'name_en' => 'Candles', 'quantity' => 5, 'avg_cost_fils' => 900]);
    $b = Product::factory()->withPrices(1_000)->create(['name' => 'ب', 'quantity' => 9, 'avg_cost_fils' => 100]);

    expect(prdIds(prdList()->call('sortBy', 'quantity')))->toBe([$b->id, $a->id])   // first click: high to low
        ->and(prdIds(prdList()->call('sortBy', 'avg_cost_fils')))->toBe([$a->id, $b->id])
        ->and(prdIds(prdList()->call('sortBy', 'price_'.$this->souq->id)))->toBe([$a->id, $b->id])
        ->and(prdIds(prdList()->set('search', 'candl')))->toBe([$a->id]);
});

it('US-027 filters: «النوع», «الموقع», «يظهر على الموقع», and «الحالة» starting at «نشط»', function () {
    $mto = Product::factory()->madeToOrder()->create();
    $souq = Product::factory()->create(['location_id' => $this->souq->stockLocation->id]);
    $web = Product::factory()->create(['show_on_website' => true, 'name_en' => 'X']);
    $off = Product::factory()->inactive()->create();

    expect(prdIds(prdList()))->toEqualCanonicalizing([$mto->id, $souq->id, $web->id]);
    $f = fn (string $key, $value) => prdIds(prdList()->call('clearFilters')->call('openFilters')->set("draft.$key", $value)->call('applyFilters'));
    expect($f('kind', ['made_to_order']))->toBe([$mto->id])
        ->and($f('loc', [(string) $this->souq->stockLocation->id]))->toBe([$souq->id])
        ->and($f('web', 'y'))->toBe([$web->id])
        ->and($f('st', ['off']))->toBe([$off->id]);
});

it('US-027 the empty list says «لا توجد منتجات بعد.»', function () {
    prdList()->assertSee('لا توجد منتجات بعد.');
});

it('US-027 the row menu: «+ أمر شراء» for an active product only (SUP-05 opens with it, US-033)', function () {
    $on = Product::factory()->create();
    $off = Product::factory()->inactive()->create();

    $html = prdList()->call('clearFilters')->html();
    expect($html)->toContain(e(route('sup05.new', ['product' => $on->id])))
        ->and($html)->not->toContain(e(route('sup05.new', ['product' => $off->id])))
        ->and($html)->not->toContain('data-edit')->and($html)->not->toContain('data-copy');
    $this->actingAs($this->em)->get(route('sup05.new', ['product' => $on->id]))->assertOk()->assertSee('أمر شراء جديد')->assertDontSee('قيد البناء');
});

it('US-027 «تعطيل» (after C-504) and «تفعيل» both say S-504 and write a line each', function () use ($toast) {
    $p = Product::factory()->create();

    prdList()->call('setActive', $p->id, false)->assertDispatched('dania-toast', $toast('S-504'));
    prdList()->call('setActive', $p->id, true)->assertDispatched('dania-toast', $toast('S-504'));
    expect(AuditLog::where('entity_id', $p->id)->where('entity_type', $p->getMorphClass())->whereIn('action', ['disable', 'activate'])->count())->toBe(2);
});

it('US-027 «حذف» of an unused product: S-002, then it is in the recycle bin and comes back', function () use ($toast) {
    $p = Product::factory()->create(['name' => 'شمع معطّر']);

    prdList()->call('delete', $p->id)->assertDispatched('dania-toast', $toast('S-002'));
    expect($p->fresh()->trashed())->toBeTrue();

    $bin = Livewire::actingAs(User::factory()->role(Role::AD)->create())->test(RecycleBinPage::class)
        ->assertSeeHtml('data-row="products:'.$p->id.'"')->assertSee('منتج');
    $bin->call('restore', 'products:'.$p->id)->assertDispatched('dania-toast', $toast('S-808', ['الاسم' => 'شمع معطّر']));
    expect($p->fresh()->trashed())->toBeFalse();
});

it('US-027 export «المنتجات»: the English name after the name; no quantity for made to order', function () use ($toast) {
    Product::factory()->withPrices(5_000)->create(['name' => 'أكياس', 'name_en' => 'Bags', 'quantity' => 4, 'avg_cost_fils' => 1_250]);
    Product::factory()->madeToOrder()->withPrices(25_000)->create(['name' => 'لوحة', 'avg_cost_fils' => 0]);

    $lw = prdList()->call('export')->assertDispatched('dania-toast', $toast('S-003'));
    $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
    file_put_contents($path, base64_decode(data_get($lw->effects, 'download.content')));
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    unlink($path);

    expect($rows)->toEqual([
        ['الاسم', 'الاسم بالإنجليزية', 'النوع', 'الموقع', 'الكمية', 'متوسط التكلفة', 'سعر البيع — فرع السوق', 'سعر البيع — فرع المول', 'على الموقع', 'الحالة'],
        ['أكياس', 'Bags', 'جاهز', 'المستودع', 4, 1.25, 5, 5, 'لا', 'نشط'],
        ['لوحة', '', 'حسب الطلب', 'المستودع', '', 0, 25, 25, 'لا', 'نشط'],
    ]);
});

it('US-027 W-802 counts products too', function () {
    Product::factory()->withPrices([$this->souq->id => 5_000])->create();

    expect(BranchPrices::warning())->toBe(msg('W-802', ['الفرع' => 'فرع المول']));
    prdList()->assertSee(msg('W-802', ['الفرع' => 'فرع المول']));
});

it('US-027 WH is refused INV-03 and INV-04 on the server, and never receives products, costs or prices; SA, AD and EM open them', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $p = Product::factory()->withPrices()->create();
    $this->actingAs($wh)->get(route('inv03'))->assertForbidden();
    $this->actingAs($wh)->get(route('inv04.new'))->assertForbidden();
    $this->actingAs($wh)->get(route('inv04', $p->id))->assertForbidden()->assertDontSee($p->name);
    Livewire::actingAs($wh)->test(ProductsPage::class)->assertForbidden();
    Livewire::actingAs($wh)->test(ProductForm::class, ['product' => $p])->assertForbidden();

    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $u = User::factory()->role($role)->create();
        $this->actingAs($u)->get(route('inv03'))->assertOk()->assertSee('المنتجات');
        $this->actingAs($u)->get(route('inv04.new'))->assertOk()->assertSee('منتج جديد');
    }
});

it('US-027 the audit trail names a product and opens its form', function () {
    $p = Product::factory()->create();
    $line = AuditLog::where('entity_type', $p->getMorphClass())->sole();

    expect(AuditTrail::typeLabel($line->entity_type))->toBe('منتج')->and(AuditTrail::url($line))->toBe(route('inv04', $p->id));
});
