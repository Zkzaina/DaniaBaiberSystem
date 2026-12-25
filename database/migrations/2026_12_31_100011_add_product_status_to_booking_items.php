<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-047 (BKG-06, BKG-07 #24): the state of a made-to-order product line (ordered, in_preparation, ready, delivered). Ready
 * products have no state; the column stays empty for every other line.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->string('product_status', 20)->nullable()->after('delivery_due_at');
        });
    }

    public function down(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->dropColumn('product_status');
        });
    }
};
