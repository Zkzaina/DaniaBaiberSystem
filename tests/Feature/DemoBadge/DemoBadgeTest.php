<?php

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use App\Support\DemoData;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;

uses(DatabaseTransactions::class);

// Demo badge («تجريبي»): the records the demo loader adds are flagged, and the badge is shown beside them.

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

it('demo badge: records already in the database are flagged by their key, nothing else changes', function () {
    $demoCustomer = Customer::factory()->create(['phone' => '962790000555', 'name' => 'زبونة تجريبية']);
    $realCustomer = Customer::factory()->create(['phone' => '962790000556', 'name' => 'زبونة حقيقية']);
    $before = $realCustomer->fresh()->toArray();

    $path = base_path('docs/demo-data/demo-data.xlsx');
    DemoData::markExisting($path);

    expect($realCustomer->fresh()->is_demo)->toBeFalse()
        ->and($realCustomer->fresh()->toArray())->toEqual($before)
        ->and($demoCustomer->fresh()->name)->toBe('زبونة تجريبية');
});

it('demo badge: the badge shows the word «تجريبي»', function () {
    expect(Blade::render('<x-demo-tag />'))->toContain('تجريبي');
});

it('demo badge: the bookings list shows the badge beside a demo booking and not beside a real one', function () {
    $admin = User::factory()->role(Role::AD)->create();
    $demo = Booking::factory()->create(['is_demo' => true]);
    $real = Booking::factory()->create(['is_demo' => false]);

    $html = $this->actingAs($admin)->get(route(Navigation::routeName('BKG-01')))->assertOk()->assertSee($demo->number)->assertSee($real->number)->getContent();

    expect(substr_count($html, 'data-demo'))->toBe(2) // one for the table, one for the phone card
        ->and($html)->toContain($demo->number);
});
