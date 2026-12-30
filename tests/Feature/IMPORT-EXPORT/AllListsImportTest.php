<?php

/*
 * «استيراد» on every list whose records a person types (Leen, 30-12-2026): suppliers, services, koshas, packages,
 * purchase orders, standalone income and expenses, and the reference lists.
 */

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Settings\ImportPage;
use App\Livewire\Settings\ReferenceListsPage;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\CostumeColor;
use App\Models\EventType;
use App\Models\ImportJob;
use App\Models\Kosha;
use App\Models\Notification;
use App\Models\OrganizationCategory;
use App\Models\Package;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Service;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\Imports\ImportFile;
use App\Support\Imports\Imports;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('imports');
    $this->travelTo(CarbonImmutable::parse('2026-12-30 15:00', 'Asia/Amman'));
    $this->manager = User::factory()->role(Role::AD)->create();
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
});

/** Uploads the rows through SET-08 and imports the valid ones; returns the errors: row => [[column, message]]. */
function importList(string $kind, array $rows): array
{
    $path = tempnam(sys_get_temp_dir(), 'imp');
    ImportFile::template(Imports::make($kind), $path, $rows);
    Livewire::actingAs(test()->manager)->test(ImportPage::class)->call('pick', $kind)->call('next')->call('next')
        ->set('file', UploadedFile::fake()->createWithContent('ملف.xlsx', file_get_contents($path)))
        ->assertSet('step', 4)->call('import');

    return collect(ImportJob::latest('id')->first()->errors)->mapWithKeys(fn ($e) => [$e['row'] => $e['errors']])->all();
}

/** What «تصدير» of a kind gives, without the header, as the import would read it. */
function exportedRows(string $kind): array
{
    $path = tempnam(sys_get_temp_dir(), 'exp');
    ImportFile::template(Imports::make($kind), $path, Imports::make($kind)->rows());

    return array_slice(array_values(ImportFile::read($path, 100)), 1);
}

test('IMPORT-EXPORT «استيراد» is on these lists too, for the manager only', function (string $url, string $kind) {
    $this->actingAs($this->manager)->get($url)->assertOk()->assertSeeInOrder(['data-export', 'settings/import?type='.$kind, 'استيراد'], false);
    $this->get('/settings/import?type='.$kind)->assertOk()->assertSee('تنزيل القالب');
    $this->get(route('set08template', $kind))->assertOk();

    $employee = $this->actingAs(User::factory()->role(Role::EM)->create())->get($url);
    $kind === 'lists' ? $employee->assertForbidden() : $employee->assertOk()->assertDontSee('data-import-list', false);
})->with([
    ['/suppliers', 'suppliers'], ['/catalogue/services', 'services'], ['/catalogue/koshas', 'koshas'], ['/catalogue/packages', 'packages'],
    ['/purchases', 'purchases'], ['/finance/income', 'income'], ['/finance/payments', 'expenses'], ['/settings/lists', 'lists'],
]);

test('IMPORT-EXPORT after the import, the button opens the list of the kind', function () {
    foreach (Imports::KINDS as $type => $class) {
        expect(strlen($type))->toBeLessThanOrEqual(20);
        $this->actingAs($this->manager)->get(route(strtolower(str_replace('-', '', (new $class)->screen()))))->assertOk();
    }
});

test('IMPORT-EXPORT «رجوع» goes back to the list the import was opened from', function () {
    $this->actingAs($this->manager);
    foreach (Imports::KINDS as $type => $class) {
        $list = route(strtolower(str_replace('-', '', (new $class)->screen())));
        Livewire::withQueryParams(['type' => $type])->test(ImportPage::class)->assertSeeHtml('data-step-back')->call('back')->assertRedirect($list);
    }

    // step by step from a later step, and from step 1 after «البدء من جديد»
    $open = fn () => Livewire::withQueryParams(['type' => 'freelancers'])->test(ImportPage::class);
    $open()->call('next')->assertSet('step', 3)->call('back')->assertSet('step', 2)->assertNoRedirect()->call('back')->assertRedirect(url('/freelancers'));
    $open()->call('restart')->assertSet('step', 1)->assertSeeHtml('data-step-back')->call('back')->assertRedirect(url('/freelancers'));
    $open()->call('restart')->call('pick', 'items')->call('next')->call('back')->assertSet('step', 1)->assertNoRedirect();

    // opened from the menu, it goes back to step 1 as before
    Livewire::withQueryParams([])->test(ImportPage::class)->assertDontSeeHtml('data-step-back')
        ->call('pick', 'freelancers')->call('next')->call('back')->assertSet('step', 1)->assertNoRedirect();
});

