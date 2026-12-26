<?php

/*
 * US-031 · SUP-01 الموردون and SUP-02 نموذج مورد (with SUP-03 #2: the window it opens).
 * AC-1 is tested in US-034-c (supplier lines on bookings arrive there, review change); here the delete guard
 * Supplier::hasMovements() is tested on booking lines and payables made by the factories.
 * AC-2: N-10 and N-11 are tested where they are sent (US-036 / US-034-c, US-087); here the save without a number
 * and W-601. AC-3: BKG-08 comes with US-034-c; here the active() scope it must use.
 */

use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\Role;
use App\Livewire\Settings\RecycleBinPage;
use App\Livewire\Suppliers\SupplierForm;
use App\Livewire\Suppliers\SuppliersPage;
use App\Models\AuditLog;
use App\Models\BookingItem;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use App\Support\ArabicText;
use App\Support\Audit;
use App\Support\Phone;
use App\Support\Search\SupplierGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->em = User::factory()->role(Role::EM)->create();
    $this->ad = User::factory()->role(Role::AD)->create();
});

function supList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(SuppliersPage::class);
}

function supForm(?User $as = null, array $open = [])
{
    return Livewire::actingAs($as ?? test()->em)->test(SupplierForm::class)->call('openForm', ...$open);
}

function supIds($lw): array
{
    return $lw->instance()->listRows->pluck('id')->all();
}

function supXlsx($lw): array
{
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

    return $rows;
}

function supPayable(Supplier $s, int $amount, int $paid = 0, PayableType $type = PayableType::ExternalStock, PayableStatus $status = PayableStatus::Due): Payable
{
    return Payable::factory()->create(['type' => $type, 'supplier_id' => $s->id, 'amount_fils' => $amount, 'paid_fils' => $paid, 'status' => $status]);
}

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/* ---------- acceptance criteria ---------- */

