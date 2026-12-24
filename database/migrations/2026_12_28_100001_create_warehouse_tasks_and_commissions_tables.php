<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-036b · the records the confirmation effects create (FSD §10, ERD v0.1):
 * - warehouse_tasks and warehouse_task_items: one prep and one return task for the lines located in «المستودع»
 *   (BR-061). The task screens are US-054 and US-055.
 * - commissions: one line per confirmed event booking created by a staff member (BR-150). COM-01 is US-081.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();      // T-501 (prototype)
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->string('type', 10);                               // prep, return
            $table->dateTime('due_at');
            $table->string('status', 12);                             // new, ready, awaiting, returned, suspended, cancelled
            $table->boolean('is_modified')->default(false);           // «معدّلة» (A-74)
            $table->string('change_summary', 500)->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['status', 'due_at']);
            $table->index(['booking_id', 'type']);
        });

        Schema::create('warehouse_task_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('warehouse_tasks')->cascadeOnDelete();
            $table->string('item_type', 60);                          // App\Models\InventoryItem, App\Models\Product
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('qty');
            $table->boolean('checked')->default(false);
            $table->timestamps();
            $table->index(['item_type', 'item_id']);
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->char('month', 7);                                 // 2026-12, the month of the source date
            $table->string('kind', 12);                               // commission, henna, adjustment
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->date('source_date');
            $table->bigInteger('base_fils');
            $table->unsignedInteger('rate');                          // hundredths of a percent (2% = 200), as SET-07
            $table->bigInteger('amount_fils');
            $table->timestamps();
            $table->index(['user_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('warehouse_task_items');
        Schema::dropIfExists('warehouse_tasks');
    }
};
