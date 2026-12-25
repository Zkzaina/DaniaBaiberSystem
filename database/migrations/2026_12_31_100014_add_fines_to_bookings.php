<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-039 (BKG-07 «المستحق», BKG-01 «المتبقي»): bookings.fines_fils holds the active fines (BookingBalance::refresh keeps it),
 * and remaining_fils now counts it: GREATEST(final price + fines − paid, 0). A stored generated column cannot read another
 * table, so the fines are copied onto the booking. The column is dropped and added again, since MySQL cannot alter its expression.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['remaining_fils']);
            $table->dropColumn('remaining_fils');
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->bigInteger('fines_fils')->default(0)->after('paid_fils');
            $table->bigInteger('remaining_fils')->storedAs('GREATEST(final_price_fils + fines_fils - paid_fils, 0)')->after('fines_fils');
            $table->index('remaining_fils');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['remaining_fils']);
            $table->dropColumn('remaining_fils');
            $table->dropColumn('fines_fils');
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->bigInteger('remaining_fils')->storedAs('GREATEST(final_price_fils - paid_fils, 0)')->after('paid_fils');
            $table->index('remaining_fils');
        });
    }
};
