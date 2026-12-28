<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BR-080: marks the credit lines that hold what a customer paid above her booking's new price (App\Support\BookingDifference).
 * That money left the booking, so BookingBalance takes these lines off its paid amount. Not in ERD v0.1 (noted in the PR).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_credit_ledger', function (Blueprint $table) {
            $table->boolean('is_difference')->default(false)->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('customer_credit_ledger', function (Blueprint $table) {
            $table->dropColumn('is_difference');
        });
    }
};
