<?php

/*
 * US-024 · CAT-03 الكوشات and CAT-04 نموذج كوشة وخياراتها.
 * The review moved AC-3 to US-034-a (BKG-03 lines) and AC-4 to US-054 (warehouse prep tasks). What this story owes
 * them is tested here: Kosha::optionLists() (the kosha's own groups, in order, each with its options) and the
 * location «المستودع» stored with the kosha (A-68, A-70).
 */

use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Catalogue\KoshaForm;
use App\Livewire\Catalogue\KoshasPage;
use App\Livewire\Settings\RecycleBinPage;
use App\Models\AuditLog;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Kosha;
use App\Models\KoshaOptionGroup;
use App\Models\Media;
use App\Models\StockLocation;
use App\Models\User;
use App\Support\Audit;
use App\Support\AuditTrail;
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

function kshList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(KoshasPage::class);
}

function kshForm(?Kosha $k = null, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(KoshaForm::class, $k ? ['kosha' => $k] : []);
}

/** A filled new-kosha form: name, both branch prices, and one option in each suggested group. */
function kshFilled(string $name = 'كوشة الورد الأبيض')
{
    return kshForm()->set('name', $name)
        ->set('prices.'.test()->souq->id, '250')->set('prices.'.test()->mall->id, '275')
        ->set('groups.g1.values.v2', 'تراثي')->set('groups.g3.values.v4', 'أبيض وذهبي')->set('groups.g5.values.v6', 'ورد أبيض');
}

function kshIds($lw): array
{
    return $lw->instance()->listRows->pluck('id')->all();
}

/** The key of the group at a position, or of an option at a position in it (fields are bound by key: groups.g{key}). */
function kshKey($lw, int $group, ?int $value = null): int
{
    $g = $lw->get('groupOrder')[$group];

    return $value === null ? $g : $lw->get('groups')['g'.$g]['order'][$value];
}

/** The group names, then each group's option texts, in the order shown. */
function kshNames($lw): array
{
    return array_map(fn ($k) => $lw->get('groups')['g'.$k]['name'], $lw->get('groupOrder'));
}

function kshTexts($lw): array
{
    return array_map(fn ($k) => array_map(fn ($v) => $lw->get('groups')['g'.$k]['values']['v'.$v], $lw->get('groups')['g'.$k]['order']), $lw->get('groupOrder'));
}

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/* ---------- acceptance criteria ---------- */

it('US-024 AC-1 the group «الألوان» has no options: E-653 on «حفظ», and nothing is saved', function () {
    kshFilled()->set('groups.g3.values.v4', '  ')->call('save')
        ->assertHasErrors(['groups.g3.values'])->assertSee(msg('E-653'))->assertSeeHtml('id="groups.g3.values-error"');
    expect(Kosha::count())->toBe(0);

    // a group whose only option field was removed
    $lw = kshFilled();
    $lw->call('removeValue', kshKey($lw, 1), kshKey($lw, 1, 0))->call('save')->assertHasErrors(['groups.g3.values']);
});

it('US-024 AC-2 two groups with the same name in one kosha: E-652 on the second', function () {
    $lw = kshFilled()->call('addGroup')->set('groups.g7.name', ' الثيمة ')->set('groups.g7.values.v8', 'ملكي');
    $lw->call('save')->assertHasErrors(['groups.g7.name'])->assertHasNoErrors(['groups.g1.name'])->assertSee(msg('E-652'));
    expect(Kosha::count())->toBe(0);
});

it('US-024 AC-3 (moved to US-034-a) a kosha with three groups gives BKG-03 three option lists, in its order', function () {
    $k = Kosha::factory()->withGroups(['الثيمة' => ['تراثي', 'عصري'], 'الألوان' => ['أحمر وذهبي'], 'الورد' => ['ورد أحمر', 'ورد أبيض']])->create();

    expect($k->optionLists())->toBe(['الثيمة' => ['تراثي', 'عصري'], 'الألوان' => ['أحمر وذهبي'], 'الورد' => ['ورد أحمر', 'ورد أبيض']]);
});

it('US-024 AC-4 (moved to US-054) the location: «المستودع» by default, or a branch; the warehouse tasks read location_id', function () {
    kshFilled()->call('save')->assertHasNoErrors();
    expect(Kosha::sole()->location_id)->toBe($this->wh->id);

    $lw = kshForm();
    expect(array_values($lw->instance()->locations()))->toBe(['فرع السوق', 'فرع المول', 'المستودع']);
    kshFilled('كوشة الذهبي')->set('location_id', (string) $this->souq->stockLocation->id)->call('save')->assertHasNoErrors();
    expect(Kosha::firstWhere('name', 'كوشة الذهبي')->location_id)->toBe($this->souq->stockLocation->id);
});

