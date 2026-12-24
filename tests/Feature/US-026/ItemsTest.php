<?php

/*
 * US-026 · INV-01 الأغراض and INV-02 نموذج غرض.
 * The review moved AC-1, AC-2 and AC-3 to US-034-b because booking lines and BKG-08 did not exist yet; the
 * FOUNDATION PR has since created booking_items, so they are tested here on factory lines and on the scopes BKG-08
 * will use (InventoryItem::selectable(), priceFor()).
 */

use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Catalogue\ItemForm;
use App\Livewire\Catalogue\ItemsPage;
use App\Livewire\Settings\RecycleBinPage;
use App\Models\AuditLog;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\StockLocation;
use App\Models\User;
use App\Support\Audit;
use App\Support\AuditTrail;
use App\Support\BranchPrices;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

function invList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(ItemsPage::class);
}

function invForm(?InventoryItem $i = null, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(ItemForm::class, $i ? ['item' => $i] : []);
}

/** A filled new-item form: name and both branch prices. */
function invFilled(string $name = 'كراسي ذهبية')
{
    return invForm()->set('name', $name)
        ->set('prices.'.test()->souq->id, '10')->set('prices.'.test()->mall->id, '12');
}

function invIds($lw): array
{
    return $lw->instance()->listRows->pluck('id')->all();
}

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/* ---------- acceptance criteria ---------- */

it('US-026 AC-1 an item used in a booking cannot be deleted: E-501, from the list and from the form', function () use ($toast) {
    $i = InventoryItem::factory()->withPrices()->create();
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['ref_id' => $i->id, 'name_snapshot' => $i->name]);

    invList()->call('canDelete', $i->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-501'));
    invList()->call('delete', $i->id)->assertDispatched('dania-toast', $toast('E-501'));
    invForm($i)->call('delete')->assertDispatched('dania-toast', $toast('E-501'));

    expect($i->fresh()->trashed())->toBeFalse();
});

it('US-026 the «is used» check counts lines of deleted bookings too, and only item lines of this item', function () {
    $i = InventoryItem::factory()->create();
    BookingItem::factory()->ofType(LineType::Product)->create(['ref_id' => $i->id]);
    expect($i->isUsed())->toBeFalse();

    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['ref_id' => $i->id])->delete();
    expect($i->isUsed())->toBeTrue();
});

it('US-026 AC-2 an inactive item is not offered to BKG-08; «يُؤجَّر» off also hides it from BKG-05', function () {
    $on = InventoryItem::factory()->create(['name' => 'كراسي']);
    $events = InventoryItem::factory()->create(['name' => 'زهور', 'is_rentable' => false]);
    InventoryItem::factory()->inactive()->create(['name' => 'مرآة']);
    InventoryItem::factory()->create(['name' => 'سلة'])->delete();

    expect(InventoryItem::selectable()->pluck('id')->all())->toBe([$events->id, $on->id])
        ->and(InventoryItem::rentable()->pluck('id')->all())->toBe([$on->id]);
});

it('US-026 AC-3 Souq 10 and Mall 12: a Mall line takes 12 (BR-011)', function () {
    invFilled()->call('save')->assertHasNoErrors();
    $i = InventoryItem::sole();

    expect($i->priceFor($this->souq->id))->toBe(10_000)->and($i->priceFor($this->mall->id))->toBe(12_000);
});

it('US-026 AC-4 the quantity changed from 20 to 18: one «تعديل كمية» line from 20 to 18 and a «manual» movement', function () {
    $i = InventoryItem::factory()->withPrices()->create(['quantity' => 20]);

    invForm($i)->set('quantity', '18')->call('save')->assertHasNoErrors()->assertRedirect(route('inv01'));

    $line = AuditLog::where('entity_type', $i->getMorphClass())->where('action', 'adjust_qty')->sole();
    $move = InventoryMovement::where('movable_id', $i->id)->sole();
    expect($line->changes)->toEqual([Audit::row('الكمية الكلية', '20', '18')])
        ->and(__('audit.actions.adjust_qty'))->toBe('تعديل كمية')
        ->and($move->only(['qty_change', 'reason', 'user_id']))->toBe(['qty_change' => -2, 'reason' => 'manual', 'user_id' => $this->em->id])
        ->and($i->fresh()->quantity)->toBe(18)
        ->and(AuditLog::where('entity_type', $i->getMorphClass())->where('action', Audit::UPDATE)->count())->toBe(0);
});

