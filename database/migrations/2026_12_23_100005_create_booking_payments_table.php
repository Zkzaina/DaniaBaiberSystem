<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): booking_payments, the customer's payments on a booking (FSD §10;
 * ERD v0.1 booking_payments). Every payment has exactly one revenue entry in transactions (A-104), and is
 * cancelled through that entry, so, as in the ERD, a payment row is never edited or soft-deleted:
 * it has created_at only, no updated_at, deleted_at or version.
 * branch_id is the box that received it. points_used (loyalty points) is added by US-084.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('kind', 12);
            $table->string('method', 16);
            $table->bigInteger('amount_fils');
            $table->dateTime('paid_at');
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('transaction_id')->unique()->constrained('transactions')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_payments');
    }
};
