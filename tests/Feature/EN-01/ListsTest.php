<?php

/*
 * EN-01e on the server: search with Arabic folding and filters (CMP-02), paging (CMP-03), export (CMP-11).
 * The same list in a browser, on a computer and a phone, is in tests/Browser/EN-01/ListsTest.php.
 */

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use App\Support\ArabicSearch;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Browser\Fixtures\DemoList;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    $this->travelTo(now('Asia/Amman')->setDate(2026, 12, 22)->setTime(10, 0));
});

class SmallLimitList extends DemoList
{
    protected function exportLimit(): int
    {
        return 5;
    }
}

class NoExportList extends DemoList
{
    protected function canExport(): bool
    {
        return false;
    }
}

/** Reads an xlsx downloaded from a Livewire test: [rows, sheet XML, styles XML]. */
function downloadedXlsx($lw): array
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

    $zip = new ZipArchive;
    $zip->open($path);
    $xml = [$zip->getFromName('xl/worksheets/sheet1.xml'), $zip->getFromName('xl/styles.xml')];
    $zip->close();
    unlink($path);

    return [$rows, ...$xml];
}

/* ---------- AC-1 (server side): 25 rows a page, 25 / 50 / 100, 25 cards then «تحميل المزيد» ---------- */

it('EN-01 AC-1 a list shows 25 rows a page with a choice of 25, 50 or 100', function () {
    User::factory()->count(60)->create();

    $lw = Livewire::test(DemoList::class);
    expect($lw->instance()->listRows)->toHaveCount(25)
        ->and($lw->instance()->listRows->lastPage())->toBe(3);
    $lw->assertSee('60 نتيجة')->assertSeeHtml('aria-label="صفحة 3"');

    $lw->call('gotoPage', 3);
    expect($lw->instance()->listRows)->toHaveCount(10);

    $lw->set('perPage', 50);
    expect($lw->instance()->listRows->lastPage())->toBe(2)
        ->and($lw->instance()->listRows->currentPage())->toBe(1);

    $lw->set('perPage', 999); // not offered: back to 25
    expect($lw->get('perPage'))->toBe(25);
});

it('EN-01 AC-1 a phone shows 25 cards, «تحميل المزيد» adds 25 and disappears at the end', function () {
    User::factory()->count(60)->create();

    $lw = Livewire::test(DemoList::class);
    expect($lw->instance()->listCards)->toHaveCount(25);
    $lw->assertSee('تحميل المزيد');

    $lw->call('loadMore');
    expect($lw->instance()->listCards)->toHaveCount(50);

    $lw->call('loadMore')->assertDontSee('تحميل المزيد');
    expect($lw->instance()->listCards)->toHaveCount(60);
});

/* ---------- CMP-02 search ---------- */

it('EN-01e search ignores hamza forms, ة/ه and ى/ي', function (string $name, string $typed) {
    User::factory()->create(['name' => $name]);
    User::factory()->create(['name' => 'شخص آخر']);

    Livewire::test(DemoList::class)->set('search', $typed)
        ->assertSee($name)->assertDontSee('شخص آخر')->assertSee('1 نتيجة');
})->with([
    ['فاطمة', 'فاطمه'],
    ['أحمد', 'احمد'],
    ['إيمان', 'ايمان'],
    ['آمنة', 'امنه'],
    ['مصطفى', 'مصطفي'],
    ['ليلى', 'ليلي'],
]);

it('EN-01e search starts from 2 characters', function () {
    User::factory()->create(['name' => 'سارة']);
    User::factory()->create(['name' => 'منى']);

    Livewire::test(DemoList::class)->set('search', 'س')->assertSee('2 نتيجة')
        ->set('search', 'سا')->assertSee('1 نتيجة');
});

it('EN-01e search finds a phone number however it is typed', function (string $typed) {
    User::factory()->create(['name' => 'صاحبة الرقم', 'phone' => '962791234567']);
    User::factory()->create(['name' => 'غيرها', 'phone' => '962781112222']);

    Livewire::test(DemoList::class)->set('search', $typed)
        ->assertSee('صاحبة الرقم')->assertDontSee('غيرها');
})->with(['0791234', '791 234', '٠٧٩١٢٣٤']);

