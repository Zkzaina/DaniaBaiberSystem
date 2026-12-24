<?php

/*
 * US-053 in a browser: the receipt fits a computer and a 360 px phone, «طباعة» opens the print window of the sheet,
 * and «تنزيل PDF» downloads on a computer and opens the share menu on a phone. The file here is a stand-in: the real
 * PDF is made and read in tests/Feature/US-053.
 * Manual QA: the real print window, and the real share menu of a phone.
 */

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'address_ar' => 'إربد، شارع الهاشمي', 'whatsapp' => '962791230011']);
    $this->actingAs(User::factory()->create(['name' => 'ريم']));
    $b = Booking::factory()->create(['customer_id' => Customer::factory()->create(['name' => 'سلمى أحمد'])->id]);
    $this->payment = BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 150_000]);
    $this->file = $b->number.'-إيصال-'.$this->payment->transaction->number.'.pdf';

    $this->app->instance(Printer::class, new class extends Printer
    {
        public function pdf(PrintDocument $doc): string
        {
            return '%PDF-1.4';
        }
    });
});

/** Keeps the names of the files the page downloads, instead of downloading them. */
const RCPT_CATCH_DOWNLOADS = 'window.__files = []; HTMLAnchorElement.prototype.click = function () { window.__files.push(this.download); };';

it('US-053 at 360 px the whole sheet fits the screen, and the buttons work once it has loaded', function () {
    visit(route('doc02', $this->payment->id))->on()->mobile()->resize(360, 740)
        ->assertVisible('[data-print]:enabled')
        ->assertVisible('[data-pdf]:enabled')
        ->assertMissing('[data-state=loading]')
        ->assertSee('نصف A4 أفقي على ورقة A4')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("(() => { const box = document.querySelector('.docs .pp-sheet').getBoundingClientRect(), f = document.querySelector('.docs iframe').getBoundingClientRect(); return Math.abs(box.width - f.width) < 1 && Math.abs(box.height - f.height) < 2 && box.height > 400; })()", true)
        ->assertNoJavaScriptErrors();
});

it('US-053 on a computer the sheet shows at full size, with the cut line at the middle of the paper', function () {
    visit(route('doc02', $this->payment->id))->resize(1280, 900)
        ->assertVisible('[data-print]:enabled')
        ->assertScript("document.querySelector('.docs .pp-sheet').getBoundingClientRect().width", 794)
        ->assertScript("(() => { const d = document.querySelector('.docs iframe').contentDocument; return [d.querySelector('.a4').offsetHeight, Math.round(d.querySelector('.cutline').getBoundingClientRect().top), d.querySelector('[data-from]').textContent]; })()", [1123, 561, 'سلمى أحمد'])
        ->assertNoJavaScriptErrors();
});

it('US-053 «طباعة» opens the print window for the sheet and writes the audit line, also without a connection', function () {
    $page = visit(route('doc02', $this->payment->id))->assertVisible('[data-print]:enabled');
    $page->script("window.__printed = 0; document.querySelector('.docs iframe').contentWindow.print = () => window.__printed++;
        window.__saved = 0; Livewire.hook('commit', ({ succeed }) => succeed(() => window.__saved++)); true");

    $page->click('[data-print]')->assertScript('window.__printed', 1)->assertScript('window.__saved', 1);
    expect(AuditLog::where('action', 'print_receipt')->count())->toBe(1);

    // no connection: the loaded sheet still prints, «تنزيل PDF» waits, and the line is written when it is back
    $page->script("Object.defineProperty(navigator, 'onLine', { configurable: true, get: () => window.__online }); window.__online = false; window.dispatchEvent(new Event('offline')); true");
    $page->assertVisible('[data-pdf]:disabled')
        ->click('[data-print]')->assertScript('window.__printed', 2)->wait(0.3)->assertScript('window.__saved', 1);
    expect(AuditLog::where('action', 'print_receipt')->count())->toBe(1);

    $page->script("window.__online = true; window.dispatchEvent(new Event('online')); true");
    $page->assertVisible('[data-pdf]:enabled')->assertScript('window.__saved', 2);
    expect(AuditLog::where('action', 'print_receipt')->count())->toBe(2);
});

it('US-053 on a computer «تنزيل PDF» downloads the file and says S-003', function () {
    $page = visit(route('doc02', $this->payment->id))->resize(1280, 900)->assertVisible('[data-pdf]:enabled');
    $page->script(RCPT_CATCH_DOWNLOADS.' true');

    $page->click('[data-pdf]')->assertSee(msg('S-003'))
        ->assertScript('window.__files', [$this->file]);
});

it('US-053 on a phone «تنزيل PDF» opens the share menu, and downloads the file when the menu cannot open', function () {
    $page = visit(route('doc02', $this->payment->id))->on()->mobile()->resize(360, 740)->assertVisible('[data-pdf]:enabled');
    $page->script(RCPT_CATCH_DOWNLOADS." window.__shared = [];
        Object.defineProperty(navigator, 'canShare', { configurable: true, value: () => true });
        Object.defineProperty(navigator, 'share', { configurable: true, value: async d => { window.__shared.push(d.files[0].name + ' ' + d.files[0].type); if (window.__fail) throw new DOMException('no', window.__fail); } });
        true");

    $page->click('[data-pdf]')->assertSee(msg('S-003'))
        ->assertScript('window.__shared', [$this->file.' application/pdf'])->wait(0.3)
        ->assertScript('window.__files', []);

    // closed without choosing: nothing more happens
    $page->script("window.__fail = 'AbortError'; window.__shared = []; true");
    $page->click('[data-pdf]')->assertScript('window.__shared.length', 1)->wait(0.3)->assertScript('window.__files', []);

    // the device refuses to open it: the file is downloaded
    $page->script("window.__fail = 'NotAllowedError'; window.__shared = []; true");
    $page->click('[data-pdf]')->assertScript('window.__files', [$this->file])->assertScript('window.__shared.length', 1);
});
