<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BKG-01 · قائمة الحجوزات (US-049), NFR-04 (10,000 bookings a year for 5 years):
 * - paid_fils: what the customer has paid, kept by the payment, fine and cancellation services
 *   (US-035, US-039, US-041 update it); 0 until US-035.
 * - remaining_fils: final price minus paid, never below 0 (KPI-14), stored so «المتبقي» sorts and filters
 *   on an index. US-039 adds the fines to its expression.
 * - list_at: the date and time the list shows and sorts by: the start, else the hand-over (rental),
 *   else the event date of a draft with no time yet.
 * - Indexes on (status, list_at), remaining and creation date; branch, follower and creator are already indexed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->bigInteger('paid_fils')->default(0)->after('final_price_fils');
            $table->bigInteger('remaining_fils')->storedAs('GREATEST(final_price_fils - paid_fils, 0)')->after('paid_fils');
            $table->dateTime('list_at')->nullable()
                ->storedAs('COALESCE(starts_at, delivery_at, CAST(event_date AS DATETIME))')->after('return_at');

            $table->index(['status', 'list_at']);
            $table->index('list_at');
            $table->index('remaining_fils');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['status', 'list_at']);
            $table->dropIndex(['list_at']);
            $table->dropIndex(['remaining_fils']);
            $table->dropIndex(['created_at']);
            $table->dropColumn(['list_at', 'remaining_fils', 'paid_fils']);
        });
    }
};
