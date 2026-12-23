<?php

/*
 * FOUNDATION · shared booking data (tables only). AC-1: the eight migrations go down and up again cleanly
 * (with any later migration that builds on them).
 * No RefreshDatabase here: MySQL commits every table change at once, so the round trip cannot sit inside a
 * test transaction. The test ends with the schema as it started.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

const FOUNDATION_MIGRATIONS = [
    '2026_12_23_100001_create_customers_table',
    '2026_12_23_100002_add_booking_details_to_bookings',
    '2026_12_23_100003_create_payables_table',
    '2026_12_23_100004_create_transactions_table',
    '2026_12_23_100005_create_booking_payments_table',
    '2026_12_23_100006_create_booking_items_table',
    '2026_12_23_100007_create_booking_assignments_table',
    '2026_12_23_100008_create_booking_number_counters_table',
];

const FOUNDATION_TABLES = [
    'customers', 'payables', 'transactions', 'booking_payments', 'booking_items', 'booking_assignments', 'booking_number_counters',
];

it('FOUNDATION AC-1 the migrations run down and up cleanly on dania_test', function () {
    expect(DB::connection()->getDatabaseName())->toBe('dania_test');
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    $migrations = array_map(fn (string $file) => require database_path("migrations/{$file}.php"), FOUNDATION_MIGRATIONS);
    // later migrations may build on these columns (US-007's search columns use bookings.venue): they go first
    $later = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'))
        ->filter(fn ($name) => strcmp($name, FOUNDATION_MIGRATIONS[count(FOUNDATION_MIGRATIONS) - 1]) > 0)->sort()->values()
        ->map(fn ($name) => require database_path("migrations/{$name}.php"))->all();

    foreach (array_reverse($later) as $migration) {
        $migration->down();
    }
    foreach (array_reverse($migrations) as $migration) {
        $migration->down();
    }
    foreach (FOUNDATION_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }
    // US-005's bookings table stays, without the FOUNDATION columns
    expect(Schema::hasTable('bookings'))->toBeTrue()
        ->and(Schema::hasColumn('bookings', 'number'))->toBeTrue()
        ->and(Schema::hasColumn('bookings', 'customer_id'))->toBeFalse()
        ->and(Schema::hasColumn('bookings', 'contract_terms_snapshot'))->toBeFalse();

    foreach ([...$migrations, ...$later] as $migration) {
        $migration->up();
    }
    foreach (FOUNDATION_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }
    expect(Schema::hasColumns('bookings', ['customer_id', 'event_type_id', 'ends_at', 'final_price_fils', 'contract_terms_snapshot']))->toBeTrue();
});
