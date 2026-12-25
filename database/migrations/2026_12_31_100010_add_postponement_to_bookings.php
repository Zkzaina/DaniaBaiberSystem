<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-040 (BKG-13): a postponed booking keeps the date it had (N-06, and «أُجّل والموعد السابق» in the summary), when it was
 * postponed and why (the reason shows in the log and the summary, never in a message). The event date is already
 * nullable and bookings.postponed_without_date already exists (US-030); a rental's times are delivery_at and return_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dateTime('postponed_from')->nullable()->after('postponed_without_date');
            $table->dateTime('postponed_at')->nullable()->after('postponed_from');
            $table->string('postpone_reason', 255)->nullable()->after('postponed_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['postponed_from', 'postponed_at', 'postpone_reason']);
        });
    }
};
