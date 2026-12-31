<?php

/*
 * FOUNDATION · shared booking data (tables only). AC-1: the eight migrations go down and up again cleanly.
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

/** Later migrations that add keys to the FOUNDATION tables: they go down first and up last. */
const FOUNDATION_DEPENDENTS = [
    '2026_12_23_200001_add_search_columns_for_general_search',   // US-007 (bookings.venue)
    '2026_12_23_200002_add_reference_list_keys',   // US-009
    '2026_12_23_300001_widen_customers_area',   // US-019 (customers.area)
    '2026_12_23_300002_create_customer_credit_ledger_table',   // US-020 (customers, bookings, booking_payments)
    '2026_12_26_100001_add_list_columns_to_bookings',   // US-049 (generated columns over final_price_fils and delivery_at)
    '2026_12_27_100001_add_payment_recording_tables',   // US-035 (booking_payments.reference_no)
    '2026_12_28_100001_create_warehouse_tasks_and_commissions_tables',   // US-036b (foreign keys to bookings)
    '2026_12_29_100001_add_is_imported_to_bookings',   // US-015-b (bookings.is_imported)
    '2026_12_31_100001_add_note_and_team_key_to_booking_assignments',   // US-037-a (booking_assignments.note, team_key)
    '2026_12_31_100003_add_calendar_index_to_bookings',   // US-064 (bookings calendar index)
    '2026_12_31_100004_add_paid_directly_to_payables',   // US-066 (payables.paid_directly)
    '2026_12_31_100005_add_reclosing_to_cash_closings',   // US-068 (cash_closings.reclosed_by, reclosed_at)
    '2026_12_31_100006_make_warehouse_tasks_due_at_nullable',   // US-054 (warehouse_tasks.due_at)
    '2026_12_31_100007_create_booking_external_payments_table',   // US-034-d (booking_external_payments)
    '2026_12_31_100008_add_transport_to_bookings',   // US-037-c (bookings.transport_type, driver_assignment_id)
    '2026_12_31_100010_add_postponement_to_bookings',   // US-040 (bookings.postponed_from, postponed_at, postpone_reason)
    '2026_12_31_100011_add_product_status_to_booking_items',   // US-047 (booking_items.product_status)
    '2026_12_31_100012_create_booking_security_table',   // US-038 (booking_security: deposits and their refunds)
    '2026_12_31_100013_create_booking_fines_table',   // US-039 (booking_fines)
    '2026_12_31_100014_add_fines_to_bookings',   // US-039 (bookings.fines_fils, remaining_fils counts the fines)
    '2026_12_31_100015_add_copied_from_to_bookings',   // US-044-a (bookings.copied_from_id)
    '2026_12_31_100016_create_customer_points_ledger_table',   // US-083 (customer_points_ledger, keys to customers and bookings)
    '2026_12_31_100017_add_points_to_booking_payments',   // US-084 (booking_payments.points_used, points_per_jod)
    '2026_12_25_120000_create_payroll_sheets_table',   // US-081 (payroll_sheets: the paid state of a month, A-90)
    '2026_12_26_120001_add_salary_figures_to_payroll_sheets',   // US-082 (base, version and the figures frozen on «مصروف»)
    '2026_12_26_120002_create_payroll_adjustments_table',   // US-082 (manual adjustments of a statement)
    '2026_12_31_100018_create_morning_summaries_table',   // US-061-a (dedupe row of the morning summary N-13)
    '2026_12_31_100019_add_reminder_key_to_messages',   // US-061-b (once per booking and recipient for N-08 and N-09)
    '2026_12_31_100020_show_costume_colour_only_when_set_in_n09',   // US-061-b (N-09 colour line dropped with no colour)
    '2026_12_31_100021_create_reviews_table',   // US-069 (the customer's rating, one per booking)
    '2026_12_31_100022_add_alert_key_to_notifications',   // US-091 (the dedupe key of a team alert)
    '2026_12_31_100023_create_booking_organizations_tables',   // US-050 (ORG-01: arrangements of an event)
    '2026_12_31_100024_add_supplier_follow_up_to_booking_items',   // US-028 (booking_items: who confirmed the supplier, the times of pick-up and return)
    '2026_12_31_100026_add_is_difference_to_customer_credit_ledger',   // BR-080 (customer_credit_ledger.is_difference)
    '2026_12_31_100027_add_event_day_to_messages',   // US-061-b with US-040 (messages.event_day, reminder_key with the day)
    '2026_12_31_100028_add_handover_times_to_bookings',   // US-046 (bookings.delivered_at/by, collected_at/by)
    '2026_12_31_100029_add_provider_template_to_messages',   // US-090 (messages.provider_template, beside the keys above)
    '2026_12_31_100030_add_is_demo_to_records',   // demo badge (is_demo on the records of the demo data, team approval 30-12-2026)
    '2026_12_31_100031_add_record_ids_to_import_jobs',   // SET-08 step 5 opens the bookings made (import_jobs.record_ids)
    '2026_12_31_100032_index_is_demo_on_bookings',   // the line «بيانات تجريبية» (the index on bookings.is_demo, Zeina 31-12-2026)
];

const FOUNDATION_TABLES = [
    'customers', 'payables', 'transactions', 'booking_payments', 'booking_items', 'booking_assignments', 'booking_number_counters',
];

it('FOUNDATION AC-1 the migrations run down and up cleanly on dania_test', function () {
    expect(DB::connection()->getDatabaseName())->toBe('dania_test');
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    $migrations = array_map(fn (string $file) => require database_path("migrations/{$file}.php"), FOUNDATION_MIGRATIONS);
    $dependents = array_map(fn (string $file) => require database_path("migrations/{$file}.php"), FOUNDATION_DEPENDENTS);

    foreach (array_reverse([...$migrations, ...$dependents]) as $migration) {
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

    foreach ([...$migrations, ...$dependents] as $migration) {
        $migration->up();
    }
    foreach (FOUNDATION_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }
    expect(Schema::hasColumns('bookings', ['customer_id', 'event_type_id', 'ends_at', 'final_price_fils', 'contract_terms_snapshot']))->toBeTrue();
});
