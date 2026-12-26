<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** US-082: the base salary of the month, the record version (FSD §7.4) and the figures frozen when marked «مصروف» (A-66). */
return new class extends Migration
{
    private const FROZEN = ['commission_fils', 'henna_fils', 'adjustments_fils', 'total_fils'];

    public function up(): void
    {
        Schema::table('payroll_sheets', function (Blueprint $table) {
            $table->unsignedBigInteger('base_salary_fils')->default(0)->after('month');
            $table->unsignedInteger('version')->default(1);
            // null while the statement is open; saved with its figures when it is marked «مصروف» (BR-152, review change)
            $table->bigInteger('commission_fils')->nullable();
            $table->bigInteger('henna_fils')->nullable();
            $table->bigInteger('adjustments_fils')->nullable();
            $table->bigInteger('total_fils')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payroll_sheets', function (Blueprint $table) {
            $table->dropColumn(array_merge(['base_salary_fils', 'version'], self::FROZEN));
        });
    }
};
