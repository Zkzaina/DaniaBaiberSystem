<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The branch details the top of every printed page shows (CMP-12, FSD §10 branches: address_ar, whatsapp).
 * The manager fills them in from SET-03; until then the page shows the branch name only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('address_ar', 255)->nullable()->after('name');
            $table->string('whatsapp', 15)->nullable()->after('address_ar'); // stored 962791234567
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['address_ar', 'whatsapp']);
        });
    }
};
