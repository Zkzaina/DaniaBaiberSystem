<?php

use App\Support\WebsiteDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * US-018 (SET-12): website_content, one row per tab (home, about, contact, seo) with its fields as JSON,
 * each text as {"ar": …, "en": …}. version for E-905; updated_by for the audit. The photos (hero, about,
 * gallery_images and the public media disk) come with the second PR of US-018.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_content', function (Blueprint $table) {
            $table->id();
            $table->string('section', 20)->unique();     // home, about, contact, seo
            $table->json('content');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        $branch = DB::table('branches')->where('is_active', true)->orderBy('sort')->orderBy('id')->value('id');
        $now = now();
        foreach (WebsiteDefaults::sections($branch) as $section => $content) {
            DB::table('website_content')->insert([
                'section' => $section, 'content' => json_encode($content, JSON_UNESCAPED_UNICODE),
                'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('website_content');
    }
};
