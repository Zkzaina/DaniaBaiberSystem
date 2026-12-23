<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-009 · the six reference lists of SET-04 (FSD §10; ERD v0.1 event_types, organization_categories,
 * costume_colors, contract_elements, freelancer_roles, violation_types).
 * Every list: the Arabic name (60), «الترتيب», «الحالة», the version (A-23) and soft delete (BR-006).
 * The Arabic name is unique within its list among items that are not deleted, after the CMP-02 Arabic
 * normalisation (أ/إ/آ، ة/ه، ى/ي): MySQL has no partial or folded unique index, so this is checked on saving.
 */
return new class extends Migration
{
    /** @var array<string, callable(Blueprint): void> table => its extra columns */
    private function lists(): array
    {
        return [
            'event_types' => fn (Blueprint $t) => $t->string('name_en', 60)->nullable(),   // WEB-09
            'organization_categories' => fn (Blueprint $t) => $t->string('auto_fill', 10)->nullable(),   // venue, time
            'costume_colors' => fn (Blueprint $t) => $t->char('color', 7)->default('#771d36'),
            'contract_elements' => fn (Blueprint $t) => null,
            'freelancer_roles' => fn (Blueprint $t) => null,
            'violation_types' => fn (Blueprint $t) => $t->unsignedBigInteger('default_amount_fils')->nullable(),   // A-42
        ];
    }

    public function up(): void
    {
        foreach ($this->lists() as $name => $extra) {
            Schema::create($name, function (Blueprint $table) use ($extra) {
                $table->id();
                $table->string('name', 60);
                $extra($table);
                $table->unsignedInteger('sort')->default(1);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
                $table->softDeletes();
                $table->index(['deleted_at', 'is_active', 'sort']);
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys($this->lists())) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
