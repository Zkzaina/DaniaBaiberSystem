<?php

/*
 * US-015-a · SET-08, third PR (review change): items and products, with a price column per active branch, location,
 * quantity and the product's opening cost (A-71: the average cost starts from it). The wizard, upload checks and
 * error file are tested with customers in ImportCustomersTest.php.
 */

use App\Enums\ProductKind;
use App\Enums\Role;
use App\Livewire\Settings\ImportPage;
use App\Models\Branch;
use App\Models\ImportJob;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\User;
use App\Support\Imports\ItemsImport;
use App\Support\Imports\ProductsImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('imports');
    $this->manager = User::factory()->role(Role::AD)->create();
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->closed = Branch::create(['name' => 'فرع مغلق', 'sort' => 3, 'is_active' => false]);
});

function stockFile(array $columns, array $rows, string $name = 'ملف.xlsx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'imp');
    $w = new Writer;
    $w->openToFile($path);
    $w->addRow(Row::fromValues($columns));
    foreach ($rows as $r) {
        $w->addRow(Row::fromValues($r));
    }
    $w->close();

    return UploadedFile::fake()->createWithContent($name, file_get_contents($path));
}

function stockPage(string $kind)
{
    return Livewire::actingAs(test()->manager)->test(ImportPage::class)->call('pick', $kind)->call('next')->call('next');
}

function stockErrors(): array
{
    return collect(ImportJob::sole()->errors)->mapWithKeys(fn ($e) => [$e['row'] => $e['errors']])->all();
}

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

/* ---------- templates ---------- */

test('US-015-a items and products are offered, with a price column per active branch in their templates', function () {
    Livewire::actingAs($this->manager)->test(ImportPage::class)
        ->assertSeeHtml('data-kind="items"')->assertSeeHtml('data-kind="products"')->assertSee('الأغراض')->assertSee('المنتجات');

    expect((new ItemsImport)->columns())->toBe(['الاسم بالعربية', 'الاسم بالإنجليزية', 'الموقع', 'الكمية', 'السعر — فرع السوق', 'السعر — فرع المول', 'يُؤجَّر'])
        ->and((new ProductsImport)->columns())->toBe(['الاسم بالعربية', 'الاسم بالإنجليزية', 'النوع', 'الموقع', 'الكمية', 'التكلفة الافتتاحية', 'السعر — فرع السوق', 'السعر — فرع المول']);

    $response = $this->actingAs($this->manager)->get(route('set08template', 'products'))->assertOk();
    $reader = new Reader;
    $reader->open($response->baseResponse->getFile()->getPathname());
    $sheets = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $sheets[$sheet->getName()][] = array_map(fn ($c) => (string) $c, $row->toArray());
        }
    }
    $reader->close();
    expect($sheets['البيانات'][0])->toBe((new ProductsImport)->columns())
        ->and(collect($sheets['التعليمات'])->pluck(1, 0)->all())->toMatchArray(['النوع' => 'جاهز أو حسب الطلب', 'الموقع' => 'فرع السوق، فرع المول، المستودع']);
});

/* ---------- items ---------- */

test('US-015-a items: name, location, quantity and prices are checked; valid rows become items with an opening movement', function () use ($toast) {
    InventoryItem::factory()->create(['name' => 'كرسي ذهبي']);
    $cols = (new ItemsImport)->columns();

    stockPage('items')->set('file', stockFile($cols, [
        ['ستاند ورد', 'Flower stand', 'المستودع', '12', '15', '15.5', 'نعم'],   // valid
        ['طاولة كوكتيل', '', 'فرع المول', '0', '0', '0', 'لا'],                 // valid: zero quantity and prices, not rentable
        ['', '', 'المستودع', '3', '1', '1', ''],                                 // E-001 name
        ['كرسى ذهبي', '', 'المستودع', '3', '1', '1', ''],                        // E-014: in the catalogue (letters folded)
        ['ستاند ورد', '', 'المستودع', '3', '1', '1', ''],                        // E-014: repeats row 2
        ['مرآة', '', 'السطح', '3', '1', '1', ''],                                // IMP-ONEOF: unknown location
        ['شمعدان', '', 'المستودع', '2.5', '1', '1', ''],                         // E-008 quantity
        ['فانوس', '', 'المستودع', '4', '', 'abc', 'ربما'],                       // E-001 price, E-004 price, IMP-ONEOF «يُؤجَّر»
    ]))->assertSet('step', 4)->assertSeeHtml('data-ok>2<')
        ->call('import')->assertDispatched('dania-toast', $toast('S-807', ['العدد' => 2, 'المتخطى' => 6]));

    expect(stockErrors())->toBe([
        4 => [[0, msg('E-001')]],
        5 => [[0, msg('E-014')]],
        6 => [[0, msg('E-014')]],
        7 => [[2, msg('IMP-ONEOF', ['القيمة' => 'السطح', 'الخيارات' => 'فرع السوق، فرع المول، المستودع'])]],
        8 => [[3, msg('E-008')]],
        9 => [[4, msg('E-001')], [5, msg('E-004')], [6, msg('IMP-ONEOF', ['القيمة' => 'ربما', 'الخيارات' => 'نعم، لا'])]],
    ]);

    $stand = InventoryItem::where('name', 'ستاند ورد')->sole();
    expect($stand->name_en)->toBe('Flower stand')
        ->and($stand->location_id)->toBe(StockLocation::warehouse()->id)
        ->and($stand->quantity)->toBe(12)
        ->and($stand->is_rentable)->toBeTrue()
        ->and($stand->priceMap())->toBe([$this->souq->id => 15_000, $this->mall->id => 15_500])
        ->and($stand->movements()->sole()->only(['qty_change', 'reason']))->toBe(['qty_change' => 12, 'reason' => InventoryMovement::OPENING]);

    $table = InventoryItem::where('name', 'طاولة كوكتيل')->sole();
    expect($table->is_rentable)->toBeFalse()
        ->and($table->location_id)->toBe(StockLocation::where('branch_id', $this->mall->id)->value('id'))
        ->and(InventoryItem::count())->toBe(3);
});

