<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-064: the monthly calendar counts the bookings of each day (BR-110). It groups by the booking date
 * (bookings.list_at, FSD §9), filtered by branch and status, so this index covers those three columns.
 * list_at rather than starts_at: a rental or a sale can have no starts_at, and it must still show on its day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['list_at', 'branch_id', 'status'], 'bookings_calendar_index');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_calendar_index');
        });
    }
};
