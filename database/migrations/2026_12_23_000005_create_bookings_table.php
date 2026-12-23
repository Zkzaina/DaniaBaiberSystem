<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookings (FSD §10 bookings), started early by US-005: only the columns the hand-over needs, named as in
 * the FSD/ERD. The booking stories (US-030 and after) add the rest of the columns with their own migrations.
 *
 * - responsible_user_id: «الموظفة المسؤولة» (follow-up), handed over when she is disabled (BR-005);
 * - created_by: «مثبّتة الحجز», the commission owner, never changed by a hand-over (BR-039, BR-150).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();                    // DB-2026-0001
            $table->string('type', 10);                                // event, rental, henna, sale
            $table->string('status', 12)->default('draft');            // draft … cancelled (statuses.booking)
            $table->foreignId('branch_id')->constrained('branches');
            $table->dateTime('starts_at')->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['responsible_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
