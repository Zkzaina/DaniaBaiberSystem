<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-050 · the arrangement details of an event booking (ORG-01, ERD booking_organizations and
 * booking_organization_values, translated to MySQL 8.4).
 *
 * Deviations from the ERD, for the PR:
 *  - one row per event booking: unique (booking_id, party_no) with party_no = 1, as the team review says (C-33 is open);
 *  - a unique key on (organization_id, category_id): a category is added once to a booking (E-201);
 *  - transport_text and participants_text are kept as the ERD lists them, but nothing writes them yet: US-051 reads the
 *    driver and the team from booking_assignments, as the review says.
 * The version column is for the save check (E-905).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings');
            $table->unsignedTinyInteger('party_no')->default(1);
            $table->string('party_label', 120)->nullable();
            $table->string('time_text', 255)->nullable();          // empty = the booking's time (BR-042)
            $table->text('transport_text')->nullable();            // ERD column, not written yet (see above)
            $table->text('participants_text')->nullable();         // ERD column, not written yet (see above)
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['booking_id', 'party_no']);
        });

        Schema::create('booking_organization_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('booking_organizations')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('organization_categories');
            $table->text('value');
            $table->timestamps();

            $table->unique(['organization_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_organization_values');
        Schema::dropIfExists('booking_organizations');
    }
};
