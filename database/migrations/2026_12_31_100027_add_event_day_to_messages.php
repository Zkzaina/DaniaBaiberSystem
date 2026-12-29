<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-061-b with US-040: a reminder (N-08, N-09) is sent once per booking, recipient and event day. messages.event_day is the
 * day it was about, so a booking postponed after its reminder reminds again on the new day. The generated reminder_key is
 * dropped and added again, since MySQL cannot alter its expression.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->key(true);
    }

    public function down(): void
    {
        $this->key(false);
    }

    private function key(bool $withDay): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropUnique(['reminder_key']);
            $table->dropColumn('reminder_key');
        });
        Schema::table('messages', fn (Blueprint $table) => $withDay ? $table->date('event_day')->nullable() : $table->dropColumn('event_day'));
        Schema::table('messages', function (Blueprint $table) use ($withDay) {
            $table->string('reminder_key', 120)->nullable()->storedAs($withDay
                ? "(case when `template_code` in ('N-08', 'N-09') and `booking_id` is not null then "
                ."concat(`template_code`, ':', `booking_id`, ':', `recipient_type`, ':', coalesce(`recipient_id`, 0), if(`event_day` is null, '', concat(':', `event_day`))) end)"
                : "(case when `template_code` in ('N-08', 'N-09') and `booking_id` is not null then "
                ."concat(`template_code`, ':', `booking_id`, ':', `recipient_type`, ':', coalesce(`recipient_id`, 0)) end)");
            $table->unique('reminder_key');
        });
    }
};
