<?php

/*
 * US-058 · WH-06 أغراض المستودع: the items, products and koshas located in «المستودع» with their quantities, read by
 * WH, AD and SA, with no price or cost anywhere in the response (BR-004, BR-060).
 */

use App\Enums\Role;
use App\Livewire\Warehouse\WarehouseItemsPage;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Media;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\User;
use App\Models\WarehouseStockRow;
use App\Support\Navigation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->mallStock = StockLocation::query()->where('branch_id', $this->mall->id)->firstOrFail();
    $this->wh = User::factory()->role(Role::WH)->create();
});

function wh6List(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->wh)->test(WarehouseItemsPage::class);
}

function wh6Open(?User $as = null)
{
    return test()->actingAs($as ?? test()->wh)->get(route(Navigation::routeName('WH-06')));
}

function wh6Names($lw): array
{
    return $lw->instance()->listRows->pluck('name')->all();
}

/** A photo row of a catalogue record, as the photo field stores it. */
function wh6Photo(Model $owner): Media
{
    return Media::create(['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->id, 'collection' => $owner::PHOTOS,
        'path' => 'p/'.$owner->getMorphClass().'/'.$owner->id.'.jpg', 'sort' => 0, 'uploaded_by' => test()->wh->id]);
}

/* ---------- acceptance criteria ---------- */

it('US-058 AC-1 an item at «فرع المول» is not listed, and no price or cost shows for the others', function () {
    // every price and cost is a number that appears nowhere else on the page
    InventoryItem::factory()->withPrices(713_459)->create(['name' => 'كراسي ذهبية']);
    Product::factory()->withPrices(826_371)->create(['name' => 'علب شوكولا', 'opening_cost_fils' => 641_983, 'avg_cost_fils' => 752_194, 'last_purchase_cost_fils' => 864_215]);
    Kosha::factory()->withPrices(935_728)->create(['name' => 'كوشة الياسمين']);
    InventoryItem::factory()->withPrices(713_459)->create(['name' => 'طاولات فضية', 'location_id' => $this->mallStock->id]);
    Product::factory()->create(['name' => 'شموع المول', 'location_id' => $this->mallStock->id]);
    Kosha::factory()->create(['name' => 'كوشة المول', 'location_id' => $this->mallStock->id]);

    $secrets = ['713459', '713.459', '826371', '826.371', '935728', '935.728', '641983', '641.983', '752194', '752.194', '864215', '864.215'];

    // the whole page, Livewire snapshot included: neither the raw fils nor the shown amount
    foreach ([Role::WH, Role::AD, Role::SA] as $role) {
        $res = wh6Open(User::factory()->role($role)->create())->assertOk()
            ->assertSee('كراسي ذهبية')->assertSee('علب شوكولا')->assertSee('كوشة الياسمين')
            ->assertDontSee('طاولات فضية')->assertDontSee('شموع المول')->assertDontSee('كوشة المول');
        foreach ($secrets as $secret) {
            $res->assertDontSee($secret);
        }
    }

    // the rows carry only the photo, the name, the type and the quantity, so a Livewire response cannot leak more
    expect(array_keys(WarehouseStockRow::query()->first()->getAttributes()))
        ->toBe(['row_key', 'type', 'record_id', 'name', 'name_en', 'quantity', 'thumb_id']);
    $lw = wh6List()->call('sortBy', 'quantity')->assertSee('كراسي ذهبية')->assertDontSee('طاولات فضية');
    $sent = json_encode([$lw->snapshot, $lw->effects]).$lw->html();
    foreach ($secrets as $secret) {
        expect($sent)->not->toContain($secret);
    }
});

