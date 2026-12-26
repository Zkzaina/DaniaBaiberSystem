<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * US-069 · the customer's rating after the event (WEB-09, FSD reviews). One review per booking: the unique key on
 * booking_id keeps two submits at the same moment to one row (W-740 for the second). Reviews are read only (A-87), so there
 * is no version column and no soft delete. Stars are checked by the database too (1 to 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings');
            $table->unsignedTinyInteger('stars');
            $table->text('comment')->nullable();
            $table->string('name', 100)->nullable();
            $table->string('phone', 20)->nullable();              // 962… (CMP-08)
            $table->foreignId('event_type_id')->nullable()->constrained('event_types')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });

        DB::statement('alter table reviews add constraint reviews_stars_check check (stars between 1 and 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
