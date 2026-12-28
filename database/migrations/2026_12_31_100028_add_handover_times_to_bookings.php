<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-046 (BKG-07 «المستودع»: «التسليم الفعلي» and «الاستلام الفعلي»): when the rental items really went out and came back,
 * and who recorded it. Written by HandoverWindow only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dateTime('delivered_at')->nullable();
            $table->foreignId('delivered_by')->nullable()->constrained('users');
            $table->dateTime('collected_at')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivered_by');
            $table->dropConstrainedForeignId('collected_by');
            $table->dropColumn(['delivered_at', 'collected_at']);
        });
    }
};