it('US-058 AC-2 WH-06 lists the warehouse items, products and koshas with الصورة، الاسم، النوع، الكمية, sorted by name', function () {
    Product::factory()->create(['name' => 'بالونات', 'quantity' => 40]);
    $item = InventoryItem::factory()->create(['name' => 'أطباق', 'quantity' => 12]);
    Kosha::factory()->create(['name' => 'تاج الورد']);
    $photo = wh6Photo($item);

    wh6Open()->assertOk()
        ->assertSeeInOrder(['الصورة', 'الاسم', 'النوع', 'الكمية'])
        ->assertSeeInOrder(['أطباق', 'غرض', '12', 'بالونات', 'منتج', '40', 'تاج الورد', 'كوشة', '1'])
        ->assertSee(route('media.show', $photo->id));

    $lw = wh6List();
    expect(wh6Names($lw))->toBe(['أطباق', 'بالونات', 'تاج الورد'])
        ->and($lw->instance()->listRows->map(fn (WarehouseStockRow $r) => [$r->typeLabel(), $r->quantity, $r->thumb_id])->all())
        ->toBe([['غرض', 12, $photo->id], ['منتج', 40, null], ['كوشة', 1, null]]);
});

it('US-058 AC-3 the only row action is the photo zoom: no «⋮», no bulk action and no «تصدير»', function () {
    $withPhoto = InventoryItem::factory()->create(['name' => 'كراسي']);
    wh6Photo($withPhoto);
    $without = Product::factory()->create(['name' => 'شموع']);

    wh6Open()->assertOk()
        ->assertSee('data-zoom-photo="item:'.$withPhoto->id.'"', false)
        ->assertSee('Dania.zoomPhoto', false)
        ->assertDontSee('data-zoom-photo="product:'.$without->id.'"', false)
        ->assertDontSee('تصدير')->assertDontSee('data-export', false)
        ->assertDontSee('data-kebab', false)->assertDontSee('data-edit', false)->assertDontSee('data-delete', false)->assertDontSee('data-disable', false)
        ->assertDontSee('data-bulk', false);

    // the server refuses an export too (CMP-11 is not on WH-06)
    wh6List()->call('export')->assertForbidden();
});

/* ---------- review changes ---------- */

it('US-058 a made-to-order product shows «—» as its quantity, and a kosha shows 1', function () {
    Product::factory()->madeToOrder()->create(['name' => 'كيكة حسب الطلب']);
    Kosha::factory()->create(['name' => 'كوشة الياسمين']);

    $lw = wh6List();
    expect($lw->instance()->listRows->map(fn (WarehouseStockRow $r) => [$r->name, $r->quantity])->all())
        ->toBe([['كوشة الياسمين', 1], ['كيكة حسب الطلب', null]]);
    wh6Open()->assertOk()->assertSeeInOrder(['كيكة حسب الطلب', 'منتج', '—']);
});

it('US-058 disabled and deleted records, and those located at a branch, are left out', function () {
    InventoryItem::factory()->inactive()->create(['name' => 'غرض معطّل']);
    Product::factory()->inactive()->create(['name' => 'منتج معطّل']);
    Kosha::factory()->inactive()->create(['name' => 'كوشة معطّلة']);
    Product::factory()->create(['name' => 'منتج محذوف'])->delete();
    Kosha::factory()->create(['name' => 'كوشة محذوفة'])->delete();
    InventoryItem::factory()->create(['name' => 'غرض محذوف'])->delete();
    Kosha::factory()->create(['name' => 'كوشة الفرع', 'location_id' => $this->mallStock->id]);
    InventoryItem::factory()->create(['name' => 'غرض المستودع']);

    expect(wh6Names(wh6List()))->toBe(['غرض المستودع']);
});

it('US-058 the search folds the hamza, ة/ه and ى/ي (CMP-02), looks in the English name too, and starts at two characters', function () {
    InventoryItem::factory()->create(['name' => 'كراسي ذهبية']);
    Product::factory()->create(['name' => 'أكياس هدايا', 'name_en' => 'Gift bags']);
    Kosha::factory()->create(['name' => 'كوشة إضاءة']);

    $lw = wh6List()->call('clearSearchAndFilters');
    expect(wh6Names($lw->set('search', 'كراسى ذهبيه')))->toBe(['كراسي ذهبية'])
        ->and(wh6Names($lw->set('search', 'اكياس')))->toBe(['أكياس هدايا'])
        ->and(wh6Names($lw->set('search', 'GIFT')))->toBe(['أكياس هدايا'])
        ->and(wh6Names($lw->set('search', 'اضاءه')))->toBe(['كوشة إضاءة'])
        ->and(wh6Names($lw->set('search', 'ك')))->toHaveCount(3);
    $lw->set('search', 'لا شيء')->assertSee('لا توجد نتائج مطابقة.')->assertSee('مسح البحث والفلاتر');
});