it('EN-01e the folding is the same in PHP and in SQL', function () {
    expect(ArabicSearch::fold('أَحْمَد  ـفاطمةى'))->toBe('احمد  فاطمهي');
});

/* ---------- CMP-02 filters ---------- */

it('EN-01e every filter kind narrows the list and shows its chips', function () {
    $souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    User::factory()->role(Role::AD)->create(['name' => 'أ مديرة', 'branch_id' => $souq->id]);
    User::factory()->role(Role::EM)->create(['name' => 'ب موظفة', 'branch_id' => $souq->id]);
    User::factory()->role(Role::EM)->inactive()->create(['name' => 'ج معطلة', 'branch_id' => $mall->id]);
    User::factory()->role(Role::WH)->create(['name' => 'د مستودع', 'branch_id' => $mall->id, 'created_at' => now()->subDays(40)]);

    $lw = Livewire::test(DemoList::class)->call('openFilters')->assertSee('مسح الكل');

    $lw->set('draft.role', ['employee', 'warehouse'])->call('applyFilters')->assertSee('3 نتيجة')
        ->assertSee('الدور: الموظفة')->assertSee('الدور: موظف المستودع');

    $lw->call('openFilters')->set('draft.branch_id', (string) $mall->id)->call('applyFilters')
        ->assertSee('2 نتيجة')->assertSee('الفرع: فرع المول');

    $lw->call('openFilters')->set('draft.inactive', true)->call('applyFilters')
        ->assertSee('1 نتيجة')->assertSee('المعطّلون فقط: نعم');

    $lw->call('removeFilter', 'inactive')->assertSee('2 نتيجة');
    $lw->call('removeFilter', 'role', 'warehouse')->assertSee('1 نتيجة')->assertDontSee('الدور: موظف المستودع');

    $lw->call('clearFilters')->assertSee('4 نتيجة');

    $lw->call('openFilters')->set('draft.name', 'مستودع')->call('applyFilters')->assertSee('1 نتيجة')->assertSee('الاسم يحتوي: مستودع');

    $lw->call('clearFilters')->call('openFilters')->set('draft.created_at.from', '01/12/2026')->call('applyFilters')
        ->assertSee('3 نتيجة')->assertSee('تاريخ الإضافة: 01/12/2026 – …');
});

it('EN-01e a wrong date shows E-005 and an end before the start shows E-016', function () {
    Livewire::test(DemoList::class)->call('openFilters')
        ->set('draft.created_at.from', '31/02/2026')->call('applyFilters')
        ->assertHasErrors(['draft.created_at.from'])->assertSee('التاريخ غير صحيح.')
        ->set('draft.created_at.from', '10/12/2026')->set('draft.created_at.to', '01/12/2026')->call('applyFilters')
        ->assertHasErrors(['draft.created_at.to'])->assertSee('تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.')
        ->assertSet('filters', []);
});

it('EN-01e nothing matching shows «لا توجد نتائج مطابقة.», and an empty list its own empty state', function () {
    Livewire::test(DemoList::class)->assertSee('لا يوجد مستخدمون')->assertDontSee('مسح البحث والفلاتر');

    User::factory()->create(['name' => 'سارة']);
    Livewire::test(DemoList::class)->set('search', 'غير موجود')
        ->assertSee('لا توجد نتائج مطابقة.')->assertSee('مسح البحث والفلاتر')
        ->call('clearSearchAndFilters')->assertSee('1 نتيجة');
});

it('EN-01e filters and search stay for the screen during the session (A-21)', function () {
    User::factory()->create(['name' => 'سارة']);
    User::factory()->role(Role::AD)->create(['name' => 'منى']);

    Livewire::test(DemoList::class)->set('search', 'سارة')
        ->call('openFilters')->set('draft.role', ['employee'])->call('applyFilters')
        ->call('sortBy', 'name')->set('perPage', 50);

    Livewire::test(DemoList::class)
        ->assertSet('search', 'سارة')->assertSet('filters', ['role' => ['employee']])
        ->assertSet('sort', 'name')->assertSet('perPage', 50)->assertSee('1 نتيجة');
});

