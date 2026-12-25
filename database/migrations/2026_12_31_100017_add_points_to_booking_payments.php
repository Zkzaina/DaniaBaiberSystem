<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-084 (BKG-10, BR-193): a payment by «نقاط الولاء» stores the points it used and the points per dinar at the time
 * (ERD booking_payments.points_used, team review: the points-per-JOD is kept with the payment). Null for every other method.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_payments', function (Blueprint $table) {
            $table->unsignedInteger('points_used')->nullable()->after('transaction_id');
            $table->unsignedSmallInteger('points_per_jod')->nullable()->after('points_used');
        });
    }

    public function down(): void
    {
        Schema::table('booking_payments', function (Blueprint $table) {
            $table->dropColumn(['points_used', 'points_per_jod']);
        });
    }
};