it('US-031 AC-1 a supplier with a line on a booking or a payable has movements: «حذف» is refused with E-601 (full test in US-034-c)', function (string $kind) use ($toast) {
    $s = Supplier::factory()->create();
    match ($kind) {
        'line' => BookingItem::factory()->ofType(LineType::ExternalItem)->create(['supplier_id' => $s->id]),
        'deleted line' => BookingItem::factory()->ofType(LineType::ExternalItem)->create(['supplier_id' => $s->id])->delete(),
        'payable' => supPayable($s, 10_000),
    };

    expect($s->hasMovements())->toBeTrue();
    supList()->call('canDelete', $s->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-601'));
    supList()->call('delete', $s->id)->assertDispatched('dania-toast', $toast('E-601'));
    expect($s->fresh()->trashed())->toBeFalse();
})->with(['line', 'deleted line', 'payable']);

it('US-031 AC-2 a supplier without a number is saved, and W-601 stays under the empty phone field', function () use ($toast) {
    $form = supForm()->assertSeeHtml('data-w601')->assertDontSeeHtml('data-w601 hidden')->assertSee(msg('W-601'));

    $form->set('name', 'مطبعة الأمل')->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-601'));
    $s = Supplier::sole();
    expect($s->name)->toBe('مطبعة الأمل')->and($s->phone)->toBeNull()->and($s->whatsapp)->toBeNull();

    // opened again: the warning is still there
    supForm(null, [$s->id])->assertSee(msg('W-601'))->assertDontSeeHtml('data-w601 hidden');
    // with a number it is hidden
    supForm(null, [Supplier::factory()->create()->id])->assertSeeHtml('data-w601 hidden');
});

it('US-031 AC-3 the active() scope that BKG-08 and SUP-05 use leaves out disabled and deleted suppliers', function () {
    $on = Supplier::factory()->create();
    Supplier::factory()->inactive()->create();
    Supplier::factory()->create()->delete();

    expect(Supplier::active()->pluck('id')->all())->toBe([$on->id]);
});

/* ---------- SUP-01 ---------- */

it('US-031 the columns: name, what he supplies, number, remaining due and status, sorted by name', function () {
    $b = Supplier::factory()->create(['name' => 'زهور الشمال', 'supplies' => 'ورد', 'phone' => '962791234567']);
    $a = Supplier::factory()->withoutPhone()->inactive()->create(['name' => 'أمل']);

    $list = supList()->assertSee('زهور الشمال')->assertSee('ورد')->assertSee(Phone::format('962791234567'))->assertSee('نشط')->assertSee('معطّل');
    expect(supIds($list))->toBe([$a->id, $b->id]);
    $list->assertSeeHtml('data-row="'.$a->id.'" wire:key="r'.$a->id.'" class="clk dim"');
});

it('US-031 the balance: non-cancelled external stock and purchase payables, minus what was paid', function () {
    $s = Supplier::factory()->create();
    supPayable($s, 40_000, 10_000);
    supPayable($s, 60_000, 0, PayableType::Purchase);
    supPayable($s, 99_000, 0, PayableType::ExternalStock, PayableStatus::Cancelled);
    supPayable($s, 5_000, 0, PayableType::Standalone);
    $none = Supplier::factory()->create();

    expect($s->balance())->toBe(90_000)->and($none->balance())->toBe(0);
    supList()->assertSee(money(90_000));
});

it('US-031 «له متبقٍ» lists only suppliers with a remaining due, and the list sorts by remaining', function () {
    $owed = Supplier::factory()->create(['name' => 'ب']);
    supPayable($owed, 20_000);
    $paid = Supplier::factory()->create(['name' => 'أ']);
    supPayable($paid, 20_000, 20_000, PayableType::Purchase, PayableStatus::Paid);

    $list = supList()->call('openFilters')->set('draft.rem', true)->call('applyFilters');
    expect(supIds($list))->toBe([$owed->id]);

    $sorted = supList()->call('clearFilters')->call('sortBy', 'remaining_fils');
    expect(supIds($sorted))->toBe([$owed->id, $paid->id]);
});

it('US-031 the status filter «نشط» and «معطّل»; no filter at first', function () {
    $on = Supplier::factory()->create(['name' => 'أ']);
    $off = Supplier::factory()->inactive()->create(['name' => 'ب']);

    expect(supIds(supList()))->toBe([$on->id, $off->id]);
    expect(supIds(supList()->call('openFilters')->set('draft.st', ['off'])->call('applyFilters')))->toBe([$off->id]);
});

it('US-031 search by name (any hamza), number and what he supplies', function () {
    $s = Supplier::factory()->create(['name' => 'مؤسسة الفخامة', 'supplies' => 'كراسي وإضاءة', 'phone' => '962795550001']);
    Supplier::factory()->create(['name' => 'غيره']);

    foreach (['مؤسسه الفخامه', '0795550001', 'اضاءه'] as $q) {
        expect(supIds(supList()->set('search', $q)))->toBe([$s->id]);
    }
});

it('US-031 the empty list says «لا يوجد موردون بعد.» with «+ مورد»', function () {
    supList()->assertSee('لا يوجد موردون بعد.')->assertSeeHtml('open-supplier-form');
});

it('US-031 «تعطيل» (after C-603) and «تفعيل»: S-352, S-353 and an audit line each; the history stays', function () use ($toast) {
    $s = Supplier::factory()->create(['name' => 'زهور الشمال']);
    supPayable($s, 30_000);

    supList()->call('setActive', $s->id, false)->assertDispatched('dania-toast', $toast('S-352', ['الاسم' => 'زهور الشمال']));
    expect($s->fresh()->is_active)->toBeFalse()->and($s->fresh()->version)->toBe(2)->and($s->fresh()->balance())->toBe(30_000);

    supList()->call('setActive', $s->id, true)->assertDispatched('dania-toast', $toast('S-353', ['الاسم' => 'زهور الشمال']));
    expect(AuditLog::where('entity_id', $s->id)->whereIn('action', ['disable', 'activate'])->orderBy('id')->get()->map(fn ($l) => [$l->action, $l->changes])->all())
        ->toEqual([
            ['disable', [Audit::row('الحالة', 'نشط', 'معطّل')]],
            ['activate', [Audit::row('الحالة', 'معطّل', 'نشط')]],
        ]);
});

it('US-031 the row menu: C-603 with the name, «اتصال» and «واتساب» only with a number', function () {
    Supplier::factory()->create(['name' => 'زهور الشمال']);
    Supplier::factory()->withoutPhone()->create(['name' => 'بلا رقم']);

    $html = supList()->html();
    expect(substr_count($html, 'data-call '))->toBe(2)->and(substr_count($html, 'data-wa '))->toBe(2)
        ->and($html)->toContain("code: 'C-603'")
        ->and(msg('C-603', ['الاسم' => 'زهور الشمال']))->toBe('تعطيل المورد «زهور الشمال»؟ لن يظهر عند إضافة مخزون خارجي أو أوامر شراء جديدة، ويبقى رصيده وحركاته.')
        ->and(trans('messages.buttons.C-603'))->toBe(['تعطيل', 'تراجع']);
});

it('US-031 «حذف» of a supplier with no movements moves him to the trash with S-002 and one audit line', function () use ($toast) {
    $s = Supplier::factory()->create(['name' => 'مطبعة الأمل']);

    supList()->call('canDelete', $s->id)->assertReturned(true);
    supList()->call('delete', $s->id)->assertDispatched('dania-toast', $toast('S-002'));
    expect($s->fresh()->trashed())->toBeTrue()
        ->and(AuditLog::where('entity_id', $s->id)->where('action', Audit::DELETE)->count())->toBe(1);
});

it('US-031 export «الموردون» adds the due and paid totals and a «الإجمالي» row, with an audit line', function () use ($toast) {
    $s = Supplier::factory()->create(['name' => 'أ', 'supplies' => 'ورد', 'phone' => '962791234567']);
    supPayable($s, 40_000, 10_000);
    Supplier::factory()->withoutPhone()->inactive()->create(['name' => 'ب']);

    $list = supList()->call('export')->assertDispatched('dania-toast', $toast('S-003'));
    expect(supXlsx($list))->toEqual([
        ['الاسم', 'ما يورّده', 'الرقم', 'إجمالي المستحق', 'المدفوع', 'المتبقي', 'الحالة'],
        ['أ', 'ورد', Phone::format('962791234567'), 40, 10, 30, 'نشط'],
        ['ب', '', '', 0, 0, 0, 'معطّل'],
        ['الإجمالي', '', '', 40, 10, 30, ''],
    ])->and(AuditLog::where('action', Audit::EXPORT)->count())->toBe(1);
});

it('US-031 export with nothing matching: E-019', function () use ($toast) {
    supList()->call('export')->assertDispatched('dania-toast', $toast('E-019'));
});

it('US-031 WH is refused SUP-01, SUP-02 and SUP-03 on the server; SA, AD and EM open SUP-01', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $s = Supplier::factory()->create();

    $this->actingAs($wh)->get(route('sup01'))->assertForbidden();
    $this->actingAs($wh)->get(route('sup03', $s))->assertForbidden();
    Livewire::actingAs($wh)->test(SuppliersPage::class)->assertForbidden();
    Livewire::actingAs($wh)->test(SupplierForm::class)->assertForbidden();

    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('sup01'))->assertOk()->assertSee('الموردون');
    }
});

