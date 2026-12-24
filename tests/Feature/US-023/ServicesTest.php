<?php

/*
 * US-023 · CAT-01 الخدمات and CAT-02 نموذج خدمة.
 * The review moved AC-1, AC-2 and AC-4 to US-034-a because booking lines did not exist yet; the FOUNDATION PR has
 * since created booking_items, so they are tested here on lines made by the factory (the BKG-03 search itself
 * comes with US-034-a and uses Service::selectable()).
 */

use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Catalogue\ServiceForm;
use App\Livewire\Catalogue\ServicesPage;
use App\Livewire\Settings\RecycleBinPage;
use App\Models\AuditLog;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Media;
use App\Models\Service;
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
    $this->em = User::factory()->role(Role::EM)->create();
    $this->ad = User::factory()->role(Role::AD)->create();
});

function catList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(ServicesPage::class);
}

function catForm(?Service $s = null, ?User $as = null, array $query = [])
{
    $lw = Livewire::actingAs($as ?? test()->em);
    if ($query) {
        $lw = $lw->withQueryParams($query);
    }

    return $lw->test(ServiceForm::class, $s ? ['service' => $s] : []);
}

/** A filled new-service form: name and both branch prices. */
function catFilled(string $name = 'زفة شعبية', ?User $as = null)
{
    return catForm(as: $as)->set('name', $name)
        ->set('prices.'.test()->souq->id, '100')->set('prices.'.test()->mall->id, '120');
}

function catIds($lw): array
{
    return $lw->instance()->listRows->pluck('id')->all();
}

function catLine(Service $s, int $fils): BookingItem
{
    return BookingItem::factory()->ofType(LineType::Service)->create([
        'ref_id' => $s->id, 'name_snapshot' => $s->name, 'unit_price_fils' => $fils,
    ]);
}

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/* ---------- acceptance criteria ---------- */

it('US-023 AC-1 an inactive service is not offered to the booking forms (active-only scope, A-58)', function () {
    $on = Service::factory()->create(['name' => 'تصوير']);
    Service::factory()->inactive()->create(['name' => 'زفة']);
    $deleted = Service::factory()->create(['name' => 'ضيافة']);
    $deleted->delete();

    expect(Service::selectable()->pluck('id')->all())->toBe([$on->id]);
});

