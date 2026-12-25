<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-066 (FIN-02, UC-21 still open): a payable paid directly on creation (a security refund, a standalone expense
 * «مدفوع الآن») shows «إلغاء الحركة» instead of «إلغاء الدفع». Set by the stories that create such payables
 * (US-038, US-067); nothing sets it yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payables', function (Blueprint $table) {
            $table->boolean('paid_directly')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('payables', function (Blueprint $table) {
            $table->dropColumn('paid_directly');
        });
    }
};
