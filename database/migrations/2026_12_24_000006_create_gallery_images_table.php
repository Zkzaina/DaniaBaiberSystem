<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-018 · SET-12 «المعرض» (ERD gallery_images): one row per gallery photo with its category and short caption in
 * Arabic and English. The file itself is a media row of the gallery section on the public «website» disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->unique()->constrained('media')->cascadeOnDelete();
            $table->string('category', 20)->default('other');   // weddings, henna, kosha, other
            $table->string('caption_ar', 100)->default('');
            $table->string('caption_en', 100)->default('');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index('sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_images');
    }
};
