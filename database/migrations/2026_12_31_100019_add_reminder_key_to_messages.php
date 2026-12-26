<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-061-b (FSD §8: «مرة واحدة لكل حدث ومستلم»): the event-day reminders N-08 and N-09 are sent once per booking and
 * recipient. MySQL has no partial unique index, so reminder_key is a generated column that is filled only for those two
 * codes (NULL for every other message, which may repeat). Its unique index is the database's own check of the rule.
 * Never written by the application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('reminder_key', 120)->nullable()->storedAs(
                "(case when `template_code` in ('N-08', 'N-09') and `booking_id` is not null then "
                ."concat(`template_code`, ':', `booking_id`, ':', `recipient_type`, ':', coalesce(`recipient_id`, 0)) end)"
            );
            $table->unique('reminder_key');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropUnique(['reminder_key']);
            $table->dropColumn('reminder_key');
        });
    }
};
