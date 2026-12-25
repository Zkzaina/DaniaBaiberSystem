<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-038 (BKG-11, BKG-03 fields 26–28, BKG-07 #37–#39): the security deposit of a booking. Its revenue entry is a
 * transactions row (kind security); the refund is a payable of type security_refund paid through FIN-02.
 *
 * A-56 (one deposit per booking): a cancelled row (its revenue entry was cancelled, A-53) gives NULL in live_booking_id,
 * so the unique index keeps one live row per booking. MySQL has no partial unique index, hence the stored column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_security', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings');
            $table->unsignedBigInteger('amount_fils');
            $table->string('type', 20);
            $table->string('note', 255)->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions');
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestamp('recorded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('refund_payable_id')->nullable()->constrained('payables');
            $table->timestamp('refunded_at')->nullable();
            $table->unsignedBigInteger('refunded_fils')->default(0);
            $table->unsignedBigInteger('live_booking_id')->nullable()
                ->storedAs('IF(`cancelled_at` IS NULL, `booking_id`, NULL)');
            $table->unique('live_booking_id', 'booking_security_live_unique');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_security');
    }
};
