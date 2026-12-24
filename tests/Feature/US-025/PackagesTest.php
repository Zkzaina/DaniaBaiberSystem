<?php

/*
 * US-025 · CAT-05 الباقات and CAT-06 نموذج باقة.
 * The review moved AC-1 to US-034-a (BKG-03 lines): here the package, its branch prices and its ordered
 * package_items are saved, which is what BKG-03 copies. AC-3 is also a browser test (tests/Browser/US-025).
 */

use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Catalogue\ItemsPage;
use App\Livewire\Catalogue\PackageForm;
use App\Livewire\Catalogue\PackagesPage;
use App\Livewire\Catalogue\ProductsPage;
use App\Livewire\Catalogue\ServicesPage;
use App\Livewire\Settings\RecycleBinPage;
use App\Models\AuditLog;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Support\Audit;
use App\Support\AuditTrail;
use App\Support\BranchPrices;
use App\Support\WebsiteCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create();
    $this->kosha = Kosha::factory()->withPrices([$this->souq->id => 300_000, $this->mall->id => 320_000])->create(['name' => 'كوشة الورد']);
    $this->band = Service::factory()->withPrices([$this->souq->id => 150_000, $this->mall->id => 160_000])->create(['name' => 'زفة شعبية']);
});

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

function pkgForm(?Package $p = null)
{
    return Livewire::actingAs(test()->em)->test(PackageForm::class, $p ? ['package' => $p] : []);
}

function pkgList()
{
    return Livewire::actingAs(test()->em)->test(PackagesPage::class);
}

/** A new-package form with a name, both prices and the given lines: [type, row, qty]. */
function pkgFilled(array $lines, string $name = 'البكج الذهبي')
{
    $lw = pkgForm()->set('name', $name)->set('prices.'.test()->souq->id, '500')->set('prices.'.test()->mall->id, '520');
    foreach ($lines as [$type, $row, $qty]) {
        $lw->call('addLine', $type, (string) $row->id, (string) $qty);
    }

    return $lw;
}

/* ---------- acceptance criteria ---------- */

it('US-025 AC-1 (moved to US-034-a) a 500 package with a kosha and a band is saved with its prices and ordered lines', function () {
    pkgFilled([['kosha', $this->kosha, 1], ['service', $this->band, 1]])->set('booking_note', 'تشمل التنسيق.')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('cat05'));

    $p = Package::sole();
    expect($p->priceMap())->toBe([$this->souq->id => 500_000, $this->mall->id => 520_000])
        ->and($p->itemList())->toBe([['kosha', $this->kosha->id, 1], ['service', $this->band->id, 1]])
        ->and($p->booking_note)->toBe('تشمل التنسيق.')
        ->and(session('toast'))->toBe(['text' => msg('S-653'), 'kind' => 's']);
    // the lines BKG-03 copies are the rows of the catalogue, in this order (LineType values)
    expect(array_column($p->itemList(), 0))->toBe([LineType::Kosha->value, LineType::Service->value]);
});

it('US-025 AC-2 the same service twice in one package: E-655 on «حفظ», and nothing is saved', function () {
    pkgFilled([['service', $this->band, 1], ['service', $this->band, 2]])->call('save')
        ->assertHasErrors(['lines.l2'])->assertSee(msg('E-655'));
    expect(Package::count())->toBe(0);
});

it('US-025 AC-3 a package holding an inactive service carries ⚠ with W-651 in CAT-05', function () {
    $p = Package::factory()->withItems([[$this->kosha], [$this->band]])->create(['name' => 'البكج الفضي']);
    pkgList()->assertDontSeeHtml('data-w651');

    $this->band->update(['is_active' => false]);
    $w = msg('W-651', ['الأسماء' => 'زفة شعبية']);
    expect($w)->toBe('هذه الباقة تحوي عناصر معطّلة: زفة شعبية. لن تُضاف عند اختيار الباقة.');
    pkgList()->assertSeeHtml('data-w651')->assertSeeHtml('title="'.e($w).'"')->assertSeeHtml('aria-label="'.e($w).'"');
    expect($p->fresh()->inactiveWarning())->toBe($w);
});

/* ---------- CAT-06 ---------- */

it('US-025 content rules: E-654 with no line, E-001 with no item, E-008 for a quantity below 1', function () {
    pkgFilled([])->call('save')->assertHasErrors(['lines'])->assertSee(msg('E-654'));
    expect(msg('E-654'))->toBe('أضف عنصراً واحداً على الأقل إلى الباقة.');

    pkgFilled([])->call('addLine')->call('save')->assertHasErrors(['lines.l1']);
    pkgFilled([['kosha', $this->kosha, 0]])->call('save')->assertSee(msg('E-008'));
    expect(Package::count())->toBe(0);
});

