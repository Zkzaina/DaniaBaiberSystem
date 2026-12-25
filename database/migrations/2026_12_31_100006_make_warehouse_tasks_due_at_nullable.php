<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * US-054 (INV-06): a held task («معلّقة») of a booking postponed with no new date has no date either, and shows
 * «بلا موعد» (prototype). US-040 empties it; US-055 lists it at the end of «القادمة».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_tasks', function (Blueprint $table) {
            $table->dateTime('due_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('warehouse_tasks')->whereNull('due_at')->update(['due_at' => DB::raw('COALESCE(created_at, NOW())')]);

        Schema::table('warehouse_tasks', function (Blueprint $table) {
            $table->dateTime('due_at')->nullable(false)->change();
        });
    }
};