it('US-023 AC-2 a service used in a booking cannot be deleted: E-651, from the list and from the form', function () use ($toast) {
    $s = Service::factory()->withPrices()->create();
    catLine($s, 100_000);

    catList()->call('canDelete', $s->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-651'));
    catList()->call('delete', $s->id)->assertDispatched('dania-toast', $toast('E-651'));
    catForm($s)->call('delete')->assertDispatched('dania-toast', $toast('E-651'));

    expect($s->fresh()->trashed())->toBeFalse();
});

it('US-023 the «is used» check counts lines of deleted bookings too, and only lines of this service', function () {
    $s = Service::factory()->create();
    $other = Service::factory()->create();
    expect($s->isUsed())->toBeFalse();

    catLine($s, 1_000)->delete();
    BookingItem::factory()->ofType(LineType::Kosha)->create(['ref_id' => $other->id]);

    expect($s->isUsed())->toBeTrue()->and($other->isUsed())->toBeFalse();
});

it('US-023 AC-3 «يظهر على الموقع» with no English name: E-001 under the English name', function () {
    catFilled()->set('show_on_website', true)->call('save')
        ->assertHasErrors(['name_en'])->assertSee(msg('E-001'));

    expect(Service::count())->toBe(0);
});

it('US-023 AC-4 a price changed from 100 to 120 leaves the line of an older booking at 100 (BR-034)', function () {
    $s = Service::factory()->withPrices(100_000)->create();
    $line = catLine($s, 100_000);

    catForm($s)->set('prices.'.$this->souq->id, '120')->call('save')->assertHasNoErrors();

    expect($s->fresh()->priceFor($this->souq->id))->toBe(120_000)
        ->and($line->fresh()->unit_price_fils)->toBe(100_000);
});

it('US-023 AC-5 a branch price left empty: E-001 on that price line only', function () {
    catForm()->set('name', 'تصوير')->set('prices.'.$this->souq->id, '100')->call('save')
        ->assertHasErrors(['prices.'.$this->mall->id => 'required'])
        ->assertHasNoErrors(['prices.'.$this->souq->id]);

    expect(Service::count())->toBe(0);
});

it('US-023 AC-6 a name used by another service: E-014, after trimming and the CMP-02 letter folding', function (string $typed) {
    Service::factory()->create(['name' => 'زفّة أفراح']);

    catFilled($typed)->call('save')->assertHasErrors(['name'])->assertSee(msg('E-014'));
})->with(['the same' => 'زفّة أفراح', 'spaces' => '  زفّة   أفراح ', 'hamza and diacritics' => 'زفة افراح']);

it('US-023 a name of a service in the trash can be used again, and a service keeps its own name on edit', function () {
    Service::factory()->create(['name' => 'تصوير'])->delete();
    catFilled('تصوير')->call('save')->assertHasNoErrors();

    $s = Service::firstWhere('name', 'تصوير');
    catForm($s)->set('description_ar', 'وصف')->call('save')->assertHasNoErrors();
});

/* ---------- website settings (review change, FSD 6.7) ---------- */

it('US-023 «يظهر على الموقع» with no photo: E-506 on the photos', function () {
    catFilled()->set('show_on_website', true)->set('name_en', 'Zaffa')->call('save')
        ->assertHasErrors(['photos'])->assertSee(msg('E-506'));
});

it('US-023 the website settings: «ابتداءً من» by default, the lowest branch price as «السعر المعروض»', function () {
    $lw = catFilled()->set('show_on_website', true);
    expect($lw->get('price_display'))->toBe('from')->and($lw->get('display_price'))->toBe('100');

    $lw->set('display_price', '90')->set('prices.'.$this->souq->id, '80');
    expect($lw->get('display_price'))->toBe('90');   // typed: the prices no longer change it
});

it('US-023 «السعر المعروض» shows for «السعر» and «ابتداءً من» and is required then; «إخفاء» hides it', function () {
    $lw = catFilled()->set('show_on_website', true)->set('name_en', 'Zaffa')->set('display_price', '');
    $lw->call('save')->assertHasErrors(['display_price' => 'required']);

    $lw->set('price_display', 'hide')->assertDontSee('السعر المعروض');
    $lw->set('price_display', 'price')->assertSee('السعر المعروض');
});

it('US-023 a service is on the website only when the switch is on and it is active', function () {
    $on = Service::factory()->create(['show_on_website' => true, 'name_en' => 'Photo']);
    Service::factory()->create(['show_on_website' => true, 'is_active' => false]);
    Service::factory()->create(['show_on_website' => false]);
    Service::factory()->create(['show_on_website' => true])->delete();

    expect(Service::onWebsite()->pluck('id')->all())->toBe([$on->id])
        ->and(WebsiteCatalogue::visible()->keys()->all())->toBe(['service:'.$on->id])
        ->and($on->isOnWebsite())->toBeTrue();
});

it('US-023 a new service on the website is saved with its photo, prices and settings: S-651, back to CAT-01', function () {
    $lw = catFilled()->set('show_on_website', true)->set('name_en', 'Zaffa')
        ->set('photoUpload', UploadedFile::fake()->image('z.jpg'))->call('addPhoto', 'photos')
        ->set('price_display', 'price')->call('save')->assertHasNoErrors()->assertRedirect(route('cat01'));

    $s = Service::sole();
    expect($s->only(['name', 'name_en', 'show_on_website', 'price_display', 'display_price_fils', 'is_active']))
        ->toBe(['name' => 'زفة شعبية', 'name_en' => 'Zaffa', 'show_on_website' => true, 'price_display' => 'price', 'display_price_fils' => 100_000, 'is_active' => true])
        ->and($s->priceMap())->toEqual([$this->souq->id => 100_000, $this->mall->id => 120_000])
        ->and(Media::of($s, Service::PHOTOS)->count())->toBe(1)
        ->and(session('toast'))->toBe(['text' => msg('S-651'), 'kind' => 's'])
        ->and(AuditLog::where('entity_type', $s->getMorphClass())->where('action', Audit::CREATE)->count())->toBe(1);
});

/* ---------- branch prices (review change, BR-011) ---------- */

it('US-023 one price line per active branch; a disabled branch keeps its price', function () {
    $s = Service::factory()->withPrices([$this->souq->id => 100_000, $this->mall->id => 120_000])->create();
    $this->mall->update(['is_active' => false]);

    $lw = catForm($s)->assertSee('السعر في فرع السوق')->assertDontSee('السعر في فرع المول');
    $lw->set('prices.'.$this->souq->id, '110')->call('save')->assertHasNoErrors();

    expect($s->fresh()->priceMap())->toEqual([$this->souq->id => 110_000, $this->mall->id => 120_000]);
});

it('US-023 an edit writes one «تعديل» line with each changed field and each branch price, old and new', function () {
    $s = Service::factory()->withPrices(100_000)->create(['name' => 'تصوير']);

    catForm($s)->set('name', 'تصوير فيديو')->set('prices.'.$this->mall->id, '150')->call('save')->assertHasNoErrors();

    $line = AuditLog::where('entity_type', $s->getMorphClass())->where('action', Audit::UPDATE)->sole();
    expect($line->changes)->toEqual([
        Audit::row('الاسم بالعربية', 'تصوير', 'تصوير فيديو'),
        Audit::row('السعر في فرع المول', money(100_000), money(150_000)),
    ])->and($s->fresh()->version)->toBe(2);
});

it('US-023 a price-only edit still bumps the version; nothing changed writes nothing', function () {
    $s = Service::factory()->withPrices(100_000)->create();

    catForm($s)->call('save')->assertHasNoErrors();
    expect($s->fresh()->version)->toBe(1)->and(AuditLog::where('action', Audit::UPDATE)->count())->toBe(0);

    catForm($s->fresh())->set('prices.'.$this->souq->id, '101')->call('save')->assertHasNoErrors();
    expect($s->fresh()->version)->toBe(2)->and(AuditLog::where('action', Audit::UPDATE)->count())->toBe(1);
});

it('US-023 E-905 when someone else saved first: nothing is saved, prices included', function () use ($toast) {
    $s = Service::factory()->withPrices(100_000)->create();
    $lw = catForm($s);
    $s->update(['name' => 'غيرها']);

    $lw->set('prices.'.$this->souq->id, '200')->call('save')->assertDispatched('dania-toast', $toast('E-905'))->assertNoRedirect();

    expect($s->fresh()->priceFor($this->souq->id))->toBe(100_000);
});

it('US-023 W-802 on CAT-01 while an active service has no price for an active branch (US-008 third branch)', function () {
    Service::factory()->withPrices(100_000)->create();
    Service::factory()->inactive()->create();   // inactive: not counted
    catList()->assertDontSee(msg('W-802', ['الفرع' => 'فرع المول']));
    expect(BranchPrices::warning())->toBeNull();

    $third = Branch::create(['name' => 'فرع المدينة', 'sort' => 3]);
    catList()->assertSee(msg('W-802', ['الفرع' => 'فرع المدينة']))->assertSee('سعر فرع المدينة');

    $third->update(['is_active' => false]);
    expect(BranchPrices::warning())->toBeNull();
});

/* ---------- CAT-01 list ---------- */

it('US-023 the list: a price column per active branch, «على الموقع», status; sorted by name; search in both names', function () {
    $a = Service::factory()->withPrices(100_000)->create(['name' => 'تصوير', 'name_en' => 'Photography']);
    $b = Service::factory()->withPrices(50_000)->create(['name' => 'إضاءة']);

    $lw = catList()->assertSee(['سعر فرع السوق', 'سعر فرع المول', 'على الموقع', 'الحالة']);
    expect(catIds($lw))->toBe([$b->id, $a->id]);

    expect(catIds(catList()->set('search', 'photo')))->toBe([$a->id])
        ->and(catIds(catList()->set('search', 'اضاءه')))->toBe([$b->id]);

    $sorted = catList()->set('search', '')->call('sortBy', 'price_'.$this->souq->id);
    expect(catIds($sorted))->toBe([$a->id, $b->id]);   // a first click sorts from the highest
    expect(catIds($sorted->call('sortBy', 'price_'.$this->souq->id)))->toBe([$b->id, $a->id]);
});

it('US-023 the status filter starts at «نشط»; «معطّل» lists the others; «على الموقع» filters', function () {
    $on = Service::factory()->create(['show_on_website' => true]);
    $off = Service::factory()->inactive()->create();

    expect(catIds(catList()))->toBe([$on->id]);
    $lw = catList()->call('clearFilters')->call('openFilters')->set('draft.st', ['off'])->call('applyFilters');
    expect(catIds($lw))->toBe([$off->id]);
    $lw = catList()->call('clearFilters')->call('openFilters')->set('draft.web', 'y')->call('applyFilters');
    expect(catIds($lw))->toBe([$on->id]);
});

it('US-023 the empty list says «لا توجد خدمات بعد.» with «+ خدمة»', function () {
    catList()->assertSee('لا توجد خدمات بعد.')->assertDontSee('لا توجد نتائج مطابقة');
});

it('US-023 «تعطيل» (after C-504) and «تفعيل»: S-352, S-353 and an audit line each', function () use ($toast) {
    $s = Service::factory()->create(['name' => 'تصوير']);
    catList()->assertSee('C-504');

    catList()->call('setActive', $s->id, false)->assertDispatched('dania-toast', $toast('S-352', ['الاسم' => 'تصوير']));
    expect($s->fresh()->is_active)->toBeFalse()->and($s->fresh()->version)->toBe(2);
    catList()->call('setActive', $s->id, true)->assertDispatched('dania-toast', $toast('S-353', ['الاسم' => 'تصوير']));

    expect(AuditLog::where('entity_type', $s->getMorphClass())->whereIn('action', ['disable', 'activate'])->pluck('action')->all())
        ->toBe(['disable', 'activate']);
});

it('US-023 «حذف» of an unused service moves it to the recycle bin with S-002, where it can be restored', function () use ($toast) {
    $s = Service::factory()->withPrices()->create(['name' => 'تصوير']);

    catList()->call('delete', $s->id)->assertDispatched('dania-toast', $toast('S-002'));
    expect($s->fresh()->trashed())->toBeTrue();

    $sa = User::factory()->role(Role::SA)->create();
    Livewire::actingAs($sa)->test(RecycleBinPage::class)->assertSee('تصوير')->call('restore', 'services:'.$s->id);
    expect($s->fresh()->trashed())->toBeFalse()->and($s->fresh()->priceMap())->toHaveCount(2);
});

it('US-023 a deleted service whose name is now used by another is not restored (E-813)', function () {
    $s = Service::factory()->create(['name' => 'تصوير']);
    $s->delete();
    Service::factory()->create(['name' => 'تصوير']);

    $sa = User::factory()->role(Role::SA)->create();
    Livewire::actingAs($sa)->test(RecycleBinPage::class)->call('restore', 'services:'.$s->id);
    expect($s->fresh()->trashed())->toBeTrue();
});

it('US-023 export «الخدمات» has both names, a price per branch, «على الموقع» and the status', function () use ($toast) {
    Service::factory()->withPrices(100_000)->create(['name' => 'تصوير', 'name_en' => 'Photo', 'show_on_website' => true]);

    $lw = catList()->call('export')->assertDispatched('dania-toast', $toast('S-003'));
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
        ['الاسم بالعربية', 'الاسم بالإنجليزية', 'سعر فرع السوق', 'سعر فرع المول', 'على الموقع', 'الحالة'],
        ['تصوير', 'Photo', 100, 100, 'نعم', 'نشط'],
    ]);
});

