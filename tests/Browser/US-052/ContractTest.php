<?php

/*
 * US-052 in a browser: once the Arabic fonts are in, the contract is dealt out to real A4 pages; nothing is cut off or lost
 * between them, and they fit a computer and a 360 px phone. «طباعة» and «تنزيل PDF» are the shared buttons of <x-doc-page>,
 * tested in tests/Browser/US-053; the real PDF is made and read in tests/Feature/US-052.
 * Manual QA: the real print window, and the real share menu of a phone.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\ContractElement;
use App\Models\Customer;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'address_ar' => 'إربد، شارع الهاشمي', 'whatsapp' => '962791230011']);
    $this->actingAs(User::factory()->create(['name' => 'ريم']));
    ContractElement::factory()->count(10)->create();
    $this->b = Booking::factory()->create(['status' => BookingStatus::Draft, 'customer_id' => Customer::factory()->create(['name' => 'سلمى أحمد'])->id]);
});

afterEach(fn () => Settings::forget());

/** Many lines and payments, and terms as long as SET-06 allows, with lists and lines of every kind. */
function ctrLong(Booking $b): void
{
    foreach (range(1, 45) as $i) {
        BookingItem::factory()->ofType(LineType::Service)->create(['booking_id' => $b->id, 'name_snapshot' => "خدمة $i", 'sort_order' => $i]);
    }
    BookingPayment::factory()->count(12)->create(['booking_id' => $b->id, 'amount_fils' => 10_000]);
    $words = fn (int $n) => trim(str_repeat('يلتزم العميل بالموعد ', $n));
    Settings::put('terms_cancellation', '<p>'.$words(140).'</p>');
    Settings::put('terms_deposit', '<ul>'.str_repeat('<li>'.$words(3).'</li>', 40).'</ul>');
    Settings::put('terms_security', '<ol>'.str_repeat('<li>'.$words(8).'</li>', 17).'</ol><p>'.$words(2).'</p>');
    Settings::put('terms_fines', '<p>'.implode('<br>', array_fill(0, 60, $words(2))).'<br><br>'.$words(2).'</p>');
    Settings::put('terms_other', '<p>'.str_repeat('ض', 2990).'</p>');   // one word taller than a page: its page grows
    Settings::put('footer_note', $words(4));
}

/** In the page: the A4 pages of the sheet, and its text (without the titles, which come again on every page). */
const CTR_PAGES = "const f = document.querySelector('.docs iframe'), pages = [...f.contentDocument.querySelectorAll('.page')];
    const text = d => [...d.querySelectorAll('.pb')].map(pb => { const c = pb.cloneNode(true); c.querySelectorAll('h5, thead, style').forEach(e => e.remove()); return c.textContent; }).join('').replace(/\\s+/g, '');
    const cut = p => { const b = p.querySelector('.pb'); return b.scrollHeight > b.clientHeight + 1 || b.scrollWidth > b.clientWidth; };
    const end = p => { let e = p.querySelector('.pb'); while (e.lastElementChild) e = e.lastElementChild; return e; };
    const root = f.contentDocument.documentElement, scrolls = root.scrollHeight > root.clientHeight || root.scrollWidth > root.clientWidth;";

it('US-052 AC-3 at 360 px a long draft has «مسودة», its page number and the issue time on every page, and loses nothing', function () {
    ctrLong($this->b);

    visit(route('doc01', $this->b->id))->on()->mobile()->resize(360, 740)
        ->assertVisible('[data-print]:enabled')
        ->assertVisible('[data-pdf]:enabled')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript('(() => { '.CTR_PAGES.' return pages.length > 5; })()', true)
        ->assertScript('(() => { '.CTR_PAGES." return pages.filter((p, i) => p.querySelector('[data-watermark]').textContent !== 'مسودة'
            || p.querySelector('[data-pn]').textContent !== `صفحة \${i + 1} من \${pages.length}` || ! p.querySelector('[data-issued]').textContent.startsWith('أُصدر ')
            || p.querySelector('[data-number]').textContent !== '{$this->b->number}').length; })()", 0)
        ->assertScript('(() => { '.CTR_PAGES.' return [pages.filter(cut).length, pages.filter(p => p.offsetHeight !== 1122).length, pages.filter(p => p.matches(".tall")).length]; })()', [0, 1, 1])   // A4, but for the word
        ->assertScript('(() => { '.CTR_PAGES." return text(f.contentDocument) === text(new DOMParser().parseFromString(f.srcdoc, 'text/html')); })()", true)
        ->assertScript('(() => { '.CTR_PAGES." return pages.filter(p => end(p).closest('h5, thead, [data-heading]')).length; })()", 0)   // no title alone at the foot of a page
        ->assertScript('(() => { '.CTR_PAGES." return pages.at(-1).querySelectorAll('[data-part=signatures]').length; })()", 1)
        ->assertScript('(() => { '.CTR_PAGES.' return scrolls; })()', false)   // the sheet does not scroll inside its frame
        ->assertScript("(() => { const box = document.querySelector('.docs .pp-sheet').getBoundingClientRect(), f = document.querySelector('.docs iframe').getBoundingClientRect(); return Math.abs(box.width - f.width) < 1 && Math.abs(box.height - f.height) < 2; })()", true)
        ->assertNoJavaScriptErrors();
});

