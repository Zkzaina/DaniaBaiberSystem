<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-015-a · SET-08 (ERD import_jobs): one row per uploaded file. The check and the import run in a queued job,
 * which writes its progress here; the wrong rows and their reasons stay in `errors` for the error file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                 // customers, freelancers, items, products, bookings
            $table->string('file_name', 255);
            $table->string('path', 255)->nullable();    // the uploaded file on the «imports» disk, removed after the import
            $table->string('status', 12);               // checking, checked, importing, done, failed
            $table->string('failure', 10)->nullable();  // E-811, E-812 or E-900 when the file cannot be used
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedSmallInteger('total_rows')->default(0);
            $table->unsignedSmallInteger('ok_count')->default(0);
            $table->unsignedSmallInteger('skipped_count')->default(0);
            $table->json('errors')->nullable();         // [{row, values, errors: [[column, message]]}]
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_jobs');
    }
};
