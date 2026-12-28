<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-003 AC-4 (AUTH-04 #3, A-97): the devices that may receive browser notifications, one row per browser.
 * ERD v0.1 keeps it in user_sessions.push_subscription. Our sessions table is Laravel's, whose rows come and go while a
 * device stays signed in with «تذكرني», so it has a table of its own (deviation noted in the PR).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('device')->unique();   // the browser's own cookie (PushDevices::COOKIE)
            $table->text('endpoint');   // the address its push service gave it
            $table->string('p256dh', 255);
            $table->string('auth', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
