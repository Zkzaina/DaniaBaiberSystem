<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-028 (INV-05, BKG-07 #25 and #26): who marked a supplier as confirmed (BR-162), and when a supplier item really came
 * and went back. supplier_receive_at and supplier_return_at stay the agreed times (BKG-08 fields 13 and 14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->foreignId('supplier_confirmed_by')->nullable()->after('supplier_confirmed_at')->constrained('users')->restrictOnDelete();
            $table->dateTime('received_from_supplier_at')->nullable()->after('supplier_return_status');
            $table->dateTime('returned_to_supplier_at')->nullable()->after('received_from_supplier_at');
        });
    }

    public function down(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_confirmed_by');
            $table->dropColumn(['received_from_supplier_at', 'returned_to_supplier_at']);
        });
    }
};
