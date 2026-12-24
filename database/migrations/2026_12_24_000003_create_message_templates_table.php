<?php

use App\Support\TemplateDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * US-012 (SET-05): message_templates (ERD v0.1: code, body, approved_body, is_active, approval_status,
 * provider_template_id), plus the columns the screen shows: name, recipient, sent_when, the §8 default text
 * (default_body, for «استعادة النص الأصلي»), the variables of that default text, and version (E-905).
 * body: the text as last saved (waiting for approval when it differs); approved_body: the text that is sent.
 * One template per WhatsApp notice of FSD §8, seeded «معتمد» and switched on (team choice, 24-12-2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('recipient', 150);
            $table->string('sent_when', 255);
            $table->text('default_body');
            $table->text('body');
            $table->text('approved_body');
            $table->json('variables');
            $table->boolean('is_active')->default(true);
            $table->string('approval_status', 10)->default('approved');   // approved, pending, rejected
            $table->string('provider_template_id', 100)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        $now = now();
        foreach (TemplateDefaults::ALL as $code => $t) {
            preg_match_all('/\{[^{}]+\}/u', $t['body'], $m);
            DB::table('message_templates')->insert([
                'code' => $code, 'name' => $t['name'], 'recipient' => $t['recipient'], 'sent_when' => $t['sent_when'],
                'default_body' => $t['body'], 'body' => $t['body'], 'approved_body' => $t['body'],
                'variables' => json_encode(array_values(array_unique($m[0])), JSON_UNESCAPED_UNICODE),
                'is_active' => true, 'approval_status' => 'approved', 'version' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
    }
};
