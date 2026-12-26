<?php

/*
 * US-028 in a browser: INV-05 at 360 px (cards, with the buttons each state allows) and as a table on a computer, and the two
 * supplier buttons of BKG-07: «تحديث الحالة», whose menu opens inside the screen and closes with Escape, and «تأشير كمؤكد».
 */

use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->actingAs($this->em);
});

/** An item whose names are as long as a real one gets, on a confirmed event ten days from today. */
function extbItem(array $attrs = []): BookingItem
{
    return BookingItem::factory()->externalItem()->create($attrs + [
        'booking_id' => Booking::factory()->create(['created_by' => test()->em->id])->id,
        'supplier_id' => Supplier::factory()->create(['name' => 'مؤسسة زهور الشمال لتجهيز الأفراح والمناسبات'])->id,
        'name_snapshot' => 'أقواس ورد طبيعي مع ستاند ذهبي وإضاءة خلفية', 'qty' => 12, 'cost_fils' => 2_500, 'supplier_return_status' => 'ordered',
    ]);
}

/** Every button and tag of the page's cards stays inside its card, inside the screen. */
const EXTB_FITS = "document.documentElement.scrollWidth <= 360 && [...document.querySelectorAll('[data-card], [data-line], [data-supplier-line]')].filter(c => c.offsetParent).every(c => [...c.querySelectorAll('*')].filter(e => e.offsetParent && ! e.closest('.rmenu')).every(e => { const r = e.getBoundingClientRect(), k = c.getBoundingClientRect(); return r.left >= k.left - 1 && r.right <= k.right + 1; }))";

it('US-028 AC-1 AC-2 AC-3 on a phone: a card carries the item from «مطلوب» to «مُرجَع للمورد», and confirms its supplier', function () {
    $item = extbItem(['supplier_receive_at' => now()->subDay()]);   // late: every tag shows
    $card = '.only-mob [data-card="'.$item->id.'"]';

    $page = visit(route('inv05', absolute: false))->resize(360, 740);
    $page->assertVisible($card)->assertMissing('[data-row="'.$item->id.'"]')
        ->assertSeeIn($card, 'أقواس ورد طبيعي مع ستاند ذهبي وإضاءة خلفية × 12')->assertSeeIn($card, 'غير مؤكد')->assertSeeIn($card, 'متأخر')
        ->assertScript(EXTB_FITS, true)
        ->assertNoAccessibilityIssues(3)
        ->click($card.' [data-act="confirm"]')
        ->assertSee(msg('S-119'))->assertMissing($card.' [data-act="confirm"]')->assertDontSeeIn($card, 'غير مؤكد')
        ->click($card.' [data-act="received"]')
        ->assertSee(msg('S-505'))->assertSeeIn($card.' [data-status]', 'مستلم من المورد')->assertDontSeeIn($card, 'متأخر')
        ->click($card.' [data-act="returned"]')
        ->assertMissing($card)   // back with its supplier: out of the starting filter
        ->assertSee('لا توجد نتائج مطابقة.')
        ->assertNoJavaScriptErrors();

    $item->refresh();
    expect($item->supplier_return_status)->toBe('returned')->and($item->supplier_confirmed_by)->toBe($this->em->id)
        ->and($item->received_from_supplier_at)->not->toBeNull()->and($item->returned_to_supplier_at)->not->toBeNull();
});

it('US-028 on a computer: the table keeps to its own box, and its buttons work from the keyboard', function () {
    $item = extbItem();
    extbItem(['supplier_return_status' => 'received']);   // the widest row: the longest state, and its three buttons
    $row = '[data-row="'.$item->id.'"]';

    $page = visit(route('inv05', absolute: false))->resize(1280, 800);
    $page->assertVisible($row)->assertMissing('.only-mob [data-card="'.$item->id.'"]')
        ->assertScript('document.documentElement.scrollWidth <= 1280', true);
    $page->script("document.querySelector('.hdr a[data-home]').remove(); true");   // the shell's link around the logo, which is hidden on a computer (US-088)
    $page->assertNoAccessibilityIssues(3)
        ->keys($row.' [data-act="received"]', 'Enter')
        ->assertSee(msg('S-505'))->assertSeeIn($row.' [data-status]', 'مستلم من المورد')
        ->click($row.' [data-act="open"]')
        ->assertPathIs('/bookings/'.$item->booking_id)
        ->assertNoJavaScriptErrors();
});

