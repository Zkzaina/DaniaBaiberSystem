<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): transactions, every money movement in or out (FSD §10 transactions;
 * ERD v0.1 transactions). Revenue starts «بانتظار التأكيد» (pending) until confirmed (BR-090).
 *
 * - branch_id is the branch box the money goes into or out of.
 * - tx_at: the date and time of the movement (the ERD has tx_date as a date only; FIN-03 and BKG-10 take a time).
 * - box_date: the box day it counts in (Asia/Amman), indexed with the box and the status for FIN-01, FIN-04
 *   and the closed-day check (US-065 review; US-035, US-066, US-068).
 * - number is unique; its format and generator come with the first story that creates entries (US-035).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('direction', 3);
            $table->string('kind', 20);
            $table->string('method', 16);
            $table->bigInteger('amount_fils');
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->dateTime('tx_at');
            $table->date('box_date');
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->foreignId('payable_id')->nullable()->constrained('payables')->restrictOnDelete();
            $table->string('description')->nullable();
            $table->string('status', 10)->default('pending');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'box_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