it('US-025 only active items can be chosen; a type change clears the item', function () {
    $off = Service::factory()->inactive()->create(['name' => 'خدمة معطلة']);
    $lw = pkgForm()->call('addLine', 'service');
    expect($lw->instance()->options('service'))->toHaveKey($this->band->id)->not->toHaveKey($off->id)
        ->and($lw->instance()->options('kosha'))->toHaveKey($this->kosha->id);

    $lw->set('lines.l1.id', (string) $this->band->id)->set('lines.l1.type', 'kosha');
    expect($lw->get('lines.l1.id'))->toBe('');

    pkgFilled([['service', $off, 1]])->call('save')->assertHasErrors(['lines.l1']);
});

it('US-025 lines may be services, koshas, rental items and products, each with its quantity', function () {
    $item = InventoryItem::factory()->withPrices(5_000)->create(['name' => 'كراسي']);
    $prod = Product::factory()->withPrices(2_000)->create(['name' => 'علب حنة']);

    pkgFilled([['inventory_item', $item, 50], ['product', $prod, 20], ['kosha', $this->kosha, 1]])->call('save')->assertHasNoErrors();
    expect(Package::sole()->itemList())->toBe([['inventory_item', $item->id, 50], ['product', $prod->id, 20], ['kosha', $this->kosha->id, 1]]);
});

it('US-025 «مجموع أسعار المحتوى» shows the sum of the line prices × quantities per branch', function () {
    $lw = pkgFilled([['kosha', $this->kosha, 1], ['service', $this->band, 2]]);
    expect($lw->instance()->contentSums())->toBe([$this->souq->id => 600_000, $this->mall->id => 640_000]);
    $lw->assertSee('مجموع أسعار المحتوى: '.money(600_000));
});

it('US-025 dragging reorders the lines and «×» removes one; the order is saved as shown', function () {
    $lw = pkgFilled([['kosha', $this->kosha, 1], ['service', $this->band, 1]]);
    $lw->call('reorderLines', [2, 1])->call('save')->assertHasNoErrors();
    expect(Package::sole()->itemList())->toBe([['service', $this->band->id, 1], ['kosha', $this->kosha->id, 1]]);

    $lw = pkgFilled([['kosha', $this->kosha, 1], ['service', $this->band, 1]], 'باقة أخرى')->call('removeLine', 1)->call('save');
    expect(Package::where('name', 'باقة أخرى')->sole()->itemList())->toBe([['service', $this->band->id, 1]]);
});

it('US-025 checks the other fields: E-001 for the name and a price, E-004, E-009 for the note, E-014', function () {
    Package::factory()->create(['name' => 'البكج الماسي']);
    pkgFilled([['kosha', $this->kosha, 1]], '')->set('prices.'.$this->mall->id, '')->call('save')
        ->assertHasErrors(['name', 'prices.'.$this->mall->id]);
    pkgFilled([['kosha', $this->kosha, 1]])->set('prices.'.$this->souq->id, '-5')->set('booking_note', str_repeat('ن', 501))->call('save')
        ->assertHasErrors(['prices.'.$this->souq->id, 'booking_note']);
    pkgFilled([['kosha', $this->kosha, 1]], 'البكج الماسى')->call('save')->assertHasErrors(['name']);
});

it('US-025 an inactive line in an existing package shows faded with W-651 and can be kept', function () {
    $p = Package::factory()->withPrices()->withItems([[$this->kosha], [$this->band]])->create();
    $this->band->update(['is_active' => false]);

    pkgForm($p)->assertSee(msg('W-651', ['الأسماء' => 'زفة شعبية']))->assertSeeHtml('pline off')
        ->call('save')->assertHasNoErrors();
});

it('US-025 an edit writes one «تعديل» line with the changed fields, content and price; the version goes up', function () {
    $p = Package::factory()->withPrices(500_000)->withItems([[$this->kosha]])->create(['name' => 'قديمة']);

    pkgForm($p)->call('save')->assertHasNoErrors();
    expect($p->fresh()->version)->toBe(1);

    pkgForm($p)->set('name', 'جديدة')->set('booking_note', 'ملاحظة')->set('prices.'.$this->souq->id, '450')
        ->call('addLine', 'service', (string) $this->band->id, '2')->call('save')->assertHasNoErrors();

    $line = AuditLog::where('entity_type', $p->getMorphClass())->where('action', Audit::UPDATE)->sole();
    expect($line->changes)->toEqual([
        Audit::row('الاسم بالعربية', 'قديمة', 'جديدة'),
        Audit::row('ملاحظة تُنسخ للحجز', Audit::NONE, 'ملاحظة'),
        Audit::row('محتوى الباقة', 'كوشة: كوشة الورد × 1', 'كوشة: كوشة الورد × 1، خدمة: زفة شعبية × 2'),
        Audit::row('السعر في فرع السوق', money(500_000), money(450_000)),
    ])->and($p->fresh()->version)->toBe(2);
});

