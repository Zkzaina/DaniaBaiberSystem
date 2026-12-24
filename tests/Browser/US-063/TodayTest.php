<?php

/*
 * US-063 in a browser: DSH-02 «يومي» at phone width 360 px (no sideways scroll, the tabs, «حجوزاتي / الكل», «عرض الكل»,
 * the whole card opens BKG-07 by touch and by Enter, its buttons do their own work) and on a computer.
 */

use App\Enums\LineType;
use App\Enums\PaymentKind;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Customer;
use App\Models\User;
use App\Support\BookingBalance;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    registerDemoPages(); // Livewire needs the session between requests
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'رنا خليل']);
    $this->actingAs($this->em);
});

/** Her confirmed event so many days from today, at 19:00. */
function dshDay(int $days, array $x = []): Booking
{
    $start = now()->startOfDay()->addDays($days)->setTime(19, 0);

    return Booking::factory()->create($x + ['event_date' => $start->toDateString(), 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(3),
        'final_price_fils' => 500_000, 'paid_fils' => 500_000, 'created_by' => test()->em->id]);
}

/** The cards stay inside the page: nothing of them is cut at either side. */
const DSH_INSIDE = "[...document.querySelectorAll('.bk')].every(c => { const r = c.getBoundingClientRect(); "
    ."return r.left >= 0 && r.right <= innerWidth && [...c.querySelectorAll('*')].every(e => { const x = e.getBoundingClientRect(); return ! x.width || (x.left >= r.left && x.right <= r.right); }); })";

it('US-063 on a phone: the tabs and «حجوزاتي / الكل» change the list, and «عرض الكل» opens the rest of the follow-up lines', function () {
    $today = dshDay(0, ['venue' => 'قاعة ليالي الأندلس للأفراح والمناسبات - إربد', 'map_url' => 'https://maps.example/x', 'paid_fils' => 380_000]);
    BookingItem::factory()->ofType(LineType::Kosha)->create(['booking_id' => $today->id, 'name_snapshot' => 'كوشة الورد الأبيض', 'kosha_options' => 'الثيمة: عصري، الألوان: أبيض وذهبي']);
    Booking::factory()->rental()->create(['created_by' => $this->em->id, 'starts_at' => now()->startOfDay()->addHours(12), 'delivery_at' => now()->startOfDay()->addHours(12)]);
    $theirs = dshDay(0, ['created_by' => User::factory()->role(Role::EM)->create()->id]);
    $tomorrow = dshDay(1);
    $later = dshDay(5);
    dshDay(6);
    $far = dshDay(9);

    $page = visit('/today')->resize(360, 740);
    $page->assertSeeIn('[data-greeting]', 'رنا')->assertSee('إنجازي هذا الشهر')
        ->assertSeeIn('[data-list]', $today->number)->assertDontSeeIn('[data-list]', $theirs->number)
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript(DSH_INSIDE, true)
        ->assertMissing('[data-fo="'.$far->id.'"]')
        ->click('[data-fox]')
        ->assertVisible('[data-fo="'.$far->id.'"]')->assertMissing('[data-fox]')
        ->click('[data-tab="tomorrow"]')
        ->assertSeeIn('[data-list]', $tomorrow->number)->assertDontSeeIn('[data-list]', $today->number)
        ->click('[data-tab="soon"]')
        ->assertSeeIn('[data-list]', $later->number)->assertDontSeeIn('[data-list]', $far->number)
        ->click('[data-tab="today"]')
        ->assertSeeIn('[data-list]', $today->number)
        ->click('[data-mine="0"]')
        ->assertSeeIn('[data-list]', $theirs->number)
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});

it('US-063 a tap on the card or Enter opens BKG-07, «اتصال» does not, and «تسجيل دفعة» opens BKG-10 (AC-2)', function () {
    $b = dshDay(0, ['paid_fils' => 0, 'customer_id' => Customer::factory()->create(['phone' => '962790000101'])->id]);
    BookingPayment::factory()->kind(PaymentKind::Deposit)->create(['booking_id' => $b->id, 'amount_fils' => 380_000]);
    BookingBalance::refresh($b);
    $card = '[data-bk="'.$b->id.'"]';
    $details = parse_url(route('bkg07', $b->id), PHP_URL_PATH);

    visit('/today')->resize(360, 740)
        ->click("$card [data-call]")->assertPathIs('/today')
        ->click("$card [data-who]")->assertPathIs($details)->assertSee($b->number);

    visit('/today')->resize(360, 740)->keys($card, 'Enter')->assertPathIs($details);

    visit('/today')->resize(360, 740)->click("$card [data-pay]")
        ->assertPathIs(parse_url(route('bkg10', $b->id), PHP_URL_PATH))
        ->assertSee('المتبقي كاملاً')->assertSee('120 د.أ');
});

it('US-063 on a computer the cards stand side by side, and an empty day offers «حجز جديد»', function () {
    $b = dshDay(1);
    dshDay(1);

    visit('/today')->resize(1280, 860)
        ->assertSee('لا حجوزات اليوم.')->assertVisible('[data-new]')
        ->click('[data-tab="tomorrow"]')->assertVisible('[data-bk="'.$b->id.'"]')
        ->assertScript("(([a, b]) => a.top === b.top && a.left !== b.left)([...document.querySelectorAll('.bk')].map(c => c.getBoundingClientRect()))", true)
        ->assertScript('document.documentElement.scrollWidth <= innerWidth', true)
        ->assertScript(DSH_INSIDE, true);
});
