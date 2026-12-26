<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-061-a (N-13, team review 22-12-2026): one row per user, code and day that the morning summary was decided for.
 * The unique key (user, code, day) is the dedupe key of the review: two runs of the job never send the same summary
 * twice (AC-3), and a day with nothing to say is not checked again. Not in ERD v0.1 (noted in the PR).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('morning_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('code', 10);
            $table->date('day');
            $table->string('outcome', 10);   // sent, nothing
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'code', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('morning_summaries');
    }
};
