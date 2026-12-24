<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-010: the settings (FSD §10 settings: key, value) and the history of the values that change calculations.
 * - settings: one row per key; a key with no row reads its default (App\Support\Settings::DEFAULTS).
 *   version: E-905 when someone else saved the key after the page was opened (§7.4).
 * - setting_history: every change of a rate (commission, henna, and the points of US-011) with the moment it takes
 *   effect, so later stories read the value in force at a given time (Settings::valueAt, BR-150, C-806).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->text('value')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('setting_history', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->dateTime('effective_at');
            $table->foreignId('changed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['key', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setting_history');
        Schema::dropIfExists('settings');
    }
};
