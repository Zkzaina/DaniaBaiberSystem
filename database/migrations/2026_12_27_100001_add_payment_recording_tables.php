<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BKG-10 · تسجيل دفعة (US-035):
 * - booking_payments.reference_no: «رقم المرجع» for CliQ and bank transfers (BKG-10 field 7, 50 characters).
 * - transaction_number_counters: one row per year, locked FOR UPDATE, for the revenue numbers RV-YYYY-NNNNN.
 * - cash_closings (ERD): the closed days of each branch box. US-068 closes and reopens days; US-035 only refuses
 *   a movement on a closed day (E-401, BR-096). A day is closed while its row has no reopened_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_payments', function (Blueprint $table) {
            $table->string('reference_no', 50)->nullable()->after('transaction_id');
        });

        Schema::create('transaction_number_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->date('closing_date');
            $table->json('totals')->nullable();          // per method, written by US-068
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('closed_at');
            $table->foreignId('reopened_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reopened_at')->nullable();
            $table->string('reopen_reason')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['branch_id', 'closing_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_closings');
        Schema::dropIfExists('transaction_number_counters');
        Schema::table('booking_payments', function (Blueprint $table) {
            $table->dropColumn('reference_no');
        });
    }
};
