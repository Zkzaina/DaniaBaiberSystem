<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-027 · products (FSD §10 products; INV-03, INV-04).
 * - kind: ready or made_to_order (App\Enums\ProductKind). One quantity per product whatever the branch; the
 *   location is for display, the filter and WH-06 (gaps log). Changes go through inventory_movements.
 * - avg_cost_fils starts at the opening cost (A-71) and moves with receipts (App\Support\AverageCost, US-059);
 *   opening_cost_fils keeps what was typed at creation; last_purchase_cost_fils is set by receipts.
 * - lead_days: «مدة التجهيز بالأيام», empty by default (US-027 review).
 * - Website settings as services (FSD 6.7). The name is used once outside the trash: checked on name_search.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_en', 100)->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('kind', 15)->default('ready');
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedBigInteger('opening_cost_fils')->nullable();
            $table->unsignedBigInteger('avg_cost_fils')->default(0);
            $table->unsignedBigInteger('last_purchase_cost_fils')->nullable();
            $table->unsignedSmallInteger('lead_days')->nullable();
            $table->string('notes', 500)->nullable();
            $table->boolean('show_on_website')->default(false);
            $table->string('price_display', 5)->default('from');
            $table->unsignedBigInteger('display_price_fils')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->string('name_search', 100)->nullable()->storedAs(ArabicText::sqlExpression('name'));
            $table->index('name_search');
            $table->index(['is_active', 'name']);
            $table->index(['kind', 'quantity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