test('IMPORT-EXPORT «رجوع» keeps the tab and the page of the list, and never goes to another address', function () {
    $this->actingAs($this->manager);
    $url = fn (string $from, string $type) => str($this->get('/settings/import?type='.$type, ['referer' => $from])->assertOk()->getContent())
        ->match('/&quot;listUrl&quot;:&quot;(.*?)&quot;/')->replace('\\/', '/')->value();
    expect($url(url('/settings/lists?tab=colors'), 'lists'))->toBe(url('/settings/lists?tab=colors'))
        ->and($url(url('/freelancers?page=2'), 'freelancers'))->toBe(url('/freelancers?page=2'))
        ->and($url('https://example.com/freelancers', 'freelancers'))->toBe(url('/freelancers'))
        ->and($url(url('/customers'), 'freelancers'))->toBe(url('/freelancers'));
});

test('IMPORT-EXPORT suppliers', function () {
    Supplier::factory()->create(['name' => 'مؤسسة الورد']);
    $errors = importList('suppliers', [
        ['محلات النور', 'إضاءة', '0791111111', '', 'يوصل'],
        ['بلا رقم', '', '', '', ''],
        ['مؤسسه الورد', '', '', '', ''],
        ['محلات النور', '', '', '', ''],
        ['', str_repeat('م', 101), '12', '', ''],
    ]);
    expect($errors)->toBe([4 => [[0, msg('E-014')]], 5 => [[0, msg('E-014')]], 6 => [[0, msg('E-001')], [1, msg('E-009', ['الحد' => 100])], [2, msg('E-002')]]]);

    $s = Supplier::where('name', 'محلات النور')->sole();
    expect($s->only(['supplies', 'phone', 'whatsapp', 'notes', 'is_active']))
        ->toBe(['supplies' => 'إضاءة', 'phone' => '962791111111', 'whatsapp' => '962791111111', 'notes' => 'يوصل', 'is_active' => true])
        ->and(Supplier::count())->toBe(3)
        ->and(exportedRows('suppliers')[1])->toBe(['محلات النور', 'إضاءة', '079 111 1111', '079 111 1111', 'يوصل']);
});

test('IMPORT-EXPORT services and koshas, with the options of a kosha', function () {
    expect(importList('services', [
        ['زفة', 'Zaffa', '100دينار', '120.5', 'وصف', ''],
        ['دبكة', '', '', 'abc', '', ''],
    ]))->toBe([3 => [[2, msg('E-001')], [3, msg('E-004')]]]);
    $s = Service::sole();
    expect($s->priceMap())->toBe([$this->souq->id => 100000, $this->mall->id => 120500])
        ->and($s->show_on_website)->toBeFalse()
        ->and(exportedRows('services'))->toBe([['زفة', 'Zaffa', '100', '120.5', 'وصف', '']]);

    expect(importList('koshas', [
        ['الذهبي', '', 'المستودع', '500', '550', 'الثيمة: زفاف، كلاسيك؛ الورد: أحمر', '', ''],
        ['الأبيض', '', 'السوق', '1', '1', '', '', ''],
        ['خطأ', '', 'السطح', '1', '1', 'زفاف', '', ''],
        ['خطأ ٢', '', 'السوق', '1', '1', 'الثيمة:', '', ''],
        ['خطأ ٣', '', 'السوق', '1', '1', 'الثيمة: أ؛ الثيمة: ب', '', ''],
    ]))->toBe([
        4 => [[2, msg('IMP-ONEOF', ['القيمة' => 'السطح', 'الخيارات' => 'فرع السوق، فرع المول، المستودع'])], [5, msg('IMP-GROUP', ['الاسم' => 'زفاف'])]],
        5 => [[5, msg('E-653')]],
        6 => [[5, msg('E-652')]],
    ]);
    $k = Kosha::where('name', 'الذهبي')->sole();
    expect($k->groupList())->toBe([['الثيمة', ['زفاف', 'كلاسيك']], ['الورد', ['أحمر']]])
        ->and($k->location_id)->toBe(StockLocation::warehouse()->id)
        ->and(exportedRows('koshas')[0])->toBe(['الذهبي', '', 'المستودع', '500', '550', 'الثيمة: زفاف، كلاسيك؛ الورد: أحمر', '', '']);
});

