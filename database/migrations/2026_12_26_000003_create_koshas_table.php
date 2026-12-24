<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-024 · koshas and their option groups (CAT-03, CAT-04; BR-012, A-68).
 * - koshas: as services (names, descriptions, website settings FSD 6.7) plus location_id (A-70: a branch's own
 *   stock location or «المستودع»). Prices in price_entries, photos in media.
 * - kosha_option_groups («الثيمة»، «الألوان»، «الورد»…) and kosha_option_values, each with its «sort» (drag to
 *   reorder, the order BKG-03 shows). A booking keeps the chosen option as text with its group name, so these
 *   rows are replaced on every save and never soft-deleted.
 * - A group name is used once in its kosha and an option once in its group (E-652): checked in the form, as the
 *   prototype compares the trimmed text (no unique index: the MySQL collation folds more than that).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('koshas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_en', 100)->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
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

        Schema::create('kosha_option_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kosha_id')->constrained('koshas')->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['kosha_id', 'sort']);
        });

        Schema::create('kosha_option_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('kosha_option_groups')->cascadeOnDelete();
            $table->string('value', 50);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['group_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kosha_option_values');
        Schema::dropIfExists('kosha_option_groups');
        Schema::dropIfExists('koshas');
    }
};
