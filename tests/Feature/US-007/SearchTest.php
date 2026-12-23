<?php

/*
 * US-007 · GEN-01 البحث العام: customers and bookings (the tables that exist today), Arabic folding,
 * 2 characters minimum, 5 per group with «عرض الكل», E-904, «آخر ما فتحتِه», and no search for WH.
 */

use App\Enums\Role;
use App\Livewire\Search\GlobalSearch;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->em = User::factory()->role(Role::EM)->create();
});

function searchAs(User $u, string $q = '')
{
    return Livewire::actingAs($u)->test(GlobalSearch::class)->set('q', $q);
}

function groupOf($page, string $key): ?array
{
    return collect($page->instance()->results())->firstWhere('key', $key);
}

/* ---------- AC-1 ---------- */

it('US-007 AC-1 «فاطمه» finds the customer «فاطمة» and both her bookings', function () {
    $fatima = Customer::factory()->create(['name' => 'فاطمة']);
    $b1 = Booking::factory()->create(['customer_id' => $fatima->id]);
    $b2 = Booking::factory()->create(['customer_id' => $fatima->id]);
    Booking::factory()->create(['customer_id' => Customer::factory()->create(['name' => 'سلمى'])->id]);

    $page = searchAs($this->em, 'فاطمه');

    expect(groupOf($page, 'customer')['rows']->pluck('id')->all())->toBe([$fatima->id])
        ->and(groupOf($page, 'booking')['rows']->pluck('id')->sort()->values()->all())->toBe([$b1->id, $b2->id]);
    $page->assertSee('فاطمة')->assertSee($b1->number)->assertSee($b2->number);
});

it('US-007 AC-1 the search ignores hamza, taa marbuta, alif maqsura and diacritics, both ways', function (string $stored, string $typed) {
    $c = Customer::factory()->create(['name' => $stored]);

    expect(groupOf(searchAs($this->em, $typed), 'customer')['rows']->pluck('id')->all())->toBe([$c->id]);
})->with([
    ['أحمد العلي', 'احمد'],
    ['احمد العلي', 'أحمد'],
    ['إسراء', 'اسراء'],
    ['آمنة', 'امنه'],
    ['منى', 'مني'],
    ['فاطِمة', 'فاطمة'],
    ['هيـــا', 'هيا'],
]);

it('US-007 phone digits are found with or without spaces and the leading 0', function () {
    $c = Customer::factory()->create(['name' => 'ريم', 'phone' => '962791234567']);
    $b = Booking::factory()->create(['customer_id' => $c->id]);

    foreach (['079 123 4567', '0791234567', '1234567', '962791234567'] as $typed) {
        $page = searchAs($this->em, $typed);
        expect(groupOf($page, 'customer')['rows']->pluck('id')->all())->toBe([$c->id])
            ->and(groupOf($page, 'booking')['rows']->pluck('id')->all())->toBe([$b->id]);
    }
});

it('US-007 bookings are found by number and by venue', function () {
    $b = Booking::factory()->create(['number' => 'DB-2026-9124', 'venue' => 'قاعة الأميرة']);
    Booking::factory()->create(['venue' => 'بيت العائلة']);

    expect(groupOf(searchAs($this->em, '9124'), 'booking')['rows']->pluck('id')->all())->toBe([$b->id])
        ->and(groupOf(searchAs($this->em, 'db-2026-9124'), 'booking')['rows']->pluck('id')->all())->toBe([$b->id])
        ->and(groupOf(searchAs($this->em, 'الاميره'), 'booking')['rows']->pluck('id')->all())->toBe([$b->id]);
});

it('US-007 a booking row shows its number, customer, date and status, and never a price', function () {
    $b = Booking::factory()->create([
        'customer_id' => Customer::factory()->create(['name' => 'فاطمة'])->id,
        'starts_at' => '2027-03-14 18:00:00', 'final_price_fils' => 1_234_500,
    ]);

    searchAs($this->em, 'فاطمة')
        ->assertSee($b->number)->assertSee('14/03/2027')->assertSee(trans('statuses.booking.confirmed'))
        ->assertDontSee('1,234.500')->assertDontSee('1234.500')->assertDontSee('د.أ');
});

it('US-007 the folded columns hold the same form as ArabicText::normalize', function () {
    $c = Customer::factory()->create(['name' => 'آمِنة أحمد مُنى']);

    expect(Customer::whereKey($c->id)->value('name_search'))->toBe(ArabicText::normalize('آمِنة أحمد مُنى'))
        ->and(ArabicText::normalize('آمِنة أحمد مُنى'))->toBe('امنه احمد مني')
        ->and(ArabicText::normalize('079 123 4567'))->toBe('0791234567');
});

it('US-007 % and _ are searched as text', function () {
    Customer::factory()->create(['name' => 'سارة']);

    searchAs($this->em, '%%')->assertSee('لا توجد نتائج لـ «%%».');
    searchAs($this->em, '__')->assertSee('لا توجد نتائج لـ «__».');
});

/* ---------- AC-2 ---------- */

it('US-007 AC-2 one character runs no search: the server answers nothing and shows the hint', function () {
    Customer::factory()->create(['name' => 'فاطمة']);

    $page = searchAs($this->em, 'ف');
    expect($page->instance()->results())->toBe([]);
    $page->assertSee('اكتبي حرفين على الأقل للبحث.')->assertDontSee('data-group', false);

    expect(searchAs($this->em, '  ف  ')->instance()->results())->toBe([]);
});