it('US-058 the «النوع» filter keeps only the chosen kinds, shows chips, and «×» on a chip removes one kind', function () {
    InventoryItem::factory()->create(['name' => 'أطباق']);
    Product::factory()->create(['name' => 'بالونات']);
    Kosha::factory()->create(['name' => 'تاج']);

    $lw = wh6List()->call('clearSearchAndFilters')->call('openFilters')->set('draft.type', ['product', 'kosha'])->call('applyFilters');
    expect(wh6Names($lw))->toBe(['بالونات', 'تاج']);
    $lw->assertSee('النوع: منتج')->assertSee('النوع: كوشة')->assertSee('2 نتيجة');

    $lw->call('removeFilter', 'type', 'kosha');
    expect(wh6Names($lw))->toBe(['بالونات']);

    $lw->call('clearFilters');
    expect(wh6Names($lw))->toBe(['أطباق', 'بالونات', 'تاج']);
});

it('US-058 a tap on «الكمية» sorts by quantity; a made-to-order product (no quantity) goes last, then first', function () {
    InventoryItem::factory()->create(['name' => 'ج', 'quantity' => 5]);
    Product::factory()->create(['name' => 'ب', 'quantity' => 50]);
    Product::factory()->madeToOrder()->create(['name' => 'أ']);
    Kosha::factory()->create(['name' => 'د']);

    $lw = wh6List()->call('clearSearchAndFilters');
    expect(wh6Names($lw))->toBe(['أ', 'ب', 'ج', 'د']);

    $lw->call('sortBy', 'quantity');
    expect(wh6Names($lw))->toBe(['ب', 'ج', 'د', 'أ']);

    $lw->call('sortBy', 'quantity');
    expect(wh6Names($lw))->toBe(['أ', 'د', 'ج', 'ب']);
});

it('US-058 a phone shows 25 cards and «تحميل المزيد» adds 25 more (CMP-03); a computer pages 25 rows', function () {
    InventoryItem::factory()->count(30)->create();

    $lw = wh6List()->call('clearSearchAndFilters');
    expect($lw->instance()->listCards)->toHaveCount(25)
        ->and($lw->instance()->listRows)->toHaveCount(25)
        ->and($lw->instance()->listTotal)->toBe(30);

    $lw->assertSee('تحميل المزيد')->call('loadMore');
    expect($lw->instance()->listCards)->toHaveCount(30);
    $lw->assertDontSee('تحميل المزيد');
});

it('US-058 with nothing in the warehouse the screen says «لا توجد أغراض في المستودع.»', function () {
    InventoryItem::factory()->create(['name' => 'غرض الفرع', 'location_id' => $this->mallStock->id]);

    wh6Open()->assertOk()->assertSee('لا توجد أغراض في المستودع.')->assertDontSee('غرض الفرع');
});

/* ---------- permissions ---------- */

it('US-058 WH, AD and SA open WH-06; EM is refused on the server, and a guest is sent to sign in', function () {
    $this->get(route(Navigation::routeName('WH-06')))->assertRedirect(route('login'));

    foreach ([Role::WH, Role::AD, Role::SA] as $role) {
        wh6Open(User::factory()->role($role)->create())->assertOk()->assertSee('أغراض المستودع');
    }

    $em = User::factory()->role(Role::EM)->create();
    wh6Open($em)->assertForbidden();
    Livewire::actingAs($em)->test(WarehouseItemsPage::class)->assertForbidden();
});