it('US-031 a row opens SUP-03 (the statement built by US-032, no longer a placeholder)', function () {
    $s = Supplier::factory()->create();

    supList()->assertSeeHtml(Js::from(route('sup03', $s->id))->toHtml());
    $this->actingAs($this->em)->get(route('sup03', $s))->assertOk()->assertDontSee('قيد البناء');
});

/* ---------- SUP-02 ---------- */

it('US-031 a new supplier is saved with S-601 and a «إنشاء» line; WhatsApp defaults to the phone', function () use ($toast) {
    supForm()->set('name', ' زهور الشمال ')->set('supplies', 'ورد')->set('phone', '0791234567')->set('notes', 'يفتح العصر')
        ->call('save')->assertHasNoErrors()->assertSet('open', false)
        ->assertDispatched('dania-toast', $toast('S-601'))->assertDispatched('supplier-saved');

    $s = Supplier::sole();
    expect($s->only('name', 'supplies', 'phone', 'whatsapp', 'notes', 'is_active'))->toBe([
        'name' => 'زهور الشمال', 'supplies' => 'ورد', 'phone' => '962791234567', 'whatsapp' => '962791234567', 'notes' => 'يفتح العصر', 'is_active' => true,
    ])->and(AuditLog::where('entity_id', $s->id)->where('action', Audit::CREATE)->count())->toBe(1);
});

