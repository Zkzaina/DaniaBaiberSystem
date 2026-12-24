<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-023 · services (CAT-01, CAT-02) and the shared branch prices (ERD v0.1 price_entries; FSD §10 branch_prices).
 * - price_entries: one price per catalogue or stock row and branch (BR-011). US-024 to US-027 use the same table
 *   through App\Models\Concerns\HasBranchPrices.
 * - services: the website settings (FSD 6.7) are columns shared by services, koshas, packages and products
 *   (HasWebsiteSettings). The Arabic name is unique among services outside the trash after the CMP-02 folding
 *   (E-014): MySQL has no partial or folded unique index, so it is checked in the application on name_search.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_entries', function (Blueprint $table) {
            $table->id();
            $table->string('priceable_type', 60);
            $table->unsignedBigInteger('priceable_id');
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->unsignedBigInteger('price_fils');
            $table->timestamps();

            $table->unique(['priceable_type', 'priceable_id', 'branch_id']);
            $table->index(['branch_id', 'priceable_type']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_en', 100)->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->boolean('show_on_website')->default(false);
            $table->string('price_display', 5)->default('from');   // price, from, hide (BR-171)
            $table->unsignedBigInteger('display_price_fils')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->string('name_search', 100)->nullable()->storedAs(ArabicText::sqlExpression('name'));
            $table->index('name_search');
            $table->index(['is_active', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
        Schema::dropIfExists('price_entries');
    }
};
