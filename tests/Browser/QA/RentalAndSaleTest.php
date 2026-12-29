<?php

/*
 * QA in a browser at 360 px: a rental (BKG-05) and a sale (BKG-06) filled in by hand from an empty form to the confirmed booking,
 * the item window over the form, and a confirmed rental changed with C-113.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\SecurityDeposits;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->actingAs(User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]));
    $this->customer = Customer::factory()->create(['name' => 'ليلى حداد', 'phone' => '962795550099']);
    $this->day = fn (int $days) => now(AmmanTime::ZONE)->addDays($days);
});
afterEach(fn () => Settings::forget());

const NO_WIDER = 'document.documentElement.scrollWidth <= document.documentElement.clientWidth';

it('QA browser: a rental from an empty form to a confirmed booking, then its return is moved', function () {
    $chairs = InventoryItem::factory()->withPrices(5_000)->create(['name' => 'كرسي ذهبي', 'quantity' => 10]);

    $page = visit(route('bkg05.new'))->resize(360, 740)
        ->type('[data-customer-picker] [data-q]', 'ليلى')->click('[data-result]')->assertPresent('[data-chosen]')
        ->type('#pickup_date', ($this->day)(5)->format('d/m/Y'))->keys('#pickup_date', 'Tab')
        ->type('#pickup_time', '10:00')->keys('#pickup_time', 'Tab')->wait(1)
        ->assertValue('#return_date', ($this->day)(6)->format('d/m/Y'))
        ->click('[data-add="inventory_item"]')->assertPresent('[data-line-window]')
        ->select('[data-item-select]', (string) $chairs->id)->wait(1)
        ->fill('#qty', '4')->click('[data-line-window] [data-save]')
        ->assertSeeIn('[data-group="inventory_item"]', 'كرسي ذهبي')
        ->assertMissing('[data-line-window]')
        ->assertSeeIn('[data-tfinal]', '20')
        ->type('#deposit', '8')->keys('#deposit', 'Tab')->wait(1)->assertSeeIn('[data-trem]', '12')
        ->click('[data-act="sec-open"]')->type('#security', '50')->keys('#security', 'Tab')->wait(1)
        ->click('label:has([data-security-type="refundable"])')->wait(1)
        ->assertScript(NO_WIDER)
        ->click('[data-rental-form] .fbar [data-save]')
        ->assertPresent('[data-confirm="C-103"]')->click('[data-confirm="C-103"] [data-ok]')
        ->assertSee('تم تأكيد الحجز');

    $b = Booking::sole();
    expect($b->status)->toBe(BookingStatus::Confirmed)->and($b->customer_id)->toBe($this->customer->id)
        ->and($b->final_price_fils)->toBe(20_000)->and(BookingBalance::remaining($b))->toBe(12_000)
        ->and(SecurityDeposits::current($b)->amount_fils)->toBe(50_000);

    $page->navigate(route('bkg05', $b->id))
        ->fill('#return_date', ($this->day)(8)->format('d/m/Y'))->keys('#return_date', 'Tab')
        ->click('[data-save-changes]')->assertPresent('[data-confirm="C-113"]')
        ->click('[data-confirm="C-113"] [data-ok]')->assertSee(msg('S-103'))
        ->assertNoJavaScriptErrors();
    expect($b->fresh()->return_at->toDateString())->toBe(($this->day)(8)->toDateString());
});

it('QA browser: a sale paid in full and ended at once, and the sold quantity leaves the stock', function () {
    $product = Product::factory()->withPrices(12_000)->create(['name' => 'مسكة ورد', 'quantity' => 6]);

    visit(route('bkg06.new'))->resize(360, 740)
        ->click('[data-add="product"]')->assertPresent('[data-line-window]')
        ->select('[data-item-select]', (string) $product->id)->wait(1)
        ->fill('#qty', '2')->click('[data-line-window] [data-save]')
        ->assertSeeIn('[data-group="product"]', 'مسكة ورد')->assertSeeIn('[data-tfinal]', '24')
        ->type('#paid_now', '24')->keys('#paid_now', 'Tab')->wait(1)
        ->assertChecked('[data-complete-now] input')   // ticked by itself (the prototype)
        ->assertScript(NO_WIDER)
        ->click('[data-sale-form] .fbar [data-save]')
        ->assertSee('DB-')->wait(1)
        ->assertNoJavaScriptErrors();

    $b = Booking::sole();
    expect($b->status)->toBe(BookingStatus::Completed)->and(BookingBalance::remaining($b))->toBe(0)
        ->and($product->fresh()->quantity)->toBe(4);
});

it('QA browser: two quick clicks on «حفظ» record one sale and one payment', function () {
    $product = Product::factory()->withPrices(12_000)->create(['name' => 'مسكة ورد', 'quantity' => 6]);

    $page = visit(route('bkg06.new'))->resize(360, 740)
        ->click('[data-add="product"]')->assertPresent('[data-line-window]')
        ->select('[data-item-select]', (string) $product->id)->wait(1)
        ->click('[data-line-window] [data-save]')->assertSeeIn('[data-tfinal]', '12')
        ->type('#paid_now', '5')->keys('#paid_now', 'Tab')->wait(1);
    $page->script('(() => { const b = document.querySelector("[data-sale-form] .fbar [data-save]"); b.click(); b.click(); b.form.requestSubmit(); })()');
    $page->wait(4);

    expect(Booking::count())->toBe(1)->and(Transaction::count())->toBe(1)->and($product->fresh()->quantity)->toBe(5);
});

it('QA browser: a rental with nothing in it shows what is missing and saves nothing', function () {
    visit(route('bkg05.new'))->resize(360, 740)
        ->click('[data-rental-form] .fbar [data-save]')->wait(1)
        ->assertPresent('.ferr')->assertMissing('[data-confirm]')
        ->assertNoJavaScriptErrors();
    expect(Booking::count())->toBe(0);
});
