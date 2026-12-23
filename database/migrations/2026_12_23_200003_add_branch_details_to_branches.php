<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-008 · the rest of the SET-03 branch fields (FSD §10 branches). «name» stays the Arabic name (name_ar in the FSD).
 * The columns are nullable for the branches seeded before this story; the SET-03 window requires
 * the English name, the Arabic address, the phone and the WhatsApp number on saving.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('name_en', 60)->nullable()->after('name');
            $table->string('address_en', 200)->nullable()->after('address_ar');
            $table->string('phone', 15)->nullable()->after('address_en');   // stored 962791234567 (CMP-08)
            $table->string('map_url', 500)->nullable()->after('whatsapp');
            $table->string('hours_ar', 100)->nullable()->after('map_url');
            $table->string('hours_en', 100)->nullable()->after('hours_ar');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['name_en', 'address_en', 'phone', 'map_url', 'hours_ar', 'hours_en']);
        });
    }
};