/* ---------- INV-02 ---------- */

it('US-026 a new item: «المستودع» and 1 by default, saved with S-504, an «opening» movement and a «إنشاء» line', function () {
    $lw = invForm();
    expect($lw->get('location_id'))->toBe((string) $this->wh->id)->and($lw->get('quantity'))->toBe('1')
        ->and($lw->get('is_rentable'))->toBeTrue()->and($lw->get('is_active'))->toBeTrue();

    invFilled()->set('quantity', '30')->set('notes', 'تُغسل بعد كل مناسبة')->call('save')
        ->assertHasNoErrors()->assertRedirect(route('inv01'));

    $i = InventoryItem::sole();
    expect($i->only(['name', 'location_id', 'quantity', 'is_rentable', 'notes']))
        ->toBe(['name' => 'كراسي ذهبية', 'location_id' => $this->wh->id, 'quantity' => 30, 'is_rentable' => true, 'notes' => 'تُغسل بعد كل مناسبة'])
        ->and($i->movements()->sole()->only(['qty_change', 'reason']))->toBe(['qty_change' => 30, 'reason' => 'opening'])
        ->and(session('toast'))->toBe(['text' => msg('S-504'), 'kind' => 's'])
        ->and(AuditLog::where('entity_type', $i->getMorphClass())->where('action', Audit::CREATE)->count())->toBe(1);
});

it('US-026 the location offers the active branches then «المستودع»; a disabled branch stays on its items', function () {
    expect(invForm()->instance()->locations())->toBe([
        $this->souq->stockLocation->id => 'فرع السوق', $this->mall->stockLocation->id => 'فرع المول', $this->wh->id => 'المستودع',
    ]);

    $i = InventoryItem::factory()->withPrices()->create(['location_id' => $this->mall->stockLocation->id]);
    $this->mall->update(['is_active' => false]);

    expect(invForm()->instance()->locations())->not->toHaveKey($this->mall->stockLocation->id)
        ->and(invForm($i)->instance()->locations())->toHaveKey($this->mall->stockLocation->id);
});

it('US-026 the quantity accepts zero; a negative or decimal one shows E-008; empty shows E-001', function (string $typed, ?string $code) {
    $lw = invFilled()->set('quantity', $typed)->call('save');

    $code ? $lw->assertHasErrors(['quantity'])->assertSee(msg($code)) : $lw->assertHasNoErrors();
})->with([['0', null], ['-1', 'E-008'], ['2.5', 'E-008'], ['', 'E-001']]);

it('US-026 «حفظ» checks every field: E-001 for the name and an empty price, E-004, E-009', function () {
    invForm()->set('prices.'.$this->souq->id, 'abc')->set('notes', str_repeat('ن', 501))->call('save')
        ->assertHasErrors(['name' => 'required', 'prices.'.$this->mall->id => 'required', 'prices.'.$this->souq->id, 'notes' => 'max'])
        ->assertSee([msg('E-001'), msg('E-004'), msg('E-009', ['الحد' => 500])]);
});

it('US-026 a name used by another item: E-014, after trimming and the CMP-02 letter folding', function () {
    InventoryItem::factory()->create(['name' => 'مرآة ترحيب']);

    invFilled('  مرآه   ترحيب ')->call('save')->assertHasErrors(['name'])->assertSee(msg('E-014'));
});

