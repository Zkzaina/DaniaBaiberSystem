<?php

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Freelancer;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use App\Models\Supplier;
use App\Models\User;
use App\Support\DemoData;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/*
 * Demo badge («تجريبي») and the line «بيانات تجريبية». The rule (Zeina, 31-12-2026): bookings, customers, freelancers and
 * suppliers are demo data until the real server, which starts empty; the catalogue and the stock are real from the start.
 */

it('demo badge: a record created while the demo loader runs is flagged, a real one is not', function () {
    DemoData::$marking = true;
    try {
        $demo = Supplier::create(['name' => 'مورد تجريبي']);
    } finally {
        DemoData::$marking = false;
    }
    $real = Supplier::create(['name' => 'مورد حقيقي']);

    expect($demo->fresh()->is_demo)->toBeTrue()
        ->and($real->fresh()->is_demo)->toBeFalse();
});

it('demo badge: the loader never flags the catalogue or the stock', function () {
    DemoData::$marking = true;
    try {
        $rows = [InventoryItem::factory()->create(), Product::factory()->create(), Service::factory()->create(), Kosha::factory()->create(), Package::factory()->create()];
    } finally {
        DemoData::$marking = false;
    }

    expect(array_map(fn ($row) => $row::class, $rows))->toBe(DemoData::REAL);
    foreach ($rows as $row) {
        expect($row->fresh()->is_demo)->toBeFalse();
    }
});

it('demo badge: what is made by hand is demo data on a development machine, and never on the real server', function (string $environment, bool $demo) {
    app()->detectEnvironment(fn () => $environment);

    $rows = [Booking::factory()->create(), Customer::factory()->create(), Freelancer::factory()->create(), Supplier::factory()->create()];

    expect(array_map(fn ($row) => $row::class, $rows))->toBe(DemoData::DEMO);
    foreach ($rows as $row) {
        expect($row->fresh()->is_demo)->toBe($demo);
    }
    expect(Kosha::factory()->create()->fresh()->is_demo)->toBeFalse()
        ->and(InventoryItem::factory()->create()->fresh()->is_demo)->toBeFalse()
        ->and(User::factory()->create()->fresh()->is_demo)->toBeFalse();
})->with([['local', true], ['production', false], ['testing', false]]);

it('demo badge: demo:mark flags every booking, customer, freelancer and supplier, clears the catalogue, and changes nothing else', function () {
    $rows = [Booking::factory()->create(), Customer::factory()->create(), Freelancer::factory()->create(), Supplier::factory()->create()];
    $catalogue = [Kosha::factory()->create(['is_demo' => true]), InventoryItem::factory()->create(['is_demo' => true]), Package::factory()->create(['is_demo' => true])];
    $user = User::factory()->create();
    $before = array_map(fn ($row) => Arr::except($row->fresh()->getAttributes(), 'is_demo'), [...$rows, ...$catalogue, $user]);
    $this->travel(5)->minutes();

    $this->artisan('demo:mark')->assertExitCode(0);

    foreach ($rows as $row) {
        expect($row->fresh()->is_demo)->toBeTrue();
    }
    foreach ($catalogue as $row) {
        expect($row->fresh()->is_demo)->toBeFalse();
    }
    expect($user->fresh()->is_demo)->toBeFalse()
        ->and(array_map(fn ($row) => Arr::except($row->fresh()->getAttributes(), 'is_demo'), [...$rows, ...$catalogue, $user]))->toBe($before)
        ->and(DemoData::markExisting())->toBe(['bookings' => 0, 'customers' => 0, 'freelancers' => 0, 'suppliers' => 0,
            'inventory_items' => 0, 'products' => 0, 'services' => 0, 'koshas' => 0, 'packages' => 0]);
});

it('demo badge: demo:mark refuses the real server', function () {
    $booking = Booking::factory()->create();
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('demo:mark')->assertExitCode(1);

    expect($booking->fresh()->is_demo)->toBeFalse();
});

it('demo badge: the badge shows the word «تجريبي»', function () {
    expect(Blade::render('<x-demo-tag />'))->toContain('تجريبي');
});

it('demo badge: the bookings list shows the badge beside a demo booking and not beside a real one', function () {
    $admin = User::factory()->role(Role::AD)->create();
    $demo = Booking::factory()->create(['is_demo' => true]);
    $real = Booking::factory()->create(['is_demo' => false]);

    $html = $this->actingAs($admin)->get(route(Navigation::routeName('BKG-01')))->assertOk()->assertSee($demo->number)->assertSee($real->number)->getContent();

    expect(substr_count($html, 'data-demo>'))->toBe(2) // one for the table, one for the phone card
        ->and($html)->toContain($demo->number);
});

it('demo badge: every role reads «بيانات تجريبية» on top of its screens while a demo booking is there', function (Role $role) {
    $user = User::factory()->role($role)->create();
    $home = route($user->homeRoute());

    Booking::factory()->create(['is_demo' => false]);
    $this->actingAs($user)->get($home)->assertOk()->assertDontSee('data-demo-bar', false);

    Booking::factory()->create(['is_demo' => true]);
    $this->actingAs($user)->get($home)->assertOk()
        ->assertSee('data-demo-bar', false)
        ->assertSee('بيانات تجريبية: الحجوزات والعملاء والحسابات هنا للتجربة فقط.');
})->with([Role::SA, Role::AD, Role::EM, Role::WH]);

it('demo badge: the sign-in screen carries no line', function () {
    Booking::factory()->create(['is_demo' => true]);

    $this->get(route('login'))->assertOk()->assertDontSee('data-demo-bar', false);
});

it('demo badge: asking whether a demo booking is there is one query, on an indexed column', function () {
    Booking::factory()->count(3)->create();
    DB::enableQueryLog();
    expect(DemoData::present())->toBeFalse();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toHaveCount(1)
        ->and($queries[0]['query'])->toContain('`is_demo` = ?')
        ->and(Schema::hasIndex('bookings', ['is_demo']))->toBeTrue();
});
