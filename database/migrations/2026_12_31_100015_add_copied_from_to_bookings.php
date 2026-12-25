<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-044-a (BKG-17, WF-22): bookings.copied_from_id names the booking a copy was made from (ERD copied_from_id).
 * The source may be deleted later; the copy then keeps no link (nullOnDelete).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('copied_from_id')->nullable()->after('created_by')->constrained('bookings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['copied_from_id']);
            $table->dropColumn('copied_from_id');
        });
    }
};
