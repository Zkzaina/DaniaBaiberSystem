<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-007 · GEN-01: MySQL does not treat أ/ا/إ/آ, ة/ه or ى/ي as equal, so the searched names keep a folded
 * copy in a stored generated column (review change). The search folds the typed text the same way.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('name_search', 120)->nullable()->storedAs(ArabicText::sqlExpression('name'));
            $table->index('name_search');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('venue_search')->nullable()->storedAs(ArabicText::sqlExpression('venue'));
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('venue_search'));
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['name_search']);
            $table->dropColumn('name_search');
        });
    }
};
