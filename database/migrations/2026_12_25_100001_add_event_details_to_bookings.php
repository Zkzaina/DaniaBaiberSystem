<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-030 · BKG-03 step 1 and «عناصر الحفل».
 *
 * - event_date: field 4, kept on its own because a draft may have no start time yet (only branch, type and date
 *   are required, A-35). starts_at/ends_at are full DATETIME values (FOUNDATION); ends_at can fall on the next day (A-22).
 * - address: field 9 «العنوان التفصيلي» (300).
 * - booking_contract_elements (ERD v0.1): one row per SET-04 element chosen, with its details (300); an element
 *   appears once per booking (E-014). Elements not chosen print «لا ينطبق» (BR-044).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('event_date')->nullable()->after('event_type_id')->index();
            $table->string('address', 300)->nullable()->after('map_url');
        });

        Schema::create('booking_contract_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('element_id')->constrained('contract_elements')->restrictOnDelete();
            $table->string('value', 300)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['booking_id', 'element_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_contract_elements');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['event_date']);
            $table->dropColumn(['event_date', 'address']);
        });
    }
};
