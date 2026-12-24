<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-034-a: bookings.final_price_edited says the final price was typed by hand (BKG-03 field 15). While it is false the
 * final price follows the suggested price (BR-034). The column is read and written by the booking form only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('final_price_edited')->default(false)->after('final_price_fils');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('final_price_edited');
        });
    }
};
