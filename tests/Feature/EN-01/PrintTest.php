<?php

/*
 * EN-01d: print, PDF and PNG (CMP-12), made by headless Chrome from the same A4 page as the preview.
 * These tests make real files, so Chrome (or Edge or Chromium) must be on the machine (docs/SETUP.md).
 */

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Smalot\PdfParser\Parser;
use Tests\Browser\Fixtures\DemoPrint;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    $this->travelTo(now('Asia/Amman')->setDate(2026, 12, 22)->setTime(19, 30));
    Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    Branch::create(['name' => 'فرع المول', 'sort' => 2, 'address_ar' => 'إربد، شارع الجامعة', 'whatsapp' => '962791234567']);
    $this->actingAs(User::factory()->create(['name' => 'دانيا']));
});

/** The text of each PDF page. Arabic comes out in drawing order, so compare with visual(). */
function pdfPages(string $pdf): array
{
    return array_map(fn ($p) => preg_replace('/\s+/u', ' ', $p->getText()), (new Parser)->parseContent($pdf)->getPages());
}

/** «صفحة 2 من 3» as the PDF draws it: right to left, letters reversed, digits kept. */
function visual(string $text): string
{
    $rev = implode('', array_reverse(mb_str_split($text)));

    return preg_replace_callback('/\d+/', fn ($m) => strrev($m[0]), $rev);
}

function downloaded($lw): string
{
    return base64_decode(data_get($lw->effects, 'download.content'));
}

/* ---------- the page ---------- */

it('EN-01d the A4 page has the logo and the branch details at the top and the issue time at the bottom', function () {
    $html = app(Printer::class)->html(new PrintDocument(
        title: 'كشف تجريبي', html: '<p>المحتوى</p>', filename: 'x',
        branch: Branch::where('name', 'فرع المول')->first(), watermark: 'ملغى',
    ));

    expect($html)->toContain('data:image/jpeg;base64,')
        ->toContain('دانيا بيبرس')
        ->toContain('فرع المول · إربد، شارع الجامعة')
        ->toContain('079 123 4567')
        ->toContain('كشف تجريبي')
        ->toContain('<p>المحتوى</p>')
        ->toContain('أُصدر 22/12/2026 7:30 م')
        ->toContain('صفحة 1 من 1')
        ->toContain('<div class="wm">ملغى</div>')
        ->toContain('size: A4 portrait');
});

it('EN-01d with no branch given the page shows the first branch', function () {
    $html = app(Printer::class)->html(new PrintDocument(title: 't', html: '', filename: 'x'));

    expect($html)->toContain('فرع السوق');
});

/* ---------- «حفظ PDF» ---------- */

it('EN-01d «حفظ PDF» downloads an A4 PDF with the page number and issue time on every page', function () {
    $lw = Livewire::test(DemoPrint::class)->call('openPrint')->assertSet('printOpen', true)
        ->call('printPdf')
        ->assertFileDownloaded('كشف-تجريبي-2026-12-22.pdf', contentType: 'application/pdf');

    $pdf = downloaded($lw);
    $pages = pdfPages($pdf);

    expect(substr($pdf, 0, 5))->toBe('%PDF-')
        ->and($pages)->toHaveCount(3)
        ->and($pages[0])->toContain(visual('صفحة 1 من 3'))
        ->and($pages[2])->toContain(visual('صفحة 3 من 3'))
        ->and($pages[1])->toContain('22/12/2026')
        ->and($pages[0])->toContain(visual('فرع المول'))
        ->and($pages[2])->toContain('079 123 4567') // phone numbers keep their order
        ->and((new Parser)->parseContent($pdf)->getPages()[0]->getDetails()['MediaBox'])->toEqualWithDelta([0, 0, 595, 842], 1.5);
});

it('EN-01d a wide report prints on A4 across', function () {
    $lw = Livewire::test(DemoPrint::class, ['rows' => 5, 'landscape' => true])->call('printPdf');

    expect((new Parser)->parseContent(downloaded($lw))->getPages()[0]->getDetails()['MediaBox'])->toEqualWithDelta([0, 0, 842, 595], 1.5);
});

/* ---------- «حفظ صورة» ---------- */

it('EN-01d «حفظ صورة» downloads one PNG of the whole sheet for a report', function () {
    $lw = Livewire::test(DemoPrint::class, ['rows' => 10])->call('printPng')
        ->assertFileDownloaded('كشف-تجريبي-2026-12-22.png', contentType: 'image/png');

    [$w, $h] = getimagesizefromstring(downloaded($lw));
    expect($w)->toBe(794 * 2)->and($h)->toBe(1123 * 2);
});

it('EN-01d a document that is not a report offers no image, and the server refuses one', function () {
    Livewire::test(DemoPrint::class, ['report' => false])->call('openPrint')
        ->assertSeeHtml('data-pdf')->assertDontSeeHtml('data-png')
        ->call('printPng')->assertForbidden();
});

/* ---------- the preview and its buttons ---------- */

it('EN-01d the preview shows the sheet with «طباعة», «حفظ PDF», «حفظ صورة», «مشاركة» and «إغلاق»', function () {
    $lw = Livewire::test(DemoPrint::class)->assertDontSeeHtml('data-print-preview')->call('openPrint');

    $html = $lw->html();
    $html = mb_substr($html, mb_strpos($html, 'data-print-preview'));
    $at = array_map(fn ($t) => mb_strpos($html, $t), ['data-print-preview', 'طباعة</button>', 'حفظ PDF</button>', 'حفظ صورة</button>', 'مشاركة</button>', 'إغلاق</button>', 'srcdoc=']);
    expect($at)->not->toContain(false)->and($at)->toBe(collect($at)->sort()->values()->all());

    $lw->call('closePrint')->assertDontSeeHtml('data-print-preview');
});

it('EN-01d «مشاركة» gives the PDF to the device share menu', function () {
    $file = Livewire::test(DemoPrint::class, ['rows' => 3])->instance()->printShare();

    expect($file['name'])->toBe('كشف-تجريبي-2026-12-22.pdf')
        ->and($file['type'])->toBe('application/pdf')
        ->and(substr(base64_decode($file['data']), 0, 5))->toBe('%PDF-');
});

it('EN-01d printing and downloading are written to the audit log', function () {
    Livewire::test(DemoPrint::class, ['rows' => 3])->call('logPrint')->call('printPdf');

    expect(AuditLog::whereIn('action', ['print', 'download'])->orderBy('id')->get()->map(fn ($l) => [$l->action, $l->changes[0]['to']])->all())
        ->toBe([['print', 'كشف تجريبي'], ['download', 'كشف-تجريبي-2026-12-22.pdf']]);
});

it('EN-01d who may print is checked on the server for every button', function () {
    foreach (['openPrint', 'printPdf', 'printPng', 'printShare', 'logPrint', 'printPreview'] as $action) {
        Livewire::test(DemoPrint::class, ['allowed' => false])->call($action)->assertForbidden();
    }
});

it('EN-01d a file that cannot be made shows E-900', function () {
    config(['services.chrome.path' => base_path('artisan')]); // not a browser

    Livewire::test(DemoPrint::class, ['rows' => 3])->call('printPdf')
        ->assertNoFileDownloaded()
        ->assertDispatched('dania-toast', text: 'حدث خطأ غير متوقع. حاول مرة أخرى.', kind: 'e');

    expect(AuditLog::where('action', 'download')->count())->toBe(0);
});
