<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The line «بيانات تجريبية» (Zeina, 31-12-2026): every inner screen asks whether a demo booking is in the database
 * (DemoData::present). On the real server the answer is no, and without this index finding that out reads every booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->index('is_demo');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropIndex(['is_demo']);
        });
    }
};
