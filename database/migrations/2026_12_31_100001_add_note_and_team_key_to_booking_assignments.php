<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-037-a: the note of an assignment (BKG-09 field 6, sent in N-02) and E-113, «the same person with the same role
 * on one booking». MySQL has no partial unique index, so team_key is a generated column that is NULL for a removed
 * row (deleted_at set): a removed assignment does not block assigning the same person and role again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_assignments', function (Blueprint $table) {
            $table->string('note', 255)->nullable()->after('payable_id');
            $table->string('team_key', 120)->nullable()->storedAs(
                "case when deleted_at is null then concat(booking_id, '|', person_type, '|', coalesce(freelancer_id, user_id, 0), '|', role_id) end"
            );
            $table->unique('team_key');
        });
    }

    public function down(): void
    {
        Schema::table('booking_assignments', function (Blueprint $table) {
            $table->dropUnique(['team_key']);
            $table->dropColumn(['team_key', 'note']);
        });
    }
};
