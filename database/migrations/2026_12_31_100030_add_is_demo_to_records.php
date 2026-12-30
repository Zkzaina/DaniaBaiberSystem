<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demo badge («تجريبي»): the records that `demo:load` adds are marked, so the screens can show the badge beside them.
 * Team approval, 30-12-2026 (Leen and Mo'men). Only the demo loader and `demo:mark` set this flag.
 */
return new class extends Migration
{
    private const TABLES = ['users', 'customers', 'freelancers', 'suppliers', 'inventory_items', 'products', 'services', 'koshas', 'packages', 'bookings'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->boolean('is_demo')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('is_demo');
            });
        }
    }
};