/* ---------- products ---------- */

test('US-015-a products: a ready product keeps its quantity and opening cost (A-71); made to order has none', function () use ($toast) {
    $cols = (new ProductsImport)->columns();

    stockPage('products')->set('file', stockFile($cols, [
        ['علبة ملبس', 'Candy box', 'جاهز', 'المستودع', '40', '1.250', '3.5', '3.75'],   // valid ready
        ['كيكة', '', 'حسب الطلب', 'فرع السوق', '', '', '35', '35'],                     // valid made to order
        ['شوكولا', '', 'جاهز', 'المستودع', '10', '', '2', '2'],                          // valid ready, no opening cost
        ['ورد', '', 'جملة', 'المستودع', '1', '', '1', '1'],                              // IMP-ONEOF kind
        ['بالون', '', 'جاهز', 'المستودع', '', '', '1', '1'],                             // E-001 quantity of a ready product
        ['هدية', '', 'جاهز', 'المستودع', '-1', '-2', '1', '1'],                          // E-008 quantity, E-004 cost
    ]))->assertSeeHtml('data-ok>3<')
        ->call('import')->assertDispatched('dania-toast', $toast('S-807', ['العدد' => 3, 'المتخطى' => 3]));

    expect(stockErrors())->toBe([
        5 => [[2, msg('IMP-ONEOF', ['القيمة' => 'جملة', 'الخيارات' => 'جاهز، حسب الطلب'])]],
        6 => [[4, msg('E-001')]],
        7 => [[4, msg('E-008')], [5, msg('E-004')]],
    ]);

    $box = Product::where('name', 'علبة ملبس')->sole();
    expect($box->kind)->toBe(ProductKind::Ready)
        ->and($box->quantity)->toBe(40)
        ->and($box->opening_cost_fils)->toBe(1_250)
        ->and($box->avg_cost_fils)->toBe(1_250)
        ->and($box->priceMap())->toBe([$this->souq->id => 3_500, $this->mall->id => 3_750])
        ->and($box->movements()->sole()->qty_change)->toBe(40);

    $cake = Product::where('name', 'كيكة')->sole();
    expect($cake->kind)->toBe(ProductKind::MadeToOrder)
        ->and($cake->quantity)->toBe(0)
        ->and($cake->opening_cost_fils)->toBeNull()
        ->and($cake->movements()->count())->toBe(0);

    expect(Product::where('name', 'شوكولا')->sole()->avg_cost_fils)->toBe(0);
});

test('US-015-a products: a name already in the catalogue is E-014', function () {
    Product::factory()->create(['name' => 'علبة ملبس']);

    stockPage('products')->set('file', stockFile((new ProductsImport)->columns(), [
        ['علبة ملبس', '', 'جاهز', 'المستودع', '1', '', '1', '1'],
    ]))->call('import');

    expect(stockErrors())->toBe([2 => [[0, msg('E-014')]]])->and(Product::count())->toBe(1);
});

test('US-015-a items: a file made before a branch was added no longer matches the template (E-812)', function () {
    $old = (new ItemsImport)->columns();
    Branch::create(['name' => 'فرع جديد', 'sort' => 4]);

    stockPage('items')->set('file', stockFile($old, [['ستاند', '', 'المستودع', '1', '1', '1', '']]))
        ->assertSee(msg('E-812'));
    expect(InventoryItem::count())->toBe(0);
});