it('US-023 WH is refused CAT-01 and CAT-02 on the server; SA, AD and EM open them', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh)->get(route('cat01'))->assertForbidden();
    $this->actingAs($wh)->get(route('cat02.new'))->assertForbidden();

    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $u = User::factory()->role($role)->create();
        $this->actingAs($u)->get(route('cat01'))->assertOk()->assertSee('الخدمات');
        $this->actingAs($u)->get(route('cat02.new'))->assertOk()->assertSee('خدمة جديدة');
    }
});

/* ---------- «نسخ» (review change) ---------- */

it('US-023 «نسخ» opens an unsaved form «{الاسم} (نسخة)» with everything filled in, then S-654', function () {
    Storage::disk('media')->put('service/1/a.jpg', 'x');
    $s = Service::factory()->withPrices(100_000)->create(['name' => 'تصوير', 'name_en' => 'Photo', 'show_on_website' => true]);
    $photo = Media::create(['owner_type' => $s->getMorphClass(), 'owner_id' => $s->id, 'collection' => Service::PHOTOS, 'path' => 'service/1/a.jpg', 'sort' => 0, 'uploaded_by' => $this->em->id]);

    $lw = catForm(query: ['copy' => $s->id])->assertSee('نسخة غير محفوظة من «تصوير»');
    expect($lw->get('name'))->toBe('تصوير (نسخة)')->and($lw->get('name_en'))->toBe('Photo')
        ->and($lw->get('prices'))->toEqual([$this->souq->id => '100', $this->mall->id => '100'])
        ->and(Service::count())->toBe(1);

    $lw->call('save')->assertHasNoErrors()->assertRedirect(route('cat01'));

    $copy = Service::firstWhere('name', 'تصوير (نسخة)');
    $copied = Media::of($copy, Service::PHOTOS)->sole();
    expect(session('toast'))->toBe(['text' => msg('S-654', ['الاسم' => 'تصوير (نسخة)']), 'kind' => 's'])
        ->and($copy->priceMap())->toEqual([$this->souq->id => 100_000, $this->mall->id => 100_000])
        ->and($copied->id)->not->toBe($photo->id)
        ->and($copied->path)->not->toBe($photo->path)
        ->and(Storage::disk('media')->exists($copied->path))->toBeTrue()
        ->and(Media::of($s, Service::PHOTOS)->sole()->id)->toBe($photo->id);
});

it('US-023 the audit trail names a service and opens its form', function () {
    $s = Service::factory()->create(['name' => 'تصوير']);
    $line = AuditLog::where('entity_type', $s->getMorphClass())->sole();

    expect(AuditTrail::typeLabel($line->entity_type))->toBe('خدمة')
        ->and(AuditTrail::url($line))->toBe(route('cat02', $s->id));
});
