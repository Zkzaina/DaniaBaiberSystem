<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verification codes for «نسيت كلمة المرور» (ERD otp_codes: user_id, code_hash, expires_at, attempts, sent_count).
 * One live code per user: a new send replaces the old one («الرمز السابق يُلغى», US-002).
 * The code itself is never stored, only its hash.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);   // wrong tries on this code (5 cancel it)
            $table->unsignedSmallInteger('sent_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
    }
};
