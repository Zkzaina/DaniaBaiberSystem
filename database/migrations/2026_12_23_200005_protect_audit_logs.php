<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * US-017 · audit lines are never changed or deleted (SET-10, A-93, NFR-11), in MySQL too: any UPDATE or DELETE
 * on audit_logs fails with SQLSTATE 45000, whoever sends it. There is no prune job: lines are kept at least
 * two years. The indexes the list needs (created_at, user_id, entity) and the JSON column came with the table.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['UPDATE' => 'changed', 'DELETE' => 'deleted'] as $event => $word) {
            $name = 'audit_logs_no_'.strtolower($event);
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
            DB::unprepared("CREATE TRIGGER {$name} BEFORE {$event} ON audit_logs FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit lines cannot be {$word}.'");
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_delete');
    }
};