/* ---------- CAT-04 ---------- */

it('US-024 a new kosha opens with «الثيمة» «الألوان» «الورد», each with one empty option', function () {
    $lw = kshForm()->assertSee('مجموعات الخيارات');
    expect(kshNames($lw))->toBe(['الثيمة', 'الألوان', 'الورد'])
        ->and(kshTexts($lw))->toBe([[''], [''], ['']])
        ->and($lw->get('location_id'))->toBe((string) $this->wh->id)->and($lw->get('is_active'))->toBeTrue();
});

it('US-024 «حفظ» saves the kosha with its groups, options, prices: S-652, back to CAT-03', function () {
    $lw = kshFilled();
    $lw->call('addValue', kshKey($lw, 0))->set('groups.g1.values.v7', 'عصري')
        ->call('addValue', kshKey($lw, 2))   // an empty option field is left out
        ->call('save')->assertHasNoErrors()->assertRedirect(route('cat03'));

    $k = Kosha::sole();
    expect($k->only(['name', 'location_id', 'is_active']))->toBe(['name' => 'كوشة الورد الأبيض', 'location_id' => $this->wh->id, 'is_active' => true])
        ->and($k->optionLists())->toBe(['الثيمة' => ['تراثي', 'عصري'], 'الألوان' => ['أبيض وذهبي'], 'الورد' => ['ورد أبيض']])
        ->and($k->priceMap())->toEqual([$this->souq->id => 250_000, $this->mall->id => 275_000])
        ->and(session('toast'))->toBe(['text' => msg('S-652'), 'kind' => 's'])
        ->and(AuditLog::where('entity_type', $k->getMorphClass())->where('action', Audit::CREATE)->count())->toBe(1);
});

it('US-024 «+ مجموعة» adds an empty group; «×» removes a group (after C-651 in the page) and an option', function () {
    $lw = kshFilled()->call('addGroup');
    expect(kshNames($lw))->toBe(['الثيمة', 'الألوان', 'الورد', '']);
    $lw->assertSeeHtml('C-651')->call('save')->assertHasErrors(['groups.g7.name', 'groups.g7.values']);

    $lw->call('removeGroup', kshKey($lw, 3))->call('removeGroup', kshKey($lw, 0));
    expect(kshNames($lw))->toBe(['الألوان', 'الورد']);
    $lw->call('save')->assertHasNoErrors();
    expect(Kosha::sole()->optionLists())->toBe(['الألوان' => ['أبيض وذهبي'], 'الورد' => ['ورد أبيض']])
        ->and(msg('C-651', ['الاسم' => 'الثيمة']))->toBe('حذف مجموعة «الثيمة» وخياراتها؟ لا تتأثر الحجوزات السابقة.')
        ->and(__('messages.buttons.C-651'))->toBe(['حذف', 'تراجع']);
});

it('US-024 a kosha may have no groups at all: it is then added to bookings without options', function () {
    $lw = kshFilled();
    foreach ([0, 0, 0] as $i) {
        $lw->call('removeGroup', kshKey($lw, $i));
    }
    $lw->assertSee('لا توجد مجموعات. الكوشة تُضاف للحجز دون خيارات.')->call('save')->assertHasNoErrors();
    expect(Kosha::sole()->optionLists())->toBe([]);
});

it('US-024 dragging reorders groups and options; the order is saved as shown (BKG-03 uses it)', function () {
    $lw = kshFilled();
    $lw->call('addValue', kshKey($lw, 0))->set('groups.g1.values.v7', 'عصري');
    $lw->call('reorderValues', kshKey($lw, 0), [kshKey($lw, 0, 1), kshKey($lw, 0, 0)])
        ->call('reorderGroups', [kshKey($lw, 2), kshKey($lw, 0), kshKey($lw, 1)])
        ->call('save')->assertHasNoErrors();

    expect(Kosha::sole()->optionLists())->toBe(['الورد' => ['ورد أبيض'], 'الثيمة' => ['عصري', 'تراثي'], 'الألوان' => ['أبيض وذهبي']])
        ->and(KoshaOptionGroup::orderBy('sort')->pluck('sort')->all())->toBe([1, 2, 3]);
});