/* ---------- AC-3 ---------- */

it('US-007 AC-3 more than 5 matches: 5 rows and «عرض الكل» to the list with ?q=', function () {
    $c = Customer::factory()->create(['name' => 'فاطمة']);
    Booking::factory()->count(7)->create(['customer_id' => $c->id]);

    $page = searchAs($this->em, 'فاطمه');
    $group = groupOf($page, 'booking');

    expect($group['total'])->toBe(7)->and($group['rows'])->toHaveCount(5)
        ->and($group['all'])->toBe('/bookings?q='.urlencode('فاطمه'));
    $page->assertSee('عرض الكل (7)')->assertSeeHtml('href="/bookings?q='.urlencode('فاطمه').'"');

    // one customer: no «عرض الكل» in that group
    expect(groupOf($page, 'customer')['total'])->toBe(1);
    $page->assertDontSee('عرض الكل (1)');
});

it('US-007 AC-3 «عرض الكل» of the customers opens CUS-01 with the search text', function () {
    Customer::factory()->count(6)->sequence(fn ($s) => ['name' => 'نور '.$s->index])->create();

    expect(groupOf(searchAs($this->em, 'نور'), 'customer')['all'])->toBe('/customers?q='.urlencode('نور'));
    $this->actingAs($this->em)->get('/customers?q=نور')->assertOk();
});

/* ---------- AC-4 ---------- */

it('US-007 AC-4 a row whose record was deleted after the search shows E-904', function () {
    $c = Customer::factory()->create(['name' => 'فاطمة']);
    $b = Booking::factory()->create(['customer_id' => $c->id]);
    $page = searchAs($this->em, 'فاطمة');

    $b->delete();
    $page->call('open', 'booking', $b->id)
        ->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-904') && $p['kind'] === 'e')
        ->assertNoRedirect();

    $c->delete();
    $page->call('open', 'customer', $c->id)->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-904'));
    $page->call('open', 'nothing', 1)->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-904'));
});

it('US-007 a booking opens BKG-07 and a customer opens the customer file CUS-03', function () {
    $c = Customer::factory()->create(['name' => 'فاطمة']);
    $b = Booking::factory()->create(['customer_id' => $c->id]);

    searchAs($this->em, 'فاطمة')->call('open', 'booking', $b->id)->assertRedirect(route('bkg07', $b));
    searchAs($this->em, 'فاطمة')->call('open', 'customer', $c->id)->assertRedirect('/customers/'.$c->id);

    $this->actingAs($this->em)->get('/customers/'.$c->id)->assertOk()->assertSee($c->name)->assertDontSee('قيد البناء'); // CUS-03 since US-020
});

/* ---------- «آخر ما فتحتِه» ---------- */

it('US-007 under 2 characters the window shows the last 5 records opened from it, newest first', function () {
    $customers = Customer::factory()->count(7)->sequence(fn ($s) => ['name' => 'عميلة '.$s->index])->create();
    $page = searchAs($this->em, 'عميلة');
    foreach ($customers as $c) {
        $page->call('open', 'customer', $c->id);
    }
    $page->call('open', 'customer', $customers[2]->id); // opened again: moves to the top

    $recent = searchAs($this->em)->instance()->recent();
    expect(array_column($recent, 'label'))->toBe(['عميلة 2', 'عميلة 6', 'عميلة 5', 'عميلة 4', 'عميلة 3']);

    searchAs($this->em)->assertSee('آخر ما فتحتِه')->assertSee('عميلة 6')->assertDontSee('عميلة 1');

    // a deleted one leaves the list with E-904
    $customers[6]->delete();
    $page->call('open', 'customer', $customers[6]->id)->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-904'));
    expect(array_column(searchAs($this->em)->instance()->recent(), 'label'))->not->toContain('عميلة 6');
});

/* ---------- AC-5 ---------- */

it('US-007 AC-5 a warehouse keeper has no search icon and every request to the search is refused', function () {
    $wh = User::factory()->role(Role::WH)->create();

    $this->actingAs($wh)->get('/stock/tasks')->assertDontSee('data-search', false)->assertDontSee('data-search-window', false);
    $this->actingAs($wh)->get('/search')->assertForbidden();
    Livewire::actingAs($wh)->test(GlobalSearch::class)->assertForbidden();
});

it('US-007 SA, AD and EM have the search icon and the window on every screen', function (Role $role) {
    $u = User::factory()->role($role)->create();

    $this->actingAs($u)->get('/notifications')->assertOk()
        ->assertSee('data-search', false)->assertSee('data-search-window', false)
        ->assertSee('ابحثي عن حجز أو عميل أو فري لانسر أو مورد أو صنف');
    $this->actingAs($u)->get('/search')->assertOk()->assertSee('open-search', false);
})->with([Role::SA, Role::AD, Role::EM]);

it('US-007 no results: «لا توجد نتائج لـ «{النص}».»', function () {
    searchAs($this->em, 'زينب')->assertSee('لا توجد نتائج لـ «زينب».');
});

it('US-007 the text is cut at 100 characters', function () {
    $page = searchAs($this->em, str_repeat('ا', 150));
    expect(mb_strlen($page->instance()->text()))->toBe(100);
});
