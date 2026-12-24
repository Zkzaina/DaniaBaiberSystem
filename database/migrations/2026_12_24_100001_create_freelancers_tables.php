<?php

use App\Support\ArabicText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-021 · freelancers (FSD §10 freelancers; ERD v0.1 freelancers, freelancer_role_fees).
 * - The WhatsApp number is stored as 962… (CMP-08) and belongs to one freelancer outside the trash (A-62, E-352):
 *   MySQL has no partial unique index, so the unique index sits on a generated column that is NULL in the trash
 *   (as customers.live_phone). The form also checks it first, to name the other freelancer.
 * - name_search: the folded name for CMP-02 and the general search (US-007), as customers.name_search.
 * - freelancer_role_fees: a person's roles (SET-04 «أدوار الفري لانسرز») and usual fee per role, NULL when none.
 * - The deferred keys booking_assignments.freelancer_id and payables.freelancer_id now point here (FOUNDATION).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('freelancers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('whatsapp', 20);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->string('live_whatsapp', 20)->nullable()->storedAs('(case when `deleted_at` is null then `whatsapp` end)');
            $table->unique('live_whatsapp');
            $table->string('name_search', 100)->nullable()->storedAs(ArabicText::sqlExpression('name'));
            $table->index('name_search');
            $table->index(['is_active', 'name']);
        });

        Schema::create('freelancer_role_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelancer_id')->constrained('freelancers')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('freelancer_roles')->restrictOnDelete();
            $table->unsignedBigInteger('usual_fee_fils')->nullable();
            $table->timestamps();

            $table->unique(['freelancer_id', 'role_id']);
        });

        Schema::table('booking_assignments', fn (Blueprint $table) => $table->foreign('freelancer_id')->references('id')->on('freelancers')->restrictOnDelete());
        Schema::table('payables', fn (Blueprint $table) => $table->foreign('freelancer_id')->references('id')->on('freelancers')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('payables', fn (Blueprint $table) => $table->dropForeign(['freelancer_id']));
        Schema::table('booking_assignments', fn (Blueprint $table) => $table->dropForeign(['freelancer_id']));
        Schema::dropIfExists('freelancer_role_fees');
        Schema::dropIfExists('freelancers');
    }
};
