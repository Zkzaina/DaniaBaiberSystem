<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * The rows of a record's «السجل» tab (CMP-15): newest first, one row per changed field.
 * Only SA and AD may read them (BRD 5 note 3); the check is here, on the server, not only in the screen.
 */
final class AuditHistory
{
    public const GATE = 'view-audit';

    /** Registered in AppServiceProvider. */
    public static function allows(?User $user): bool
    {
        return (bool) $user?->hasRole(Role::SA, Role::AD);
    }

    /**
     * @return list<array{at: string, user: string, action: string, field: string, from: string, to: string}>
     */
    public static function rows(Model $entity): array
    {
        Gate::authorize(self::GATE);

        $lines = AuditLog::query()->with('user')
            ->where('entity_type', $entity->getMorphClass())
            ->where('entity_id', $entity->getKey())
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($lines as $line) {
            $base = [
                'at' => AmmanTime::dateTime($line->created_at),
                'user' => self::actor($line),
                'action' => self::action($line->action),
            ];
            foreach (self::fieldRows($line->changes) as $r) {
                $rows[] = $base + $r;
            }
        }

        return $rows;
    }

    public static function action(string $key): string
    {
        return __('audit.actions')[$key] ?? $key;
    }

    /** The staff member's name; «دعم بياناتي» for SA; «النظام» for scheduled jobs; «العميل عبر الرابط» for the public review page (FSD §4.1, SET-10). */
    public static function actor(AuditLog $line): string
    {
        return match (true) {
            $line->actor_type === 'system' => __('audit.actors.system'),
            $line->actor_type === 'customer' => __('audit.actors.customer'),
            $line->user?->role === Role::SA => __('audit.actors.sa'),
            $line->user !== null => $line->user->name,
            default => Audit::NONE,
        };
    }

    /** Lines written with Audit::row() give their rows; any other line shows as one row without a field. */
    public static function fieldRows(?array $changes): array
    {
        $rows = array_values(array_filter(
            is_array($changes) && array_is_list($changes) ? $changes : [],
            fn ($r) => is_array($r) && isset($r['field'], $r['from'], $r['to']),
        ));

        return $rows
            ? array_map(fn ($r) => ['field' => (string) $r['field'], 'from' => (string) $r['from'], 'to' => (string) $r['to']], $rows)
            : [['field' => Audit::NONE, 'from' => Audit::NONE, 'to' => Audit::NONE]];
    }
}