it('US-031 «حفظ» checks every field: E-001, E-009, E-002', function () {
    supForm()->call('save')->assertHasErrors(['name'])->assertSee(msg('E-001'));
    supForm()->set('name', str_repeat('ا', 101))->set('supplies', str_repeat('ب', 101))->set('notes', str_repeat('ج', 1001))
        ->set('phone', '123')->set('whatsapp', '0123')->call('save')
        ->assertHasErrors(['name', 'supplies', 'notes', 'phone', 'whatsapp'])
        ->assertSee(msg('E-009', ['الحد' => 100]))->assertSee(msg('E-009', ['الحد' => 1000]))->assertSee(msg('E-002'));
    expect(Supplier::count())->toBe(0);
});

it('US-031 E-014: a name used by another supplier (any hamza and spaces); a supplier in the trash frees it', function () {
    Supplier::factory()->create(['name' => 'مؤسسة الفخامة']);
    supForm()->set('name', ' مؤسسه  الفخامة ')->call('save')->assertHasErrors(['name'])->assertSee(msg('E-014'));

    Supplier::sole()->delete();
    supForm()->set('name', 'مؤسسة الفخامة')->call('save')->assertHasNoErrors();
    expect(Supplier::count())->toBe(1);
});

it('US-031 the supplier keeps his own name when edited', function () {
    $s = Supplier::factory()->create(['name' => 'زهور الشمال']);
    supForm(null, [$s->id])->assertSet('name', 'زهور الشمال')->set('supplies', 'ورد')->call('save')->assertHasNoErrors();
    expect($s->fresh()->supplies)->toBe('ورد');
});

it('US-031 an edit writes one «تعديل» line with each changed field; WhatsApp follows the phone until it is edited', function () {
    $s = Supplier::factory()->create(['name' => 'قديم', 'phone' => '962791111111', 'whatsapp' => '962791111111']);

    supForm(null, [$s->id])->set('name', 'جديد')->set('phone', '0792222222')->set('whatsapp', '0791111111')->set('isActive', false)->call('save');
    $s->refresh();
    expect($s->only('name', 'phone', 'whatsapp', 'is_active'))->toBe(['name' => 'جديد', 'phone' => '962792222222', 'whatsapp' => '962792222222', 'is_active' => false]);

    $line = AuditLog::where('entity_id', $s->id)->where('action', Audit::UPDATE)->sole();
    expect($line->changes)->toEqual([
        Audit::row('الاسم', 'قديم', 'جديد'),
        Audit::row('رقم الهاتف', Phone::format('962791111111'), Phone::format('962792222222')),
        Audit::row('رقم واتساب', Phone::format('962791111111'), Phone::format('962792222222')),
        Audit::row('الحالة', 'نشط', 'معطّل'),
    ]);

    // a WhatsApp number of its own stays
    supForm(null, [$s->id])->set('whatsapp', '0793333333')->call('save');
    supForm(null, [$s->id])->set('phone', '0794444444')->call('save');
    expect($s->fresh()->whatsapp)->toBe('962793333333');
});