it('US-026 an edit writes one «تعديل» line with each changed field and price; the version goes up', function () {
    $i = InventoryItem::factory()->withPrices(10_000)->create(['name' => 'كراسي']);

    invForm($i)->set('is_rentable', false)->set('location_id', (string) $this->souq->stockLocation->id)
        ->set('prices.'.$this->mall->id, '12')->call('save')->assertHasNoErrors();

    $line = AuditLog::where('entity_type', $i->getMorphClass())->where('action', Audit::UPDATE)->sole();
    expect($line->changes)->toEqual([
        Audit::row('الموقع', 'المستودع', 'فرع السوق'),
        Audit::row('يُؤجَّر', 'نعم', 'لا'),
        Audit::row('السعر في فرع المول', money(10_000), money(12_000)),
    ])->and($i->fresh()->version)->toBe(2);
});

it('US-026 nothing changed: no audit line, no movement and the version stays', function () {
    $i = InventoryItem::factory()->withPrices()->create();

    invForm($i)->call('save')->assertHasNoErrors();

    expect($i->fresh()->version)->toBe(1)->and($i->movements()->count())->toBe(0)
        ->and(AuditLog::where('entity_type', $i->getMorphClass())->whereIn('action', [Audit::UPDATE, 'adjust_qty'])->count())->toBe(0);
});

it('US-026 E-905 when someone else saved first: no quantity change, no movement', function () use ($toast) {
    $i = InventoryItem::factory()->withPrices()->create(['quantity' => 20]);
    $lw = invForm($i);
    $i->update(['name' => 'غيره']);

    $lw->set('quantity', '5')->call('save')->assertDispatched('dania-toast', $toast('E-905'))->assertNoRedirect();

    expect($i->fresh()->quantity)->toBe(20)->and($i->movements()->count())->toBe(0);
});

/* ---------- INV-01 ---------- */

it('US-026 the list: location, quantity, «يُؤجَّر», a price per branch and the status; sort by quantity; search both names', function () {
    $a = InventoryItem::factory()->withPrices()->create(['name' => 'كراسي ذهبية', 'name_en' => 'Gold chairs', 'quantity' => 40]);
    $b = InventoryItem::factory()->withPrices()->create(['name' => 'إبريق', 'quantity' => 3]);

    $lw = invList()->assertSee(['الموقع', 'الكمية الكلية', 'يُؤجَّر', 'سعر فرع السوق', 'سعر فرع المول', 'المستودع']);
    expect(invIds($lw))->toBe([$b->id, $a->id])
        ->and(invIds(invList()->set('search', 'chairs')))->toBe([$a->id])
        ->and(invIds(invList()->set('search', 'ابريق')))->toBe([$b->id])
        ->and(invIds(invList()->set('search', '')->call('sortBy', 'quantity')))->toBe([$a->id, $b->id]);
});

it('US-026 filters: «الموقع», «يُؤجَّر», and «الحالة» starting at «نشط»', function () {
    $souq = InventoryItem::factory()->create(['location_id' => $this->souq->stockLocation->id]);
    $notRented = InventoryItem::factory()->create(['is_rentable' => false]);
    $off = InventoryItem::factory()->inactive()->create();

    expect(invIds(invList()))->toEqualCanonicalizing([$souq->id, $notRented->id]);
    $f = fn (string $key, $value) => invIds(invList()->call('clearFilters')->call('openFilters')->set("draft.$key", $value)->call('applyFilters'));
    expect($f('loc', [(string) $this->souq->stockLocation->id]))->toBe([$souq->id])
        ->and($f('rent', 'n'))->toBe([$notRented->id])
        ->and($f('st', ['off']))->toBe([$off->id]);
});

it('US-026 the empty list says «لا توجد أغراض بعد.»', function () {
    invList()->assertSee('لا توجد أغراض بعد.')->assertDontSee('لا توجد نتائج مطابقة');
});

