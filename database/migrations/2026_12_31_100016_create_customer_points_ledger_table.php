<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-083: the customer's loyalty points book (ERD customer_points_ledger, BR-195). One row per points movement; a row is
 * never edited. The balance is the sum of the points. The earn rule of the row (earn amount and points per dinar) is a
 * snapshot taken when the row is written, so a later settings change does not move old points (US-011 AC-4).
 * kind is text, not a MySQL enum: the values are earned, redeemed, returned_payment, deducted and returned_booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_points_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('kind', 20);                              // earned, redeemed, returned_payment, deducted, returned_booking
            $table->integer('points');                               // signed: an earn is positive
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('booking_payments')->restrictOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->restrictOnDelete();
            $table->unsignedInteger('earn_amount_fils')->nullable(); // snapshot: the amount one point is earned for
            $table->unsignedInteger('points_per_jod')->nullable();   // snapshot: points worth 1 د.أ
            $table->string('note')->nullable();                      // «مكتسبة من الحجز {الرقم}»
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'id']);
            $table->index(['booking_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_points_ledger');
    }
};
