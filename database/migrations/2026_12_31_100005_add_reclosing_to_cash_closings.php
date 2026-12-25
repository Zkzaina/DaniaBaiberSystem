<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FIN-04 · إعادة التسكير (US-068 review: one line per day keeps the first closing, the reopening with its reason,
 * and the re-closing time). The first closing stays in closed_by and closed_at; a re-closing writes reclosed_by and
 * reclosed_at. A day is closed while it has no reopening, or its re-closing comes after its reopening.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_closings', function (Blueprint $table) {
            $table->foreignId('reclosed_by')->nullable()->after('reopen_reason')->constrained('users')->restrictOnDelete();
            $table->dateTime('reclosed_at')->nullable()->after('reclosed_by');
        });
    }

    public function down(): void
    {
        Schema::table('cash_closings', function (Blueprint $table) {
            $table->dropForeign(['reclosed_by']);
            $table->dropColumn(['reclosed_by', 'reclosed_at']);
        });
    }
};
