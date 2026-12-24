<?php

/*
 * US-015-a · SET-08, second PR (review change): freelancers, matched on WhatsApp number (A-62), with FRL-02's
 * rules (E-001, E-002, E-353, E-009). The wizard, upload checks and error file are tested with customers in
 * ImportCustomersTest.php.
 */

use App\Enums\Role;
use App\Livewire\Settings\ImportPage;
use App\Models\AuditLog;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\ImportJob;
use App\Models\User;
use App\Support\Imports\FreelancersImport;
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
    $this->drum = FreelancerRole::create(['name' => 'طبالة', 'sort' => 1, 'is_active' => true]);
    $this->band = FreelancerRole::create(['name' => 'عضو فرقة', 'sort' => 2, 'is_active' => true]);
    $this->old = FreelancerRole::create(['name' => 'دور قديم', 'sort' => 3, 'is_active' => false]);
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

function freelancersFile(array $rows): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'imp');
    $w = new Writer;
    $w->openToFile($path);
    $w->addRow(Row::fromValues((new FreelancersImport)->columns()));
    foreach ($rows as $r) {
        $w->addRow(Row::fromValues($r));
    }
    $w->close();

    return UploadedFile::fake()->createWithContent('فري لانسرز.xlsx', file_get_contents($path));
}

function freelancersPage()
{
    return Livewire::actingAs(test()->manager)->test(ImportPage::class)->call('pick', 'freelancers')->call('next')->call('next');
}

test('US-015-a freelancers: the kind is offered and its template has the prototype columns and instructions', function () {
    Livewire::actingAs($this->manager)->test(ImportPage::class)->assertSeeHtml('data-kind="freelancers"')->assertSee('الفري لانسرز');

    $response = $this->actingAs($this->manager)->get(route('set08template', 'freelancers'))->assertOk();
    expect(rawurldecode($response->headers->get('content-disposition')))->toContain('قالب_الفري لانسرز.xlsx');

    $reader = new Reader;
    $reader->open($response->baseResponse->getFile()->getPathname());
    $sheets = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $sheets[$sheet->getName()][] = array_map(fn ($c) => (string) $c, $row->toArray());
        }
    }
    $reader->close();
    expect($sheets['البيانات'][0])->toBe(['الاسم', 'رقم واتساب', 'الأدوار', 'ملاحظات'])
        ->and($sheets['التعليمات'][3])->toBe(['الأدوار', 'مفصولة بفاصلة، مثل: طبالة، عضو فرقة']);
});

test('US-015-a freelancers: required name and WhatsApp, a role, «مكرر» for a known or repeated number; only valid rows are imported', function () use ($toast) {
    Freelancer::factory()->create(['name' => 'موجودة', 'whatsapp' => '962790000001']);

    freelancersPage()->set('file', freelancersFile([
        ['سلمى', '0791111111', 'طبالة، عضو فرقة', 'تطبل وتغني'],   // valid, two roles
        ['ريم', '0792222222', 'طبالة, زفّافة', ''],                // valid, «زفّافة» is a new role
        ['', '0793333333', 'طبالة', ''],                            // E-001 name
        ['هبة', '', 'طبالة', ''],                                   // E-001 WhatsApp
        ['نور', '07999', 'طبالة', ''],                              // E-002
        ['موجودة', '0790000001', 'طبالة', ''],                      // «مكرر»: a freelancer has it
        ['سلمى ٢', '+962 79 111 1111', 'طبالة', ''],                // «مكرر»: repeats row 2
        ['لا دور', '0794444444', '', ''],                           // E-353
        ['دور معطل', '0795555555', 'دور قديم', ''],                 // E-353: the only role is disabled
    ]))->assertSet('step', 4)->assertSeeHtml('data-ok>2<')
        ->call('import')->assertDispatched('dania-toast', $toast('S-807', ['العدد' => 2, 'المتخطى' => 7]));

    $errors = collect(ImportJob::sole()->errors)->mapWithKeys(fn ($e) => [$e['row'] => $e['errors']])->all();
    expect($errors)->toBe([
        4 => [[0, msg('E-001')]],
        5 => [[1, msg('E-001')]],
        6 => [[1, msg('E-002')]],
        7 => [[1, msg('IMP-DUP')]],
        8 => [[1, msg('IMP-DUP')]],
        9 => [[2, msg('E-353')]],
        10 => [[2, msg('E-353')]],
    ]);

    $salma = Freelancer::where('whatsapp', '962791111111')->sole();
    $new = FreelancerRole::where('name', 'زفّافة')->sole();
    expect($salma->name)->toBe('سلمى')->and($salma->notes)->toBe('تطبل وتغني')->and($salma->is_active)->toBeTrue()
        ->and($salma->roles->pluck('id')->all())->toBe([$this->drum->id, $this->band->id])
        ->and($salma->roles->pluck('pivot.usual_fee_fils')->all())->toBe([null, null])
        ->and(Freelancer::where('whatsapp', '962792222222')->sole()->roles->pluck('id')->all())->toBe([$this->drum->id, $new->id])
        ->and($new->is_active)->toBeTrue()
        ->and(AuditLog::where('entity_type', FreelancerRole::class)->where('action', 'add_role')->count())->toBe(1)
        ->and(AuditLog::where('entity_type', Freelancer::class)->where('action', 'create')->where('entity_id', '!=', Freelancer::where('name', 'موجودة')->value('id'))->count())->toBe(2)
        ->and(Freelancer::count())->toBe(3);
});

test('US-015-a freelancers: a disabled role next to an active one is left out; lengths show E-009', function () {
    freelancersPage()->set('file', freelancersFile([
        ['منى', '0796666666', 'دور قديم، طبالة', ''],
        [str_repeat('ا', 101), '0797777777', str_repeat('د', 51), str_repeat('م', 1001)],
    ]))->call('import');

    expect(Freelancer::sole()->roles->pluck('id')->all())->toBe([$this->drum->id])
        ->and(ImportJob::sole()->errors[0]['errors'])->toBe([
            [0, msg('E-009', ['الحد' => 100])], [2, msg('E-009', ['الحد' => 50])], [3, msg('E-009', ['الحد' => 1000])],
        ]);
});
