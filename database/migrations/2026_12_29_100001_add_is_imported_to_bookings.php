<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-015-b · bookings imported from SET-08 «الحجوزات القادمة» are marked, so the commission (US-081, COM-01) leaves
 * them out (review change; prototype gap log SET-08/A-91).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('is_imported')->default(false)->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('is_imported');
        });
    }
};
