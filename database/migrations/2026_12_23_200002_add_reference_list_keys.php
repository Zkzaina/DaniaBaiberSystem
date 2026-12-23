<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-009 · the foreign keys FOUNDATION left for the reference lists:
 * bookings.event_type_id → event_types, booking_assignments.role_id → freelancer_roles,
 * booking_assignments.costume_color_id → costume_colors. Items are only soft-deleted (BR-006), so no cascade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreign('event_type_id')->references('id')->on('event_types')->restrictOnDelete();
        });
        Schema::table('booking_assignments', function (Blueprint $table) {
            $table->foreign('role_id')->references('id')->on('freelancer_roles')->restrictOnDelete();
            $table->foreign('costume_color_id')->references('id')->on('costume_colors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('booking_assignments', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropForeign(['costume_color_id']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['event_type_id']);
        });
    }
};
