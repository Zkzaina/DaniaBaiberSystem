<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-039 (BKG-12, BKG-07 #40–#41): the fines of a booking (booking_fines, ERD). A fine is never edited: it is cancelled and
 * added again (A-55). collection is now, from_security or later; payment_id is the booking payment that collected it.
 * MySQL 8.4 notes: the ERD's enums are plain strings with the values App\Enums\FineCollection and FineStatus check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings');
            $table->foreignId('violation_type_id')->constrained('violation_types');
            $table->unsignedBigInteger('amount_fils');
            $table->string('note', 255)->nullable();
            $table->string('collection', 20);
            $table->string('status', 20)->default('active');
            $table->foreignId('payment_id')->nullable()->constrained('booking_payments');
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_fines');
    }
};