it('US-052 however many lines a booking has, no page is cut, no line is lost and no title stays alone at the foot of a page', function (bool $terms) {
    if ($terms) {
        Settings::put('terms_cancellation', '<p>يلتزم العميل بالموعد.</p>');
        Settings::put('terms_security', '<p>يُعاد التأمين بعد الفحص:</p><ul><li>خلال أسبوع.</li><li>يُخصم منه بدل التالف.</li></ul>');
    }
    $page = visit(route('doc01', $this->b->id))->resize(1280, 900)->assertVisible('[data-print]:enabled');

    // the same sheet again with 0, 1, 2 … 39 more lines, so every part meets the foot of a page at some point
    $page->script("window.__bad = 'running'; (async () => {
        const source = document.querySelector('.docs iframe').srcdoc, bad = [], breaks = new Set();
        for (let n = 0; n < 40; n++) {
            const f = document.createElement('iframe');
            f.style.cssText = 'position:fixed;top:0;left:0;width:794px;height:1122px;visibility:hidden';
            f.srcdoc = source.replace(/(data-part=\"lines\"[^]*?<tbody>)/, '$1' + '<tr><td>بند</td><td>1</td><td>—</td></tr>'.repeat(n));
            document.body.append(f);
            await new Promise(done => f.onload = done);
            await f.contentWindow.sheetReady;
            const d = f.contentDocument, pages = [...d.querySelectorAll('.page')];
            if (d.querySelectorAll('[data-part=lines] tbody tr').length !== n + 1) bad.push(n + ' lines: some were lost');
            pages.forEach((p, i) => {
                const pb = p.querySelector('.pb');
                let end = pb;
                while (end.lastElementChild) end = end.lastElementChild;
                if (pb.scrollHeight > pb.clientHeight + 1 || p.offsetHeight !== 1122) bad.push(n + ' lines: page ' + (i + 1) + ' is cut');
                if (end.closest('thead, [data-heading]') || (end.closest('h5') && ! end.closest('[data-terms]:not(:has(.term))'))) bad.push(n + ' lines: a title alone on page ' + (i + 1));
                if (i < pages.length - 1) breaks.add(end.closest('[data-part]').dataset.part);
            });
            f.remove();
        }
        window.__breaks = breaks.size;
        window.__bad = bad;
    })(); true");

    $page->assertScript('window.__bad', [])
        ->assertScript('window.__breaks > 3', true);   // the page did end after several different parts
})->with(['with terms' => true, 'with no terms' => false]);

it('US-052 on a computer the pages show at full size, with W-701 above them and not on the paper', function () {
    visit(route('doc01', $this->b->id))->resize(1280, 900)
        ->assertVisible('[data-print]:enabled')
        ->assertSee(msg('W-701'))
        ->assertSee('A4 عمودي')
        ->assertScript("document.querySelector('.docs .pp-sheet').getBoundingClientRect().width", 794)
        ->assertScript("document.querySelector('[data-warn]').getBoundingClientRect().bottom <= document.querySelector('.docs').getBoundingClientRect().top", true)
        ->assertScript('(() => { '.CTR_PAGES." return [pages.filter(p => cut(p) || p.offsetHeight !== 1122).length, f.contentDocument.body.textContent.includes('لم تُضف شروط التعامل'), scrolls]; })()", [0, false, false])
        ->assertNoJavaScriptErrors();
});
