<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): customers (FSD §10 customers; ERD v0.1 customers).
 * Name or phone is required (A-60): a rule of US-019, checked in its form, not here.
 * The phone is stored as 962… (CMP-08) and is unique among customers not in the trash (BR-101; US-019 review):
 * MySQL has no partial unique index, so the unique index sits on a generated column that is NULL in the trash.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('area', 80)->nullable();
            $table->string('source', 12)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->string('live_phone', 20)->nullable()->storedAs('(case when `deleted_at` is null then `phone` end)');
            $table->unique('live_phone');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
