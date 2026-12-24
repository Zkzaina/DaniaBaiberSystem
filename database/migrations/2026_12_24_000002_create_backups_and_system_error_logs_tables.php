<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-013 (SET-11):
 * - system_error_logs (ERD v0.1): every server error with its technical details, secrets removed (NFR-20).
 * - backups: the list of the «النسخ الاحتياطي» tab. Not in ERD v0.1 (listed in the PR): one line per backup,
 *   «جارية» (running) or «مكتملة» (done), with the encrypted file on the private «backups» disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_error_logs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('occurred_at')->index();
            $table->string('source', 190);
            $table->string('message', 500);
            $table->mediumText('details')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('status', 10)->index();   // running, done
            $table->string('path')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
        Schema::dropIfExists('system_error_logs');
    }
};
