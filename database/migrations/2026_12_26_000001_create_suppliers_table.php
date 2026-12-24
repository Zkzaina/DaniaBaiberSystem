<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-031 · suppliers (FSD §10 suppliers: name, supplies, phone, whatsapp, notes, is_active).
 * - Phone and WhatsApp are stored as 962… (CMP-08) and are optional: a supplier without a number gets no
 *   booking messages (W-601, BR-127). Numbers are not unique (FSD SUP-02 checks only the name).
 * - The name is used once outside the trash (E-014). MySQL has no partial unique index, so the form checks it
 *   on name_search (the CMP-02 folding, as services), not with a unique index that would block deleted names.
 * - The deferred keys booking_items.supplier_id and payables.supplier_id (FOUNDATION) now point here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('supplies', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->string('name_search', 100)->nullable()->storedAs(ArabicText::sqlExpression('name'));
            $table->index('name_search');
            $table->index(['is_active', 'name']);
        });

        Schema::table('booking_items', fn (Blueprint $table) => $table->foreign('supplier_id')->references('id')->on('suppliers')->restrictOnDelete());
        Schema::table('payables', fn (Blueprint $table) => $table->foreign('supplier_id')->references('id')->on('suppliers')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('payables', fn (Blueprint $table) => $table->dropForeign(['supplier_id']));
        Schema::table('booking_items', fn (Blueprint $table) => $table->dropForeign(['supplier_id']));
        Schema::dropIfExists('suppliers');
    }
};
