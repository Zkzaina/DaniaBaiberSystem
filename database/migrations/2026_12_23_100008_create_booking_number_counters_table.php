<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): the counter behind booking numbers DB-YYYY-NNNN, one sequence for both
 * branches that restarts each year (A-15). Not in the ERD: MySQL has no sequences, so US-030 locks this row
 * with SELECT … FOR UPDATE inside the save transaction (US-030 review), never MAX()+1.
 * The number generator is written by US-030, not here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_number_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_number_counters');
    }
};
