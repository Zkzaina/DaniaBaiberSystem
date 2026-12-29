<?php

/*
 * QA: every GET address of the system, opened by the manager, an employee and the warehouse keeper on the shared demo data. No address may fail (500); what a role
 * may not open says 403 or 404; and nothing the warehouse keeper receives holds a customer, a phone or an amount (BR-004).
 */

use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\DemoData;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    foreach (['فرع السوق', 'فرع المول'] as $i => $name) {
        Branch::create(['name' => $name, 'sort' => $i + 1]);
    }
    DemoData::load(__DIR__.'/../../../docs/demo-data/demo-data.xlsx', 'Test12345');
});
afterEach(fn () => Settings::forget());

/** Every address to try: each route with real ids; a booking route once for each type and status there is. */
function everyAddress(): array
{
    $bookings = Booking::query()->get()->unique(fn ($b) => $b->type->value.$b->status->value)->pluck('id')->all();
    $first = fn (string $table) => DB::table($table)->limit(2)->pluck('id')->all();
    $ids = [
        'booking' => $bookings, 'payment' => BookingPayment::query()->limit(3)->pluck('id')->all(), 'task' => WarehouseTask::query()->limit(6)->pluck('id')->all(),
        'purchase' => Purchase::query()->pluck('id')->all(), 'customer' => $first('customers'), 'freelancer' => $first('freelancers'),
        'supplier' => $first('suppliers'), 'user' => $first('users'), 'review' => $first('reviews'),
        'service' => $first('services'), 'item' => $first('inventory_items'), 'product' => $first('products'), 'kosha' => $first('koshas'), 'package' => $first('packages'),
    ];
    $urls = [];
    $unknown = [];
    foreach (Route::getRoutes() as $route) {
        if (! in_array('GET', $route->methods(), true) || preg_match('#^(_|livewire|storage|up$|en-01|demo|\{lang\}|site-photos)#', $route->uri())) {
            continue;
        }
        preg_match_all('/\{(\w+)\??\}/', $route->uri(), $m);
        if ($m[1] === []) {
            $urls[] = '/'.ltrim($route->uri(), '/');
        } elseif (count($m[1]) === 1 && array_key_exists($m[1][0], $ids)) {
            foreach ([...$ids[$m[1][0]], 999999] as $id) {
                $urls[] = '/'.str_replace($m[0][0], (string) $id, $route->uri());
            }
        } else {
            $unknown[] = $route->uri();
        }
    }
    foreach ($bookings as $id) {
        foreach (['lines', 'team', 'payments', 'security', 'warehouse', 'messages', 'log'] as $tab) {
            $urls[] = "/bookings/$id?tab=$tab";
        }
    }

    return [array_values(array_unique($urls)), $unknown];
}

it('QA every screen opens for the manager, an employee and the keeper without an error, and the warehouse receives no customer and no amount', function () {
    [$urls, $unknown] = everyAddress();
    fwrite(STDERR, count($urls).' addresses; not tried: '.implode(' ', $unknown).PHP_EOL);
    $private = Customer::query()->get()->flatMap(fn ($c) => [$c->name, $c->phone])->filter()->unique()->all();
    $bad = [];
    $redirect = app('redirect');

    foreach ([Role::AD, Role::EM, Role::WH] as $role) {
        $user = User::query()->where('role', $role->value)->first() ?? User::factory()->role($role)->create();
        $user->forceFill(['must_change_password' => false])->save();
        $opened = 0;
        foreach ($urls as $url) {
            app()->instance('redirect', $redirect);   // a page that says 404 while it opens leaves Livewire's own redirector behind in this process
            $answer = $this->actingAs($user)->get($url);
            $opened += $answer->status() === 200 ? 1 : 0;
            if (! in_array($answer->status(), [200, 302, 403, 404], true)) {
                $bad[] = "{$role->value} $url: {$answer->status()} ".$answer->exception?->getMessage();
            }
            if ($answer->status() === 200 && str_contains((string) $answer->getContent(), 'قيد البناء')) {
                $bad[] = "{$role->value} $url: قيد البناء";
            }
            if ($role === Role::WH && $answer->status() === 200) {
                $html = html_entity_decode((string) $answer->getContent());
                foreach ($private as $word) {
                    if (str_contains($html, $word)) {
                        $bad[] = "WH $url shows a customer";
                    }
                }
                if (preg_match('/\d\s*د\.أ/u', $html)) {
                    $bad[] = "WH $url shows an amount";
                }
            }
        }
        fwrite(STDERR, $role->value.' opened '.$opened.PHP_EOL);
    }

    expect(array_values(array_unique($bad)))->toBe([]);
});
