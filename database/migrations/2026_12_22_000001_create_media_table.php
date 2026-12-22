<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ERD v0.1 «media» (DOC module): every photo in the system, attached to its owner
 * (a booking, a kosha, a freelancer, ...) under a named collection, in display order.
 * The files themselves live on the private «media» disk (FSD §7.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type', 100);
            $table->unsignedBigInteger('owner_id');
            $table->string('collection', 50);
            $table->string('path', 255);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();

            $table->index(['owner_type', 'owner_id', 'collection', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
