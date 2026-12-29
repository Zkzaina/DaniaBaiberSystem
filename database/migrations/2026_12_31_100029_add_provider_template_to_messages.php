<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-090: the provider's template and values of a message, so «إعادة الإرسال» sends exactly the same one (an addition to
 * the ERD). Empty for the messages with a secret (N-30, N-31). The index is for MSG-01 and the failed card of DSH-01.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->json('provider_template')->nullable();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn('provider_template');
        });
    }
};
