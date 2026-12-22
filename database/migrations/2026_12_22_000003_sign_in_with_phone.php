<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-001: users sign in with their phone number, not an e-mail (FSD §10 users, §7.1).
 * Password reset uses a WhatsApp code (US-002), so Laravel's e-mail reset table goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'email_verified_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 15)->unique()->after('name');           // 962791234567 (CMP-08)
            $table->string('role', 20)->after('password');                  // sa, admin, employee, warehouse
            $table->foreignId('branch_id')->nullable()->after('role')->constrained('branches');
            $table->unsignedBigInteger('base_salary_fils')->default(0)->after('branch_id');
            $table->boolean('is_active')->default(true)->after('base_salary_fils');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->unsignedTinyInteger('failed_attempts')->default(0)->after('must_change_password');
            $table->timestamp('locked_until')->nullable()->after('failed_attempts');
            $table->timestamp('last_login_at')->nullable()->after('locked_until');
        });

        Schema::dropIfExists('password_reset_tokens');
    }

    public function down(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'role', 'base_salary_fils', 'is_active', 'must_change_password',
                'failed_attempts', 'locked_until', 'last_login_at']);
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
        });
    }
};
