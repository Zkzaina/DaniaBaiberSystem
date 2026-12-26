<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-091: the dedupe key of a team alert (N-19, N-20) per recipient. It is set only by App\Support\TeamAlerts (through
 * Notices::send): the unique index keeps one alert per code, booking, assignment and recipient, even if two runs overlap.
 * Ordinary notices leave it empty (NULL); MySQL allows many NULLs in a unique index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('alert_key', 120)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropUnique(['alert_key']);
            $table->dropColumn('alert_key');
        });
    }
};