it('US-024 group and option rules: E-001 for an empty name, E-009 over 50, E-652 for a repeated option', function () {
    kshFilled()->set('groups.g1.name', '')->call('save')->assertHasErrors(['groups.g1.name'])->assertSee(msg('E-001'));
    kshFilled()->set('groups.g1.name', str_repeat('ث', 51))->call('save')->assertHasErrors(['groups.g1.name'])->assertSee(msg('E-009', ['الحد' => 50]));
    kshFilled()->set('groups.g3.values.v4', str_repeat('ل', 51))->call('save')->assertHasErrors(['groups.g3.values'])->assertSee(msg('E-009', ['الحد' => 50]));

    $lw = kshFilled();
    $lw->call('addValue', kshKey($lw, 2))->set('groups.g5.values.v7', ' ورد أبيض ')->call('save')
        ->assertHasErrors(['groups.g5.values'])->assertSee(msg('E-652'));
    expect(Kosha::count())->toBe(0);
});

it('US-024 «حفظ» checks every other field: E-001 for the name and an empty price, E-004, E-009, E-014', function () {
    kshForm()->set('prices.'.$this->souq->id, '-1')->set('description_ar', str_repeat('ب', 1001))->call('save')
        ->assertHasErrors(['name', 'prices.'.$this->souq->id, 'prices.'.$this->mall->id, 'description_ar', 'groups.g1.values'])
        ->assertSee(msg('E-001'))->assertSee(msg('E-004'))->assertSee(msg('E-009', ['الحد' => 1000]));

    Kosha::factory()->create(['name' => 'كوشة الورد']);
    kshFilled(' كوشه  الورد ')->call('save')->assertHasErrors(['name'])->assertSee(msg('E-014'));
});

it('US-024 the website: E-001 for the English name, E-506 for the photo; with both it is saved and offered to the website', function () {
    kshFilled()->set('show_on_website', true)->call('save')->assertHasErrors(['name_en', 'photos'])->assertSee(msg('E-506'));

    $lw = kshFilled()->set('show_on_website', true)->set('name_en', 'White Rose Kosha');
    expect($lw->get('price_display'))->toBe('from')->and($lw->get('display_price'))->toBe('250');
    $lw->set('photoUpload', UploadedFile::fake()->image('k.jpg'))->call('addPhoto', 'photos')->call('save')->assertHasNoErrors();

    $k = Kosha::sole();
    expect($k->only(['show_on_website', 'display_price_fils']))->toBe(['show_on_website' => true, 'display_price_fils' => 250_000])
        ->and(Media::of($k, Kosha::PHOTOS)->count())->toBe(1)
        ->and(WebsiteCatalogue::$sources['kosha'])->toBe(['كوشة', Kosha::class])
        ->and(Kosha::onWebsite()->pluck('id')->all())->toBe([$k->id]);
});

it('US-024 an edit writes one «تعديل» line with each changed field, group, option and price; the version goes up', function () {
    $k = Kosha::factory()->withPrices(100_000)->withGroups(['الثيمة' => ['تراثي'], 'الألوان' => ['أحمر'], 'الورد' => ['ورد أحمر']])->create(['name' => 'قديمة']);

    kshForm($k)->call('save')->assertHasNoErrors();
    expect($k->fresh()->version)->toBe(1)->and(AuditLog::where('entity_type', $k->getMorphClass())->where('action', Audit::UPDATE)->count())->toBe(0);

    $lw = kshForm($k)->set('name', 'جديدة')->set('location_id', (string) $this->mall->stockLocation->id)->set('prices.'.$this->souq->id, '120')
        ->set('groups.g3.values.v4', 'أحمر وذهبي');
    $lw->call('removeGroup', kshKey($lw, 2))->call('addGroup')->set('groups.g7.name', 'الإضاءة')->set('groups.g7.values.v8', 'ذهبية')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('cat03'));

    $line = AuditLog::where('entity_type', $k->getMorphClass())->where('action', Audit::UPDATE)->sole();
    expect($line->changes)->toEqual([
        Audit::row('الاسم بالعربية', 'قديمة', 'جديدة'),
        Audit::row('الموقع', 'المستودع', $this->mall->stockLocation->name),
        Audit::row('مجموعة «الألوان»', 'أحمر', 'أحمر وذهبي'),
        Audit::row('مجموعة «الورد»', 'ورد أحمر', Audit::NONE),
        Audit::row('مجموعة «الإضاءة»', Audit::NONE, 'ذهبية'),
        Audit::row('السعر في فرع السوق', money(100_000), money(120_000)),
    ])->and($k->fresh()->version)->toBe(2)
        ->and($k->fresh()->optionLists())->toBe(['الثيمة' => ['تراثي'], 'الألوان' => ['أحمر وذهبي'], 'الإضاءة' => ['ذهبية']]);
});