it('US-031 nothing changed: no audit line and the version stays', function () {
    $s = Supplier::factory()->create();
    supForm(null, [$s->id])->call('save')->assertHasNoErrors();
    expect($s->fresh()->version)->toBe(1)->and(AuditLog::where('entity_id', $s->id)->where('action', Audit::UPDATE)->count())->toBe(0);
});

it('US-031 E-905 when someone else saved first: the inputs stay', function () use ($toast) {
    $s = Supplier::factory()->create(['name' => 'قديم']);
    $form = supForm($this->ad, [$s->id]);
    $s->update(['notes' => 'غيّرها غيري']);

    $form->set('name', 'جديد')->call('save')->assertDispatched('dania-toast', $toast('E-905'))->assertSet('open', true)->assertSet('name', 'جديد');
    expect($s->fresh()->name)->toBe('قديم');
});

it('US-031 E-904 when the supplier is gone', function () use ($toast) {
    $s = Supplier::factory()->create();
    $s->delete();
    supForm(null, [$s->id])->assertDispatched('dania-toast', $toast('E-904'))->assertSet('open', false);
});

it('US-031 the short mode has name and phone only, saves an active supplier and returns him chosen', function () {
    $form = supForm(null, [null, true, 'bkg08'])
        ->assertSeeHtml('id="name"')->assertSeeHtml('id="phone"')
        ->assertDontSeeHtml('id="supplies"')->assertDontSeeHtml('id="whatsapp"')->assertDontSeeHtml('id="notes"')->assertDontSeeHtml('id="is_active"');

    $form->set('name', 'مورد سريع')->set('phone', '0795556666')->call('save')->assertHasNoErrors();
    $s = Supplier::sole();
    expect($s->only('name', 'phone', 'whatsapp', 'is_active'))->toBe(['name' => 'مورد سريع', 'phone' => '962795556666', 'whatsapp' => '962795556666', 'is_active' => true]);
    $form->assertDispatched('supplier-saved', id: $s->id, picker: 'bkg08');
});

it('US-031 SUP-03 #2 «تعديل» opens the full window for that supplier', function () {
    $s = Supplier::factory()->create(['name' => 'زهور الشمال', 'supplies' => 'ورد']);
    supForm(null, [$s->id, true])->assertSet('short', false)->assertSee('تعديل المورد')->assertSet('supplies', 'ورد')->assertSeeHtml('id="supplies"');
});

/* ---------- shared screens ---------- */

it('US-031 the general search finds a supplier by name and number, and opens SUP-03', function () {
    $s = Supplier::factory()->create(['name' => 'مؤسسة الفخامة', 'phone' => '962791234567']);
    $group = new SupplierGroup;

    $find = fn (string $t) => $group->matching(ArabicText::normalize($t), ArabicText::digits($t), $t)->pluck('id')->all();
    expect($find('مؤسسه'))->toBe([$s->id])
        ->and($find('1234567'))->toBe([$s->id])
        ->and($group->url($s))->toBe(route('sup03', $s));
});

it('US-031 a deleted supplier is in the recycle bin and comes back; a name now used by another is not restored (E-813)', function () {
    $s = Supplier::factory()->create(['name' => 'دانة للتأجير', 'phone' => '962791110005']);
    supList()->call('delete', $s->id);

    $bin = Livewire::actingAs($this->ad)->test(RecycleBinPage::class)
        ->assertSeeHtml('data-row="suppliers:'.$s->id.'"')->assertSee('مورد')->assertSee('دانة للتأجير');
    $bin->set('search', '0791110005')->assertSeeHtml('data-row="suppliers:'.$s->id.'"');

    $other = Supplier::factory()->create(['name' => 'دانة للتأجير']);
    $bin->call('restore', 'suppliers:'.$s->id)->assertDispatched('dania-toast', fn ($e, $p) => $p['kind'] === 'e');
    expect($s->fresh()->trashed())->toBeTrue();

    $other->delete();
    $bin->call('restore', 'suppliers:'.$s->id)->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-808', ['الاسم' => 'دانة للتأجير']));
    expect($s->fresh()->trashed())->toBeFalse();
});
