<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): the bookings table was started by US-005; this adds the columns that
 * several booking stories share (FSD §10 bookings; ERD v0.1 bookings). Columns that only one story needs
 * are added by that story (see the FOUNDATION PR).
 *
 * - event_type_id: no foreign key yet; US-009 creates event_types and adds it.
 * - contract_terms_snapshot(_at): the SET-06 terms copied on confirmation (team decision 2; US-052 fills them).
 * - starts_at/ends_at index: the conflict check (US-034-a) and the list filters (US-049).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->after('branch_id', function (Blueprint $table) {
                $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
                $table->unsignedBigInteger('event_type_id')->nullable()->index();
            });
            $table->after('starts_at', function (Blueprint $table) {
                $table->dateTime('ends_at')->nullable();
                $table->boolean('postponed_without_date')->default(false);
                $table->string('venue')->nullable();
                $table->string('map_url', 500)->nullable();
                $table->string('delivery_method', 10)->nullable();
                $table->string('delivery_address')->nullable();
                $table->dateTime('delivery_at')->nullable();
                $table->dateTime('return_at')->nullable();
                $table->bigInteger('final_price_fils')->default(0);
                $table->text('notes')->nullable();
            });
            $table->after('created_by', function (Blueprint $table) {
                $table->string('cancel_reason')->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->dateTime('completed_at')->nullable();
                $table->string('review_token', 64)->nullable()->unique();
                $table->longText('contract_terms_snapshot')->nullable();
                $table->dateTime('contract_terms_snapshot_at')->nullable();
            });

            $table->index(['starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['cancelled_by']);
            $table->dropIndex(['starts_at', 'ends_at']);
            $table->dropUnique(['review_token']);
            $table->dropIndex(['event_type_id']);
            $table->dropColumn([
                'customer_id', 'event_type_id', 'ends_at', 'postponed_without_date', 'venue', 'map_url',
                'delivery_method', 'delivery_address', 'delivery_at', 'return_at', 'final_price_fils', 'notes',
                'cancel_reason', 'cancelled_at', 'cancelled_by', 'completed_at', 'review_token',
                'contract_terms_snapshot', 'contract_terms_snapshot_at',
            ]);
        });
    }
};
