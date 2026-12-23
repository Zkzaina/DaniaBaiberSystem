<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): payables, amounts owed (FSD §10 payables; ERD v0.1 payables).
 * Partial payments add to paid_fils and the payable stays «مستحق» until paid in full (A-64; US-066).
 *
 * Deferred foreign keys (their tables come later): freelancer_id → freelancers (US-021),
 * supplier_id → suppliers (US-031), purchase_id → purchases (US-033).
 * cancelled_by/cancelled_at are not in the ERD: FIN-02 shows who cancelled and when (US-066 AC-4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payables', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->unsignedBigInteger('freelancer_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('supplier_id')->nullable()->index();
            $table->unsignedBigInteger('purchase_id')->nullable()->index();
            $table->string('description')->nullable();
            $table->bigInteger('amount_fils');
            $table->bigInteger('paid_fils')->default(0);
            $table->date('due_date');
            $table->string('status', 10)->default('due');
            $table->string('cancel_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payables');
    }
};