test('IMPORT-EXPORT packages take their content from the catalogue', function () {
    $service = Service::factory()->create(['name' => 'زفة']);
    $box = Product::factory()->create(['name' => 'Box', 'quantity' => 5, 'location_id' => StockLocation::warehouse()->id]);
    expect(importList('packages', [
        ['الماسية', '', '900', '950', 'زفة؛ Box × 10', 'تنبيه', '', ''],
        ['فارغة', '', '1', '1', '', '', '', ''],
        ['خطأ', '', '1', '1', 'زفة؛ زفة × 2؛ طيارة؛ Box × 0', '', '', ''],
    ]))->toBe([
        3 => [[4, msg('E-654')]],
        4 => [[4, msg('E-655')], [4, msg('IMP-NOCAT', ['الاسم' => 'طيارة'])], [4, msg('E-008')]],
    ]);
    $p = Package::sole();
    expect($p->itemList())->toBe([['service', $service->id, 1], ['product', $box->id, 10]])
        ->and($p->booking_note)->toBe('تنبيه')
        ->and(exportedRows('packages'))->toBe([['الماسية', '', '900', '950', 'زفة × 1؛ Box × 10', 'تنبيه', '', '']]);
});

test('IMPORT-EXPORT purchase orders: awaiting, with their payable, no stock and no notice, and never twice', function () {
    User::factory()->role(Role::WH)->create();
    $supplier = Supplier::factory()->create(['name' => 'محلات النور']);
    $box = Product::factory()->create(['name' => 'علبة', 'quantity' => 5, 'location_id' => StockLocation::warehouse()->id]);
    Product::factory()->create(['name' => 'شمعة', 'location_id' => StockLocation::warehouse()->id]);
    $good = ['محلات النور', '', '05/01/2027', 'علبة × 10 × 1.5؛ شمعة × 2 × 3 د.أ', 'مستعجل'];
    expect(importList('purchases', [
        $good,
        ['محلات النور', '30/12/2026', '05/01/2027', 'شمعة × 2 × 3؛ علبة × 10 × 1.5', ''],
        ['مجهول', '', '', '', ''],
        ['محلات النور', '05/01/2027', '01/01/2027', 'علبة × 10؛ طيارة × 1 × 1؛ علبة × 0 × 1؛ علبة × 1 × س', ''],
    ]))->toBe([
        3 => [[3, msg('IMP-DUP')]],
        4 => [[0, msg('E-904')], [2, msg('E-001')], [3, msg('E-604')]],
        5 => [[2, msg('E-016')], [3, msg('IMP-POLINE', ['الاسم' => 'علبة × 10'])], [3, msg('IMP-NOCAT', ['الاسم' => 'طيارة'])], [3, msg('E-008')], [3, msg('E-004')]],
    ]);

    $p = Purchase::sole();
    expect([$p->status, $p->supplier_id, (int) $p->total_fils, $p->order_date->toDateString(), $p->created_by, $p->lines()->count()])
        ->toBe([PurchaseStatus::Awaiting, $supplier->id, 21000, '2026-12-30', $this->manager->id, 2]);
    $pay = Payable::sole();
    expect([$pay->type, $pay->purchase_id, (int) $pay->amount_fils, $pay->due_date->toDateString()])->toBe([PayableType::Purchase, $p->id, 21000, '2027-01-05'])
        ->and($box->fresh()->quantity)->toBe(5)
        ->and(Notification::count())->toBe(0);

    // the same file again, and the exported one, add nothing
    expect(importList('purchases', [$good]))->toBe([2 => [[3, msg('IMP-DUP')]]])
        ->and(importList('purchases', exportedRows('purchases')))->toBe([2 => [[3, msg('IMP-DUP')]]])
        ->and(Purchase::count())->toBe(1);
});

