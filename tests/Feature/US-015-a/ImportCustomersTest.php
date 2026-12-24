<?php

/*
 * US-015-a · SET-08 استيراد البيانات, first PR (review change): the wizard, the upload checks (E-810, E-811, E-812),
 * the errors table and error file, with customers. Freelancers come with the second PR; items and products after
 * US-026 and US-027 (Zeina's decision). The check and the import are queued jobs (sync in tests); the progress bar
 * and the browser's leave warning are manual QA. AC-4: the points balance on the customer file comes with US-085;
 * here no credit (or points) rows are written.
 */

use App\Enums\CustomerSource;
use App\Enums\Role;
use App\Livewire\Settings\ImportPage;
use App\Models\AuditLog;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\ImportJob;
use App\Models\User;
use App\Support\Imports\CustomersImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('imports');
    $this->manager = User::factory()->role(Role::AD)->create();
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

/** An uploaded xlsx with the customers header (or another one) and these rows. */
function customersFile(array $rows, ?array $header = null, string $name = 'عملاء.xlsx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'imp');
    $w = new Writer;
    $w->openToFile($path);
    $w->addRow(Row::fromValues($header ?? (new CustomersImport)->columns()));
    foreach ($rows as $r) {
        $w->addRow(Row::fromValues($r));
    }
    $w->close();

    return UploadedFile::fake()->createWithContent($name, file_get_contents($path));
}

function importPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->test(ImportPage::class)->call('pick', 'customers')->call('next')->call('next');
}

/** The AC-2 file: 96 new numbers, one number already a customer's, two repeated from rows above, one row with neither name nor phone. */
function ac2Rows(): array
{
    Customer::factory()->create(['name' => 'قديمة', 'phone' => '962790000001', 'whatsapp' => '962790000001']);
    $rows = [];
    foreach (range(1, 96) as $i) {
        $rows[] = ["عميلة $i", '0791'.str_pad((string) $i, 6, '0', STR_PAD_LEFT), '', 'إربد', 'إنستغرام', ''];
    }
    $rows[] = ['موجودة', '0790000001', '', '', '', ''];
    $rows[] = ['مكررة أ', '0791000001', '', '', '', ''];
    $rows[] = ['مكررة ب', '+962 79 100 0002', '', '', '', ''];
    $rows[] = ['', '', '', 'إربد', '', 'بلا اسم ولا رقم'];

    return $rows;
}

function readSheets(string $path): array
{
    $reader = new Reader;
    $reader->open($path);
    $out = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $out[$sheet->getName()][] = array_map(fn ($c) => (string) $c, $row->toArray());
        }
    }
    $reader->close();

    return $out;
}

test('US-015-a AC-1 «تنزيل القالب» downloads the kind\'s Excel template: its columns on sheet 1, instructions on sheet 2', function () {
    $response = $this->actingAs($this->manager)->get(route('set08template', 'customers'))->assertOk();
    expect(rawurldecode($response->headers->get('content-disposition')))->toContain('قالب_العملاء.xlsx');
    $sheets = readSheets($response->baseResponse->getFile()->getPathname());

    expect(array_keys($sheets))->toBe(['البيانات', 'التعليمات'])
        ->and($sheets['البيانات'][0])->toBe(['الاسم', 'رقم الهاتف', 'رقم واتساب', 'المنطقة', 'مصدر العميل', 'ملاحظات'])
        ->and($sheets['التعليمات'][0])->toBe(['العمود', 'التعليمات'])
        ->and(end($sheets['التعليمات']))->toBe(['الحد الأقصى', '5000 صف و10 ميغابايت']);
    $this->actingAs($this->manager)->get('/settings/import/template/suppliers')->assertNotFound();   // not a kind of SET-08
});

