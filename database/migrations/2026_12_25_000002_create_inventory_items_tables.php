<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * US-026 · rental items (INV-01, INV-02).
 * - stock_locations gets the warehouse «المستودع» (no branch), as US-008 left it for the stock stories. An item's
 *   «الموقع» is a stock location: an active branch's own or the warehouse (A-70). US-024 and US-027 use the same.
 * - inventory_items keeps the current quantity; every change is a line of inventory_movements (A-69): «opening» when
 *   the item is made, «manual» for a change in INV-02. No website settings: INV-02 and the prototype have none (C-04).
 * - The Arabic name is unique among items outside the trash after the CMP-02 folding (E-014), checked in the
 *   application on name_search: MySQL has no partial unique index.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('stock_locations')->insert([
            'name' => 'المستودع', 'branch_id' => null, 'sort' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_en', 100)->nullable();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->boolean('is_rentable')->default(true);
            $table->string('notes', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->string('name_search', 100)->nullable()->storedAs(ArabicText::sqlExpression('name'));
            $table->index('name_search');
            $table->index(['is_active', 'name']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movable_type', 60);
            $table->unsignedBigInteger('movable_id');
            $table->integer('qty_change');
            $table->string('reason', 10);   // opening, manual, sale, cancel, receipt (FSD §10)
            $table->string('reference', 60)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['movable_type', 'movable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_items');
        DB::table('stock_locations')->whereNull('branch_id')->delete();
    }
};
