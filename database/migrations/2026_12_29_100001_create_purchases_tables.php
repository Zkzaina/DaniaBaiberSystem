<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-033 · purchase orders (SUP-04, SUP-05; BR-161, BR-065; ERD v0.1 purchases, purchase_lines).
 * - One record is both the order and its shipment, with the same number PO-YYYY-NNNN (A-80): status awaiting
 *   («منتظر الاستلام» / shipment «منتظرة»), received (US-059) or cancelled. received_* and wh_note are written
 *   by WH-05 in US-059.
 * - total_fils is the sum of the lines (integer fils), the amount of the supplier's payable (type purchase).
 * - purchase_number_counters: one row per year, locked FOR UPDATE (App\Support\PurchaseNumbers).
 * - payables.purchase_id gets its foreign key (deferred by the FOUNDATION PR).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('number', 15)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->date('order_date');
            $table->date('expected_date');
            $table->string('notes', 500)->nullable();
            $table->string('status', 10)->default('awaiting');
            $table->unsignedBigInteger('total_fils')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('wh_note', 500)->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['status', 'expected_date']);
            $table->index('order_date');
        });

        Schema::create('purchase_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('unit_cost_fils');
            $table->unsignedBigInteger('total_fils');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('purchase_number_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::table('payables', function (Blueprint $table) {
            $table->foreign('purchase_id')->references('id')->on('purchases')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payables', fn (Blueprint $table) => $table->dropForeign(['purchase_id']));
        Schema::dropIfExists('purchase_number_counters');
        Schema::dropIfExists('purchase_lines');
        Schema::dropIfExists('purchases');
    }
};