it('US-024 only a new order of the groups is one «ترتيب المجموعات» row', function () {
    $k = Kosha::factory()->withPrices()->withGroups(['الثيمة' => ['تراثي'], 'الورد' => ['ورد']])->create();

    $lw = kshForm($k);
    $lw->call('reorderGroups', [kshKey($lw, 1), kshKey($lw, 0)])->call('save')->assertHasNoErrors();
    expect(AuditLog::where('entity_type', $k->getMorphClass())->where('action', Audit::UPDATE)->sole()->changes)
        ->toEqual([Audit::row('ترتيب المجموعات', 'الثيمة، الورد', 'الورد، الثيمة')]);
});

it('US-024 E-905 when someone else saved first: the groups stay as they were', function () use ($toast) {
    $k = Kosha::factory()->withPrices()->withGroups(['الثيمة' => ['تراثي']])->create();
    $lw = kshForm($k);
    $k->update(['name_en' => 'Changed']);

    $lw->set('groups.g1.values.v2', 'عصري')->call('save')->assertDispatched('dania-toast', $toast('E-905'));
    expect($k->fresh()->optionLists())->toBe(['الثيمة' => ['تراثي']]);
});

it('US-024 «نسخ» opens an unsaved copy with the groups and options; saving says S-654', function () {
    $k = Kosha::factory()->withPrices(90_000)->withGroups(['الثيمة' => ['تراثي', 'عصري']])->create(['name' => 'كوشة الذهبي']);

    $lw = Livewire::actingAs($this->em)->withQueryParams(['copy' => $k->id])->test(KoshaForm::class)
        ->assertSee('نسخة غير محفوظة من «كوشة الذهبي»');
    expect($lw->get('name'))->toBe('كوشة الذهبي (نسخة)');
    $lw->call('save')->assertHasNoErrors();

    $copy = Kosha::where('name', 'كوشة الذهبي (نسخة)')->sole();
    expect($copy->optionLists())->toBe(['الثيمة' => ['تراثي', 'عصري']])
        ->and($k->fresh()->optionLists())->toBe(['الثيمة' => ['تراثي', 'عصري']])
        ->and(session('toast'))->toBe(['text' => msg('S-654', ['الاسم' => 'كوشة الذهبي (نسخة)']), 'kind' => 's']);
});