test('IMPORT-EXPORT standalone income: pending in its box, refused on a closed day, and never twice', function () {
    $booking = Booking::factory()->create(['number' => 'DB-2026-0007']);
    CashClosing::create(['branch_id' => $this->mall->id, 'closing_date' => '2026-12-28', 'closed_by' => $this->manager->id, 'closed_at' => now()]);
    $good = ['بيع زينة', '25 دينار', 'نقدا', 'السوق', '28/12/2026', '', '', 'قديمة'];
    expect(importList('income', [
        $good,
        ['أجرة', '10', 'كليك', 'فرع المول', '30/12/2026', '2:00 م', 'db-2026-0007', ''],
        $good,
        ['أجرة', '10', 'كليك', 'فرع المول', '28/12/2026', '', '', ''],
        ['', '0', 'شيك', 'الشرق', '31/12/2026', '', 'DB-2026-9999', ''],
    ]))->toBe([
        4 => [[0, msg('IMP-DUP')]],
        5 => [[4, msg('E-401', ['الفرع' => 'فرع المول'])]],
        6 => [[0, msg('E-001')], [1, msg('E-003')], [6, msg('E-904')], [2, msg('IMP-ONEOF', ['القيمة' => 'شيك', 'الخيارات' => 'نقداً، كليك، تحويل بنكي'])],
            [3, msg('IMP-ONEOF', ['القيمة' => 'الشرق', 'الخيارات' => 'فرع السوق، فرع المول'])], [4, msg('E-116')]],
    ]);

    [$one, $two] = Transaction::orderBy('id')->get()->all();
    expect([$one->status, $one->description, (int) $one->amount_fils, $one->branch_id, $one->tx_at->format('Y-m-d H:i'), $one->created_by])
        ->toBe([TransactionStatus::Pending, 'بيع زينة — قديمة', 25000, $this->souq->id, '2026-12-28 12:00', $this->manager->id])
        ->and([$two->booking_id, $two->tx_at->format('H:i')])->toBe([$booking->id, '14:00']);

    expect(importList('income', [$good]))->toHaveCount(1)
        ->and(importList('income', exportedRows('income')))->toHaveCount(2)
        ->and(Transaction::count())->toBe(2);
});

test('IMPORT-EXPORT standalone expenses are only due: no box moves, and never twice', function () {
    $booking = Booking::factory()->create(['number' => 'DB-2026-0007']);
    $good = ['إيجار المستودع', '300', '05/01/2027', '', ''];
    expect(importList('expenses', [$good, ['نقل', '15', '01/01/2027', 'DB-2026-0007', ''], $good, ['كهرباء', '-5', '40/01/2027', '', '']]))
        ->toBe([4 => [[0, msg('IMP-DUP')]], 5 => [[1, msg('E-003')], [2, msg('E-005')]]]);

    [$rent, $move] = Payable::orderBy('id')->get()->all();
    expect([$rent->type, $rent->status, (int) $rent->amount_fils, (int) $rent->paid_fils])->toBe([PayableType::Standalone, PayableStatus::Due, 300000, 0])
        ->and([$move->type, $move->booking_id])->toBe([PayableType::ExternalPayment, $booking->id])
        ->and(Transaction::count())->toBe(0)
        ->and(exportedRows('expenses'))->toBe([['إيجار المستودع', '300', '05/01/2027', '', '']])
        ->and(importList('expenses', exportedRows('expenses')))->toHaveCount(1);
});

test('IMPORT-EXPORT the reference lists, each with its own field, and their export', function () {
    foreach (ReferenceListsPage::TABS as [$model]) {
        $model::query()->forceDelete();
    }
    EventType::create(['name' => 'عرس', 'sort' => 1, 'is_active' => true]);
    expect(importList('lists', [
        ['أنواع المناسبات', 'تخرج', 'Graduation', '', '', ''],
        ['تصنيفات التنظيمات', 'القاعة', '', 'المكان', '', ''],
        ['ألوان اللباس', 'خمري', '', '', '#771D36', ''],
        ['أنواع المخالفات', 'تأخير', '', '', '', '20'],
        ['عناصر الحفل', 'مرآة', '', '', '', ''],
        ['أنواع المناسبات', 'عرس', '', '', '', ''],
        ['قائمة', 'شيء', '', '', '', ''],
        ['ألوان اللباس', 'أحمر', '', '', 'أحمر', ''],
    ]))->toHaveKeys([7, 8, 9])->toHaveCount(3);

    expect(EventType::where('name', 'تخرج')->sole()->only(['name_en', 'sort', 'is_active']))->toBe(['name_en' => 'Graduation', 'sort' => 2, 'is_active' => true])
        ->and(OrganizationCategory::sole()->auto_fill->value)->toBe('venue')
        ->and(CostumeColor::sole()->color)->toBe('#771d36')
        ->and(ViolationType::sole()->default_amount_fils)->toBe(20000);

    $file = Livewire::actingAs($this->manager)->test(ReferenceListsPage::class)->call('export')->effects['download'];
    expect($file['name'])->toBe('القوائم المرجعية_2026-12-30.xlsx')
        ->and(exportedRows('lists'))->toContain(['أنواع المخالفات', 'تأخير', '', '', '', '20'], ['تصنيفات التنظيمات', 'القاعة', '', 'المكان', '', '']);
});