it('US-028 BKG-07 on a phone: «تحديث الحالة» opens a menu inside the screen, Escape closes it, and a tap on the next state saves at once', function () {
    $item = extbItem();
    $line = '[data-line="'.$item->id.'"]';
    $menu = $line.' .rmenu';

    $page = visit(route('bkg07', ['booking' => $item->booking_id, 'tab' => 'lines'], false))->resize(360, 740);
    $page->assertSeeIn($line.' [data-ext-status]', 'مطلوب')->assertMissing($menu)
        ->assertScript(EXTB_FITS, true);
    // scroll to it first: the menu closes when the page moves, and the click would move it
    $page->script("new Promise(done => { document.querySelector('{$line}').scrollIntoView({ block: 'center' }); requestAnimationFrame(() => requestAnimationFrame(() => done(true))); })");
    $page->click($line.' [data-act="item-status"]')
        ->assertSeeIn($menu, 'مستلم من المورد')->assertDontSeeIn($menu, 'مُرجَع للمورد')
        ->assertScript("(() => { const r = document.querySelector('{$menu}').getBoundingClientRect(); return r.left >= 0 && r.right <= 360 && r.width > 0; })()", true)
        ->keys($line.' [data-act="item-status"]', 'Escape')
        ->assertMissing($menu)
        ->click($line.' [data-act="item-status"]')
        ->click($menu.' [data-next="received"]')
        ->assertSee(msg('S-001'))->assertSeeIn($line.' [data-ext-status]', 'مستلم من المورد')->assertMissing($menu)
        ->assertNoAccessibilityIssues(1);   // contrast and names; the order of the titles of BKG-07 is older than this story

    // the menu now holds the state after it, the last one
    $page->click($line.' [data-act="item-status"]')
        ->assertSeeIn($menu, 'مُرجَع للمورد')->click($menu.' [data-next="returned"]')
        ->assertSeeIn($line.' [data-ext-status]', 'مُرجَع للمورد')->assertMissing($line.' [data-act="item-status"]');

    // the supplier, on «الفريق»
    $page->click('[data-tab="team"]')
        ->assertSeeIn('[data-supplier-line]', 'غير مؤكد')->assertScript(EXTB_FITS, true)
        ->click('[data-supplier-line] [data-act="confirm-supplier"]')
        ->assertSee(msg('S-119'))->assertMissing('[data-act="confirm-supplier"]')
        ->assertNoJavaScriptErrors();

    expect($item->refresh()->supplier_return_status)->toBe('returned')->and($item->supplier_confirmed_by)->toBe($this->em->id);
});

it('US-028 with no connection the buttons that save are off, and «فتح الحجز» still works', function () {
    $item = extbItem();
    $off = "['received', 'confirm'].map(a => document.querySelector('.only-mob [data-card=\"{$item->id}\"] [data-act=\"' + a + '\"]').disabled).join()";

    $page = visit(route('inv05', absolute: false))->resize(360, 740);
    $page->assertScript($off, 'false,false');
    foreach ([false => 'true,true', true => 'false,false'] as $on => $expected) {
        $page->script("Object.defineProperty(navigator, 'onLine', { configurable: true, get: () => ".($on ? 'true' : 'false')." }); window.dispatchEvent(new Event('".($on ? 'online' : 'offline')."')); true");
        $page->assertScript($off, $expected);
    }
    $page->assertNoJavaScriptErrors();
});
