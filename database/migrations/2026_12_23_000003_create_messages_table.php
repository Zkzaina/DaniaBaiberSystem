<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The WhatsApp message log (FSD §10 messages, MSG-01). Secrets in a text (a temporary password) are
 * stored masked (UC-12). booking_id gets its foreign key when the bookings table exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('template_code', 10);                 // N-30 …
            $table->string('recipient_type', 20);                // user, customer, freelancer, supplier
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('phone', 15)->nullable();             // 962791234567
            $table->text('body');
            $table->unsignedBigInteger('booking_id')->nullable()->index();
            $table->string('status', 20);                        // logged until US-090, then queued, sent, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('provider_message_id', 100)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_type', 'recipient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
