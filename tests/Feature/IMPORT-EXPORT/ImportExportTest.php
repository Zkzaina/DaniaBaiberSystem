<?php

/*
 * «استيراد» beside «تصدير» (Leen, 30-12-2026): the five lists SET-08 can import link to it with their kind chosen, and
 * SET-08 exports the records of a kind in the template's columns, so the file can be uploaded again.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Settings\ImportPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\ImportJob;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\StockLocation;
use App\Models\User;
use App\Support\Audit;
use App\Support\Imports\ImportFile;
use App\Support\Imports\Imports;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->manager = User::factory()->role(Role::AD)->create();
});

/** The exported file of a kind, read back as SET-08 reads an upload (the header first). */
function exportedKind(string $kind): array
{
    $page = Livewire::actingAs(test()->manager)->test(ImportPage::class)->call('pick', $kind)->call('export');
    $path = tempnam(sys_get_temp_dir(), 'exp');
    file_put_contents($path, base64_decode($page->effects['download']['content']));

    return array_values(ImportFile::read($path, 100));
}

test('IMPORT-EXPORT every list with an import has «استيراد» beside «تصدير», for the manager only', function (string $url, string $kind) {
    $this->actingAs($this->manager)->get($url)->assertOk()
        ->assertSeeInOrder(['data-export', 'settings/import?type='.$kind, 'استيراد'], false);

    $this->actingAs(User::factory()->role(Role::EM)->create())->get($url)->assertOk()
        ->assertSee('data-export', false)->assertDontSee('data-import-list', false);
})->with([
    ['/bookings', 'bookings'], ['/customers', 'customers'], ['/freelancers', 'freelancers'],
    ['/stock/items', 'items'], ['/stock/products', 'products'],
]);

test('IMPORT-EXPORT «استيراد» opens SET-08 with the kind chosen; an unknown kind opens it from the start', function () {
    $this->actingAs($this->manager);
    Livewire::withQueryParams(['type' => 'items'])->test(ImportPage::class)->assertSet('type', 'items')->assertSet('step', 2)->assertSee('تنزيل القالب');
    Livewire::withQueryParams(['type' => 'xx'])->test(ImportPage::class)->assertSet('type', '')->assertSet('step', 1);
    Livewire::withQueryParams(['type' => ['a']])->test(ImportPage::class)->assertSet('step', 1);
});

test('IMPORT-EXPORT exporting nothing says so, and an export is written in the audit trail', function () {
    Livewire::actingAs($this->manager)->test(ImportPage::class)->call('export')->assertHasErrors('type')
        ->call('pick', 'customers')->call('export')
        ->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-019'))->assertNoFileDownloaded();

    Customer::factory()->create();
    exportedKind('customers');
    expect(AuditLog::where('action', Audit::EXPORT)->count())->toBe(1);
});

test('IMPORT-EXPORT the exported files pass the import check once the records are gone', function () {
    $a = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $b = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $place = StockLocation::where('branch_id', $a->id)->sole();
    Customer::factory()->create(['name' => '=1+1', 'phone' => '962791111111', 'whatsapp' => '962791111111', 'source' => 'instagram']);
    $freelancer = Freelancer::factory()->create(['name' => 'أم خالد', 'whatsapp' => '962792222222', 'is_active' => true]);
    $freelancer->roles()->sync([FreelancerRole::firstOrCreate(['name' => 'طبالة'], ['sort' => 1, 'is_active' => true])->id]);
    $item = InventoryItem::factory()->create(['name' => 'كرسي', 'quantity' => 12, 'is_rentable' => false, 'location_id' => $place->id]);
    $product = Product::factory()->create(['name' => 'علبة', 'kind' => 'ready', 'quantity' => 5, 'avg_cost_fils' => 1800, 'location_id' => $place->id]);
    foreach ([$item, $product] as $record) {
        $record->savePrices([$a->id => 2500, $b->id => 1234000]);
    }

    $files = [];
    foreach (['customers', 'freelancers', 'items', 'products'] as $kind) {
        $files[$kind] = exportedKind($kind);
        expect($files[$kind][0])->toBe(Imports::make($kind)->columns())->and($files[$kind])->toHaveCount(2);
    }
    expect($files['customers'][1])->toBe(['=1+1', '079 111 1111', '079 111 1111', Customer::sole()->area ?? '', 'إنستغرام', Customer::sole()->notes ?? ''])
        ->and(array_slice($files['items'][1], 2))->toBe(['فرع السوق', '12', '2.5', '1234', 'لا'])
        ->and(array_slice($files['products'][1], 2))->toBe(['جاهز', 'فرع السوق', '5', '1.8', '2.5', '1234']);

    Customer::query()->forceDelete();
    Freelancer::query()->forceDelete();
    InventoryItem::query()->forceDelete();
    Product::query()->forceDelete();
    foreach ($files as $kind => $rows) {
        $seen = [];
        expect(Imports::make($kind)->check($rows[1], $seen))->toBe([], $kind);
    }
});

