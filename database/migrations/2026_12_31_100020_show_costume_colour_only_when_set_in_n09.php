<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * US-061-b (FSD §8 empty-variable rule): N-09's «لون اللباس» line must disappear when no colour is set. The stored
 * template was seeded with the plain FSD sentence, which would send «لون اللباس: {اللون}.» with the placeholder
 * unfilled. The text is changed to the project's optional-part syntax (the same words; the colour part is shown with its
 * value only). Only a row still holding the untouched default is changed: a text the team edited in SET-05 is kept.
 */
return new class extends Migration
{
    private const OLD = 'تذكير: اليوم الساعة {الوقت} مناسبة في {المكان} {رابط_الخريطة}. دورك: {الدور}. لون اللباس: {اللون}.';

    private const NEW = 'تذكير: اليوم الساعة {الوقت} مناسبة في {المكان} {رابط_الخريطة}. دورك: {الدور}.{ لون اللباس: اللون}';

    public function up(): void
    {
        $this->swap(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->swap(self::NEW, self::OLD);
    }

    private function swap(string $from, string $to): void
    {
        foreach (['body', 'approved_body'] as $column) {
            DB::table('message_templates')->where('code', 'N-09')->where($column, $from)
                ->update([$column => $to]);
        }
    }
};
