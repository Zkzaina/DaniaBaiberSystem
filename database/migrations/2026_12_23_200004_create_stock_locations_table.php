<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * US-008 · stock locations (ERD v0.1 stock_locations): where items and products are kept.
 * Every branch has its own location, made with the branch (prototype); a location without a branch
 * (the warehouse «المستودع») comes with the stock stories (US-026, US-027).
 * The branches that already exist get their location here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->foreignId('branch_id')->nullable()->unique()->constrained('branches')->restrictOnDelete();
            $table->unsignedInteger('sort')->default(1);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        foreach (DB::table('branches')->orderBy('sort')->get() as $branch) {
            DB::table('stock_locations')->insert([
                'name' => mb_substr($branch->name, 0, 60), 'branch_id' => $branch->id, 'sort' => max(1, (int) $branch->sort),
                'is_active' => $branch->is_active, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_locations');
    }
};
