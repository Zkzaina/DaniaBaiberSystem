<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-020: the customer's credit book (FSD §10 customer_credit_ledger, BR-080). Shown in CUS-01 «الرصيد الدائن» and
 * the CUS-03 tab «سجل الرصيد». The rows are written by US-041 (a cancelled booking's deposit, «+») and US-035
 * (credit used on a payment, «−»); a row is never edited. The balance is the sum of the rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_credit_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->string('direction', 3);                         // in, out
            $table->unsignedBigInteger('amount_fils');             // always positive; the direction gives the sign
            $table->foreignId('payment_id')->nullable()->constrained('booking_payments')->restrictOnDelete();
            $table->string('note')->nullable();                    // «الحركة» as the tab shows it
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['customer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_credit_ledger');
    }
};
