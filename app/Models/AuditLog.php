<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One audit line (FSD §10 audit_logs, §7.5). Written through App\Support\Audit; never changed afterwards. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor_type', 'user_id', 'action', 'entity_type', 'entity_id', 'changes', 'ip', 'device'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit lines cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit lines cannot be deleted.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
