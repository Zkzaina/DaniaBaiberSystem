<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-034-d (BKG-08 «مدفوع خارجي», BR-083): a cost paid outside the business, listed inside a booking. It is not a booking
 * line: it never enters the suggested price, and it lowers the booking's profit (BookingProfit). payable_id is set when
 * the booking is confirmed (US-036 writes the payable). The ERD lists booking_external_payments with (booking_id, name,
 * amount_fils, payable_id); payee is added here because BKG-08 field 17 «الجهة المستفيدة» has it in the FSD.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_external_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->string('name', 100);
            $table->string('payee', 100)->nullable();
            $table->unsignedBigInteger('amount_fils');
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_external_payments');
    }
};
