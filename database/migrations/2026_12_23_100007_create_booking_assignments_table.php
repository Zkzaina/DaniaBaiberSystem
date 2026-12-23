<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): booking_assignments, the team on a booking: freelancers and internal
 * users with role, amount, costume colour and confirmation (FSD §10; ERD v0.1 booking_assignments).
 * New assignments start «غير مؤكد» (unconfirmed, BR-055).
 *
 * Deferred foreign keys: freelancer_id → freelancers (US-021); role_id → freelancer_roles and
 * costume_color_id → costume_colors (US-009).
 * payable_id: the payable created for the assignment's amount (one per assignment, as the ERD draws it).
 * The note and the «same person, same role» unique index (E-113) are added by US-037-a.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->string('person_type', 10);
            $table->unsignedBigInteger('freelancer_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('role_id')->index();
            $table->bigInteger('amount_fils')->default(0);
            $table->unsignedBigInteger('costume_color_id')->nullable()->index();
            $table->unsignedInteger('group_no')->nullable();
            $table->string('confirmation_status', 12)->default('unconfirmed');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->foreignId('payable_id')->nullable()->unique()->constrained('payables')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_assignments');
    }
};
