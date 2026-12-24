<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-016 (SET-09): the recycle bin reads every soft-deleted table by deleted_at. The reference lists already
 * have an index that starts with deleted_at (US-009); customers and bookings get one here.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['customers', 'bookings'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->index('deleted_at'));
        }
    }

    public function down(): void
    {
        foreach (['customers', 'bookings'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropIndex(['deleted_at']));
        }
    }
};