it('US-025 «نسخ» opens an unsaved copy with the lines; saving says S-654', function () {
    $p = Package::factory()->withPrices()->withItems([[$this->kosha], [$this->band, 2]])->create(['name' => 'البكج الذهبي']);

    $lw = Livewire::actingAs($this->em)->withQueryParams(['copy' => $p->id])->test(PackageForm::class);
    expect($lw->get('name'))->toBe('البكج الذهبي (نسخة)');
    $lw->call('save')->assertHasNoErrors();
    expect(Package::where('name', 'البكج الذهبي (نسخة)')->sole()->itemList())->toBe($p->itemList())
        ->and(session('toast.text'))->toBe(msg('S-654', ['الاسم' => 'البكج الذهبي (نسخة)']));
});

/* ---------- used checks (review) ---------- */

it('US-025 a service or kosha in a package shows E-651; an item or product shows E-501', function () use ($toast) {
    $item = InventoryItem::factory()->create();
    $prod = Product::factory()->create();
    Package::factory()->withItems([[$this->band], [$this->kosha], [$item], [$prod]])->create();

    expect($this->band->isUsed())->toBeTrue()->and($this->kosha->isUsed())->toBeTrue()
        ->and($item->isUsed())->toBeTrue()->and($prod->isUsed())->toBeTrue();
    Livewire::actingAs($this->em)->test(ServicesPage::class)->call('canDelete', $this->band->id)->assertDispatched('dania-toast', $toast('E-651'));
    Livewire::actingAs($this->em)->test(ItemsPage::class)->call('canDelete', $item->id)->assertDispatched('dania-toast', $toast('E-501'));
    Livewire::actingAs($this->em)->test(ProductsPage::class)->call('canDelete', $prod->id)->assertDispatched('dania-toast', $toast('E-501'));
});

it('US-025 a package is checked against bookings only: E-651 when used, else S-002 and the recycle bin', function () use ($toast) {
    $used = Package::factory()->create();
    BookingItem::factory()->ofType(LineType::Package)->create(['ref_id' => $used->id, 'name_snapshot' => $used->name]);
    pkgList()->call('canDelete', $used->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-651'));

    $p = Package::factory()->withItems([[$this->kosha]])->create(['name' => 'باقة الياسمين']);
    pkgList()->call('delete', $p->id)->assertDispatched('dania-toast', $toast('S-002'));
    Livewire::actingAs(User::factory()->role(Role::AD)->create())->test(RecycleBinPage::class)
        ->assertSeeHtml('data-row="packages:'.$p->id.'"')->call('restore', 'packages:'.$p->id);
    expect($p->fresh()->trashed())->toBeFalse()->and($p->fresh()->itemList())->toBe([['kosha', $this->kosha->id, 1]]);
});

/* ---------- CAT-05 ---------- */

it('US-025 the list: number of items, the package price per branch, search, empty text', function () {
    pkgList()->assertSee('لا توجد باقات بعد.');
    Package::factory()->withPrices(500_000)->withItems([[$this->kosha], [$this->band]])->create(['name' => 'البكج الذهبي', 'name_en' => 'Gold']);

    pkgList()->assertSee('البكج الذهبي')->assertSee('سعر الباقة — فرع السوق')->assertSee(money(500_000))
        ->assertSeeHtml('data-items-count>2</td>');
    expect(pkgList()->set('search', 'gold')->instance()->listRows->count())->toBe(1);
});

it('US-025 packages join W-802, the website catalogue and the audit trail', function () {
    expect(BranchPrices::MODELS)->toContain(Package::class)
        ->and(WebsiteCatalogue::$sources)->toHaveKey('package')
        ->and(AuditTrail::types())->toHaveKey(Package::class);
});

it('US-025 WH is refused CAT-05 and CAT-06 on the server', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh)->get(route('cat05'))->assertForbidden();
    $this->actingAs($wh)->get(route('cat06.new'))->assertForbidden();
    $this->actingAs($this->em)->get(route('cat06.new'))->assertOk()->assertSee('باقة جديدة');
});
