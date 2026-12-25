<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * payroll_sheets (US-081, A-90): one salary statement per staff member and month. US-081 only needs the paid state:
 * a paid month is never edited, a change in it adds an adjustment line (A-90). US-082 adds the screen.
 *
 * Deviation from ERD v0.1 (see the PR): month is CHAR(7) «YYYY-MM», the same as commissions.month, not a DATE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->char('month', 7);
            $table->string('status', 10)->default('open');   // open («مفتوح»), paid («مصروف»)
            $table->dateTime('paid_on')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_sheets');
    }
};