test('US-015-a AC-2 100 rows with 3 duplicate numbers and 1 row with neither name nor phone: 96 valid, 4 in the errors table with their reasons', function () {
    $page = importPage()->set('file', customersFile(ac2Rows()));

    $job = ImportJob::sole();
    expect($job->status)->toBe(ImportJob::CHECKED)->and($job->progress)->toBe(100)
        ->and($job->total_rows)->toBe(100)->and($job->ok_count)->toBe(96)->and($job->skipped_count)->toBe(4)
        ->and(collect($job->errors)->pluck('row')->all())->toBe([98, 99, 100, 101])   // sheet rows (row 1 is the header)
        ->and(Customer::count())->toBe(1);   // nothing imported by the check

    $page->assertSet('step', 4)->assertSeeHtml('data-ok>96<')->assertSeeHtml('data-bad')
        ->assertSee('استيراد 96 صفاً سليماً')->assertSee(msg('IMP-DUP'))->assertSee(msg('E-302'))->assertSee('رقم الهاتف');
});

test('US-015-a AC-3 importing a checked file creates only the valid rows; the error rows download with «سبب الخطأ»', function () use ($toast) {
    $page = importPage()->set('file', customersFile(ac2Rows(), name: 'زبائن المحل.xlsx'))
        ->assertSeeHtml("code: 'C-807'")->call('import')
        ->assertSet('step', 5)->assertDispatched('dania-toast', $toast('S-807', ['العدد' => 96, 'المتخطى' => 4]));

    $job = ImportJob::sole();
    expect($job->status)->toBe(ImportJob::DONE)->and(Customer::count())->toBe(97)
        ->and(Customer::where('phone', '962791000096')->sole()->whatsapp)->toBe('962791000096')   // WhatsApp follows the phone
        ->and(Customer::where('phone', '962791000001')->value('name'))->toBe('عميلة 1')       // the first one in the file is kept
        ->and(Customer::where('phone', '962791000001')->sole()->source?->value)->toBe('instagram')
        ->and(Storage::disk('imports')->allFiles())->toBe([]);                                 // the upload is removed

    $audit = AuditLog::where('entity_type', ImportJob::class)->sole();
    expect($audit->action)->toBe('import')->and($audit->user_id)->toBe($this->manager->id)
        ->and(collect($audit->changes)->pluck('to', 'field')->all())->toBe(['النوع' => 'العملاء', 'الملف' => 'زبائن المحل.xlsx', 'السليم' => '96', 'المتخطى' => '4']);

    $page->assertSee(msg('S-807', ['العدد' => 96, 'المتخطى' => 4]))->assertSeeHtml('data-errors');
    $response = $this->actingAs($this->manager)->get(route('set08errors', $job))->assertOk();
    expect(rawurldecode($response->headers->get('content-disposition')))->toContain('أخطاء_الاستيراد.xlsx');
    $rows = readSheets($response->baseResponse->getFile()->getPathname())['الأخطاء'];
    expect($rows[0])->toBe([...(new CustomersImport)->columns(), 'سبب الخطأ'])->and($rows)->toHaveCount(5)
        ->and($rows[1][0])->toBe('موجودة')->and($rows[1][6])->toBe('رقم الهاتف: مكرر')
        ->and($rows[4][6])->toBe('الاسم: '.msg('E-302'));

    // someone else's import is not hers to download
    $this->actingAs(User::factory()->role(Role::AD)->create())->get(route('set08errors', $job))->assertNotFound();
});

test('US-015-a AC-4 imported customers start at zero: no credit or points rows are written', function () {
    importPage()->set('file', customersFile(ac2Rows()))->call('import');

    expect(Customer::count())->toBe(97)->and(CreditEntry::count())->toBe(0)
        ->and(Schema::hasTable('customer_points_ledger') ? DB::table('customer_points_ledger')->count() : 0)->toBe(0);
});