it('US-026 «تعطيل» (after C-504) and «تفعيل» both say S-504 and write a line each; the menu has no «تعديل» or «نسخ»', function () use ($toast) {
    $i = InventoryItem::factory()->create(['name' => 'مرآة']);
    invList()->assertSee('C-504')->assertDontSee('data-copy', false)->assertDontSee('data-edit', false);

    invList()->call('setActive', $i->id, false)->assertDispatched('dania-toast', $toast('S-504'));
    expect($i->fresh()->is_active)->toBeFalse();
    invList()->call('setActive', $i->id, true)->assertDispatched('dania-toast', $toast('S-504'));

    expect(AuditLog::where('entity_type', $i->getMorphClass())->whereIn('action', ['disable', 'activate'])->pluck('action')->all())
        ->toBe(['disable', 'activate']);
});

it('US-026 «حذف» of an unused item: S-002, then it is in the recycle bin and comes back', function () use ($toast) {
    $i = InventoryItem::factory()->withPrices()->create(['name' => 'سلة القش']);

    invList()->call('delete', $i->id)->assertDispatched('dania-toast', $toast('S-002'));
    expect($i->fresh()->trashed())->toBeTrue();

    $sa = User::factory()->role(Role::SA)->create();
    Livewire::actingAs($sa)->test(RecycleBinPage::class)->assertSee('سلة القش')->call('restore', 'inventory_items:'.$i->id);
    expect($i->fresh()->trashed())->toBeFalse();
});

it('US-026 a deleted item whose name is now used by another is not restored (E-813)', function () {
    $i = InventoryItem::factory()->create(['name' => 'سلة']);
    $i->delete();
    InventoryItem::factory()->create(['name' => 'سلة']);

    $sa = User::factory()->role(Role::SA)->create();
    Livewire::actingAs($sa)->test(RecycleBinPage::class)->call('restore', 'inventory_items:'.$i->id);
    expect($i->fresh()->trashed())->toBeTrue();
});

it('US-026 export «الأغراض» adds the English name and the notes', function () use ($toast) {
    InventoryItem::factory()->withPrices(10_000)->create(['name' => 'كراسي', 'name_en' => 'Chairs', 'quantity' => 40, 'notes' => 'ذهبية']);

    $lw = invList()->call('export')->assertDispatched('dania-toast', $toast('S-003'));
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

    expect($rows)->toBe([
        ['الاسم', 'الاسم بالإنجليزية', 'الموقع', 'الكمية الكلية', 'يُؤجَّر', 'السعر — فرع السوق', 'السعر — فرع المول', 'الحالة', 'ملاحظات'],
        ['كراسي', 'Chairs', 'المستودع', 40, 'نعم', 10, 10, 'نشط', 'ذهبية'],
    ]);
});

it('US-026 W-802 counts items too: an active item with no price for an active branch', function () {
    InventoryItem::factory()->withPrices([$this->souq->id => 10_000])->create();

    expect(BranchPrices::warning())->toBe(msg('W-802', ['الفرع' => 'فرع المول']));
    invList()->assertSee(msg('W-802', ['الفرع' => 'فرع المول']));
});

it('US-026 WH is refused INV-01 and INV-02 on the server; SA, AD and EM open them', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $i = InventoryItem::factory()->create();
    $this->actingAs($wh)->get(route('inv01'))->assertForbidden();
    $this->actingAs($wh)->get(route('inv02.new'))->assertForbidden();
    $this->actingAs($wh)->get(route('inv02', $i->id))->assertForbidden();

    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $u = User::factory()->role($role)->create();
        $this->actingAs($u)->get(route('inv01'))->assertOk()->assertSee('الأغراض');
        $this->actingAs($u)->get(route('inv02.new'))->assertOk()->assertSee('غرض جديد');
    }
});

it('US-026 the audit trail names an item and opens its form', function () {
    $i = InventoryItem::factory()->create();
    $line = AuditLog::where('entity_type', $i->getMorphClass())->sole();

    expect(AuditTrail::typeLabel($line->entity_type))->toBe('غرض')->and(AuditTrail::url($line))->toBe(route('inv02', $i->id));
});
