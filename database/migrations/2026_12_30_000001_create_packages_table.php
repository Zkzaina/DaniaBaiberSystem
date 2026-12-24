<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-025 · الباقات (CAT-05, CAT-06; BR-011, BR-013; ERD v0.1 packages, package_items).
 * - packages: as services (names, descriptions, website settings FSD 6.7, status), plus booking_note (field 12, 500).
 *   Prices per branch live in price_entries (HasBranchPrices); photos in media.
 * - package_items: item_type (LineType value: service, kosha, inventory_item, product) and item_id, polymorphic,
 *   so no foreign key on item_id (checked in the form, US-025 review); qty ≥ 1; sort is the order copied to the
 *   booking. A package never holds another package. Deleting a package soft-deletes it only; its lines stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_en', 100)->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('booking_note', 500)->nullable();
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
        });

        Schema::create('package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_items');
        Schema::dropIfExists('packages');
    }
};