it('US-024 a kosha used in a booking cannot be deleted: E-651, from the list and from the form', function () use ($toast) {
    $k = Kosha::factory()->withPrices()->create();
    BookingItem::factory()->ofType(LineType::Kosha)->create(['ref_id' => $k->id, 'name_snapshot' => $k->name]);

    kshList()->call('canDelete', $k->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-651'));
    kshForm($k)->call('delete')->assertDispatched('dania-toast', $toast('E-651'));
    expect($k->fresh()->trashed())->toBeFalse();
});

/* ---------- CAT-03 ---------- */

it('US-024 the list: location, number of groups, a price per branch, website and status; sort by groups; search both names', function () {
    $a = Kosha::factory()->withPrices(250_000)->withGroups()->create(['name' => 'كوشة الورد الأبيض', 'name_en' => 'White Rose']);
    $b = Kosha::factory()->withPrices(300_000)->withGroups(['الثيمة' => ['ملكي']])->create(['name' => 'كوشة الذهبي', 'location_id' => $this->souq->stockLocation->id]);

    kshList()->assertSee('كوشة الورد الأبيض')->assertSee('White Rose')->assertSee('المستودع')->assertSee('فرع السوق')
        ->assertSee('مجموعات الخيارات')->assertSee(money(300_000))->assertSeeHtml('data-groups-count>3</td>');
    expect(kshIds(kshList()->call('sortBy', 'groups_count')))->toBe([$a->id, $b->id])
        ->and(kshIds(kshList()->set('search', 'white')))->toBe([$a->id]);
});

it('US-024 filters: «الحالة» starting at «نشط», «الموقع», «على الموقع»', function () {
    $souq = Kosha::factory()->create(['location_id' => $this->souq->stockLocation->id]);
    $web = Kosha::factory()->create(['show_on_website' => true, 'name_en' => 'X']);
    $off = Kosha::factory()->inactive()->create();

    expect(kshIds(kshList()))->toEqualCanonicalizing([$souq->id, $web->id]);
    $f = fn (string $key, $value) => kshIds(kshList()->call('clearFilters')->call('openFilters')->set("draft.$key", $value)->call('applyFilters'));
    expect($f('loc', [(string) $this->souq->stockLocation->id]))->toBe([$souq->id])
        ->and($f('web', 'y'))->toBe([$web->id])
        ->and($f('st', ['off']))->toBe([$off->id]);
});

it('US-024 the empty list says «لا توجد كوشات بعد.»', function () {
    kshList()->assertSee('لا توجد كوشات بعد.');
});

it('US-024 the row menu has «تعديل» and «نسخ»; «تعطيل» (after C-504) and «تفعيل» say S-352 and S-353', function () use ($toast) {
    $k = Kosha::factory()->create(['name' => 'كوشة التراث']);

    kshList()->assertSeeHtml(e(route('cat04', $k->id)))->assertSeeHtml(e(route('cat04.new', ['copy' => $k->id])));
    kshList()->call('setActive', $k->id, false)->assertDispatched('dania-toast', $toast('S-352', ['الاسم' => 'كوشة التراث']));
    kshList()->call('setActive', $k->id, true)->assertDispatched('dania-toast', $toast('S-353', ['الاسم' => 'كوشة التراث']));
});

it('US-024 «حذف» of an unused kosha: S-002, then it is in the recycle bin and comes back with its groups', function () use ($toast) {
    $k = Kosha::factory()->withGroups(['الثيمة' => ['تراثي']])->create(['name' => 'كوشة الياسمين']);

    kshList()->call('delete', $k->id)->assertDispatched('dania-toast', $toast('S-002'));
    expect($k->fresh()->trashed())->toBeTrue();

    Livewire::actingAs(User::factory()->role(Role::AD)->create())->test(RecycleBinPage::class)
        ->assertSeeHtml('data-row="koshas:'.$k->id.'"')->assertSee('كوشة')
        ->call('restore', 'koshas:'.$k->id)->assertDispatched('dania-toast', $toast('S-808', ['الاسم' => 'كوشة الياسمين']));
    expect($k->fresh()->trashed())->toBeFalse()->and($k->fresh()->optionLists())->toBe(['الثيمة' => ['تراثي']]);
});

it('US-024 export «الكوشات»: the groups with their options after the location', function () use ($toast) {
    Kosha::factory()->withPrices(250_000)->withGroups(['الثيمة' => ['تراثي', 'عصري'], 'الورد' => ['ورد أبيض']])
        ->create(['name' => 'كوشة الورد', 'name_en' => 'Rose']);

    $lw = kshList()->call('export')->assertDispatched('dania-toast', $toast('S-003'));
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
        ['الاسم', 'الاسم بالإنجليزية', 'الموقع', 'مجموعات الخيارات', 'سعر فرع السوق', 'سعر فرع المول', 'على الموقع', 'الحالة'],
        ['كوشة الورد', 'Rose', 'المستودع', 'الثيمة: تراثي، عصري | الورد: ورد أبيض', 250, 250, 'لا', 'نشط'],
    ]);
});

it('US-024 W-802 counts koshas too', function () {
    Kosha::factory()->withPrices([$this->souq->id => 100_000])->create();

    expect(BranchPrices::warning())->toBe(msg('W-802', ['الفرع' => 'فرع المول']));
    kshList()->assertSee(msg('W-802', ['الفرع' => 'فرع المول']));
});

it('US-024 WH is refused CAT-03 and CAT-04 on the server; SA, AD and EM open them', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $k = Kosha::factory()->withPrices()->create();
    $this->actingAs($wh)->get(route('cat03'))->assertForbidden();
    $this->actingAs($wh)->get(route('cat04.new'))->assertForbidden();
    $this->actingAs($wh)->get(route('cat04', $k->id))->assertForbidden()->assertDontSee($k->name);
    Livewire::actingAs($wh)->test(KoshasPage::class)->assertForbidden();
    Livewire::actingAs($wh)->test(KoshaForm::class, ['kosha' => $k])->assertForbidden();

    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $u = User::factory()->role($role)->create();
        $this->actingAs($u)->get(route('cat03'))->assertOk()->assertSee('الكوشات');
        $this->actingAs($u)->get(route('cat04.new'))->assertOk()->assertSee('كوشة جديدة');
    }
});

it('US-024 the audit trail names a kosha and opens its form', function () {
    $k = Kosha::factory()->create();
    $line = AuditLog::where('entity_type', $k->getMorphClass())->sole();

    expect(AuditTrail::typeLabel($line->entity_type))->toBe('كوشة')->and(AuditTrail::url($line))->toBe(route('cat04', $k->id));
});