test('IMPORT-EXPORT upcoming bookings: confirmed, from today on, with their catalogue lines', function () {
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $type = EventType::firstOrCreate(['name' => 'عرس'], ['sort' => 1, 'is_active' => true]);
    $service = Service::factory()->create(['name' => 'زفة نسائية']);
    $day = CarbonImmutable::today('Asia/Amman')->addDays(5);
    $make = fn (array $over = []) => Booking::factory()->create([
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'branch_id' => $branch->id, 'event_type_id' => $type->id,
        'customer_id' => Customer::factory()->create(['phone' => null, 'name' => 'رهف'])->id, 'event_date' => $day->toDateString(),
        'starts_at' => $day->setTime(19, 0), 'ends_at' => $day->setTime(23, 0), 'venue' => 'قاعة', 'final_price_fils' => 650500,
        'responsible_user_id' => $this->manager->id, ...$over,
    ]);
    $b = $make();
    $b->items()->create(['line_type' => 'service', 'ref_id' => $service->id, 'name_snapshot' => $service->name, 'qty' => 2, 'unit_price_fils' => 0, 'total_fils' => 0, 'sort_order' => 1]);
    $b->items()->create(['line_type' => 'other_request', 'name_snapshot' => 'أجرة نقل', 'qty' => 1, 'unit_price_fils' => 0, 'total_fils' => 0, 'sort_order' => 2]);
    $make(['status' => BookingStatus::Draft]);
    $make(['event_date' => $day->subDays(9)->toDateString(), 'starts_at' => $day->subDays(9), 'ends_at' => null]);

    $file = exportedKind('bookings');
    expect($file)->toHaveCount(2)
        ->and($file[1])->toBe(['مناسبة', 'عرس', $branch->name, 'رهف', '', $day->format('d/m/Y'), '7:00 م', '11:00 م', 'قاعة', '650.5', '0', 'زفة نسائية × 2', $this->manager->name]);
    $seen = [];
    expect(Imports::make('bookings')->check($file[1], $seen))->toBe([]);
});

test('IMPORT-EXPORT a booking row typed the way people type it is understood', function () {
    $a = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $wedding = EventType::firstOrCreate(['name' => 'عرس'], ['sort' => 1, 'is_active' => true]);
    EventType::firstOrCreate(['name' => 'تخرج'], ['sort' => 2, 'is_active' => true]);
    $date = CarbonImmutable::today('Asia/Amman')->addMonth()->format('d/m/Y');
    $kind = Imports::make('bookings');
    $kind->user = $this->manager;
    $row = ['عرس', 'مناسبة', 'السوق', 'لانا احمد', '795236418', $date, '7:00م', '10:00م', 'القناطر', '800دينار', '50 د.أ', 'لا يوجد', '-'];
    $seen = [];
    expect($kind->check($row, $seen))->toBe([]);

    $kind->commit($row);
    $b = Booking::sole();
    expect([$b->type, $b->event_type_id, $b->branch_id, $b->final_price_fils, $b->paid_fils, $b->responsible_user_id, $b->items()->count()])
        ->toBe([BookingType::Event, $wedding->id, $a->id, 800000, 50000, $this->manager->id, 0]);

    // the event type written twice is an event; two different ones, or one alone, are asked about
    expect($kind->check(array_replace($row, [1 => 'عرس']), $seen))->toBe([])
        ->and($kind->check(array_replace($row, [1 => 'تخرج']), $seen))->toBe([[0, msg('IMP-ONEOF', ['القيمة' => 'عرس', 'الخيارات' => 'مناسبة، تأجير'])]])
        ->and($kind->check(array_replace($row, [1 => '']), $seen))->toHaveCount(1)
        ->and($kind->check(array_replace($row, [2 => 'الشرق']), $seen))->toBe([[2, msg('IMP-ONEOF', ['القيمة' => 'الشرق', 'الخيارات' => 'فرع السوق، فرع المول'])]])
        ->and($kind->check(array_replace($row, [2 => '']), $seen))->toBe([[2, msg('E-001')]]);
});

test('IMPORT-EXPORT after the import the page links to the bookings made, and to the list of any other kind', function () {
    Storage::fake('imports');
    Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    EventType::firstOrCreate(['name' => 'عرس'], ['sort' => 1, 'is_active' => true]);
    $date = CarbonImmutable::today('Asia/Amman')->addMonth()->format('d/m/Y');
    $upload = function (string $kind, array $rows) {
        $path = tempnam(sys_get_temp_dir(), 'imp');
        ImportFile::template(Imports::make($kind), $path, $rows);
        $file = UploadedFile::fake()->createWithContent('ملف.xlsx', file_get_contents($path));

        return Livewire::actingAs($this->manager)->test(ImportPage::class)->call('pick', $kind)->call('next')->call('next')->set('file', $file)->call('import')->assertSet('step', 5);
    };

    $row = fn (string $branch) => ['مناسبة', 'عرس', $branch, 'لانا', '0795236418', $date, '19:00', '22:00', 'القناطر', '800', '50', '', ''];
    $page = $upload('bookings', [$row('السوق'), $row('الشرق')]);
    $b = Booking::sole();
    expect(ImportJob::sole()->record_ids)->toBe([$b->id]);
    $page->assertSee($b->number)->assertSeeHtml('href="'.route('bkg07', $b).'"')->assertSeeHtml('quick=up')->assertSee('عرض الحجوزات');

    $upload('customers', [['هبة', '0791111111', '', '', '', '']])
        ->assertDontSeeHtml('data-made')->assertSeeHtml('href="'.url('/customers').'"')->assertSee('عرض العملاء');
});
