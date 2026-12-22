<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FSD §7.4 and A-23: every editable record carries a version; a save made on an older version is refused (E-905).
 * Later stories add the same column to their own tables (App\Models\Concerns\Versioned).
 */
return new class extends Migration
{
    private const TABLES = ['users', 'branches'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('version')->default(1);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('version');
            });
        }
    }
};
