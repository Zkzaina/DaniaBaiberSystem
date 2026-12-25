<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-037-c (BKG-07 #34, BKG-03 fields 18–19): the booking's transport is none, a driver or a ride app (BR-048).
 * A driver is one assignment of the team with the role «سائق»; driver_assignment_id points at it. Changing the driver
 * removes the old assignment in BookingTransport, so the key is cleared with it (nullOnDelete for a hard delete).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('transport_type', 10)->default('none')->after('notes');
            $table->unsignedBigInteger('driver_assignment_id')->nullable()->after('transport_type');
            $table->foreign('driver_assignment_id')->references('id')->on('booking_assignments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['driver_assignment_id']);
            $table->dropColumn(['transport_type', 'driver_assignment_id']);
        });
    }
};