it('EN-01e the browser cannot slip in filter values the screen does not offer', function () {
    User::factory()->count(3)->create();

    expect(fn () => Livewire::test(DemoList::class)->set('filters', ['role' => ['x']]))->toThrow(Exception::class);

    Livewire::test(DemoList::class)->call('openFilters')
        ->set('draft.role', ["employee') OR 1=1 --", 'nobody'])->call('applyFilters')
        ->assertSet('filters', [])->assertSee('3 نتيجة');
});

it('EN-01e a column title sorts the list, a second click reverses it', function () {
    foreach (['ب', 'أ', 'ج'] as $name) {
        User::factory()->create(['name' => $name]);
    }

    $lw = Livewire::test(DemoList::class)->call('sortBy', 'name');
    expect($lw->instance()->listRows->pluck('name')->all())->toBe(['ج', 'ب', 'أ']);

    $lw->call('sortBy', 'name');
    expect($lw->instance()->listRows->pluck('name')->all())->toBe(['أ', 'ب', 'ج']);

    $lw->call('sortBy', 'phone'); // not sortable: nothing changes
    expect($lw->get('sort'))->toBe('name');
});

/* ---------- AC-4 export ---------- */

it('EN-01 AC-4 «تصدير» downloads an xlsx with every matching row of all pages', function () {
    User::factory()->role(Role::EM)->count(30)->create(['base_salary_fils' => 1500500]);
    User::factory()->role(Role::AD)->count(5)->create();

    $lw = Livewire::test(DemoList::class)
        ->call('openFilters')->set('draft.role', ['employee'])->call('applyFilters');
    expect($lw->instance()->listRows)->toHaveCount(25); // the screen shows one page

    $lw->call('export')
        ->assertFileDownloaded('المستخدمون_2026-12-22.xlsx', contentType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDispatched('dania-toast', text: 'تم تجهيز الملف.', kind: 's');

    [$rows, $sheet, $styles] = downloadedXlsx($lw);

    expect($rows)->toHaveCount(31) // the titles + all 30 matching rows
        ->and($rows[0])->toBe(['الاسم', 'الرقم', 'الدور', 'الفرع', 'الراتب', 'تاريخ الإضافة', 'فعّال'])
        ->and($rows[1][2])->toBe('الموظفة')
        ->and($rows[1][4])->toBe(1500.5) // a number, not text
        ->and($rows[1][5])->toBe('22/12/2026')
        ->and($rows[1][6])->toBe('نعم')
        ->and($sheet)->toMatch('/rightToLeft="(1|true)"/')
        ->and($styles)->toContain('#,##0.000');
});

it('EN-01 AC-4 the export is written to the audit log with the list name and filters', function () {
    User::factory()->role(Role::EM)->count(2)->create();

    Livewire::test(DemoList::class)
        ->call('openFilters')->set('draft.role', ['employee'])->call('applyFilters')
        ->call('export');

    expect(AuditLog::where('action', Audit::EXPORT)->sole()->changes)
        ->toEqual(['list' => 'المستخدمون', 'search' => '', 'filters' => ['الدور: الموظفة'], 'rows' => 2]);
});

it('EN-01e nothing to export shows E-019, too many rows E-020', function () {
    Livewire::test(DemoList::class)->call('export')
        ->assertNoFileDownloaded()
        ->assertDispatched('dania-toast', text: 'لا يوجد ما يُصدَّر.', kind: 'e');

    User::factory()->count(6)->create();
    Livewire::test(SmallLimitList::class)->call('export')
        ->assertNoFileDownloaded()
        ->assertDispatched('dania-toast', text: 'عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.', kind: 'e');

    expect(AuditLog::where('action', Audit::EXPORT)->count())->toBe(0);
});

it('EN-01e a list that the role may not export refuses on the server', function () {
    User::factory()->create();

    Livewire::test(NoExportList::class)->call('export')->assertForbidden();
});