test('US-015-a «رفع الملف»: E-810 for a file that is not xlsx, E-811 over 10 MB or 5000 rows, E-812 for other columns', function () {
    importPage()->set('file', UploadedFile::fake()->create('عملاء.csv', 5, 'text/csv'))->assertHasErrors(['file'])->assertSee(msg('E-810'))->assertSet('step', 3);
    importPage()->set('file', UploadedFile::fake()->createWithContent('مزيف.xlsx', 'not a zip'))->assertSee(msg('E-810'));
    importPage()->set('file', UploadedFile::fake()->create('كبير.xlsx', 10 * 1024 + 1))->assertSee(msg('E-811'));
    importPage()->set('file', customersFile(array_map(fn ($i) => ["ع $i", '', '', '', '', ''], range(1, 5001))))->assertSee(msg('E-811'))->assertSet('step', 3);
    importPage()->set('file', customersFile([['أ', '0791234567']], ['الاسم', 'الهاتف', 'رقم واتساب', 'المنطقة', 'مصدر العميل', 'ملاحظات']))
        ->assertSee(msg('E-812'))->assertSet('importId', null);

    expect(ImportJob::where('status', ImportJob::FAILED)->pluck('failure')->all())->toBe(['E-810', 'E-811', 'E-812'])
        ->and(Storage::disk('imports')->allFiles())->toBe([])->and(Customer::count())->toBe(0);
});

test('US-015-a cells as Excel keeps them: a phone typed as a number, extra columns and empty rows', function () {
    importPage()->set('file', customersFile([
        ['رقم كعدد', 791234567, '', '', 'زيارة', ''],
        ['', '', '', '', '', ''],
        ['طويلة', '0791111111', 'خطأ', str_repeat('م', 101), 'غير معروف', '', 'عمود زائد'],
    ]))->call('import');

    $job = ImportJob::sole();
    expect($job->total_rows)->toBe(2)->and($job->ok_count)->toBe(1)
        ->and(Customer::sole()->only(['phone', 'source']))->toEqual(['phone' => '962791234567', 'source' => CustomerSource::Visit])
        ->and($job->errors[0]['errors'])->toBe([[2, msg('E-002')], [3, msg('E-009', ['الحد' => 100])]]);
});

test('US-015-a the steps: a kind is required, «رجوع» and «البدء من جديد» ask C-001 after a file and drop it', function () {
    Livewire::actingAs($this->manager)->test(ImportPage::class)
        ->assertSeeHtml('data-kind="customers"')->assertDontSeeHtml('data-kind="suppliers"')
        ->call('next')->assertHasErrors(['type'])->assertSet('step', 1)
        ->call('pick', 'suppliers')->assertSet('type', '');

    $page = importPage()->set('file', customersFile([['أ', '0791234567', '', '', '', '']]))->assertSet('step', 4)
        ->assertSeeHtml("code: 'C-001'");
    expect(Storage::disk('imports')->allFiles())->toHaveCount(1);
    $page->call('back')->assertSet('step', 3)->assertSet('importId', null);
    expect(Storage::disk('imports')->allFiles())->toBe([]);

    $page->set('file', customersFile([['أ', '0791234567', '', '', '', '']]))->call('restart')->assertSet('step', 1)->assertSet('type', '');
    expect(Storage::disk('imports')->allFiles())->toBe([])->and(Customer::count())->toBe(0);
});

test('US-015-a SET-08 is for SA and AD; EM and WH are refused on the page, Livewire and the downloads', function () {
    $this->actingAs($this->manager)->get('/settings/import')->assertOk()->assertSee('استيراد البيانات')->assertSee('العملاء');
    $this->actingAs(User::factory()->role(Role::SA)->create())->get('/settings/import')->assertOk();
    foreach ([Role::EM, Role::WH] as $role) {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get('/settings/import')->assertForbidden();
        Livewire::actingAs($user)->test(ImportPage::class)->assertForbidden();
        $this->actingAs($user)->get(route('set08template', 'customers'))->assertForbidden();
    }
});
