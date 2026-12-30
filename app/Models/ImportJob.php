<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One SET-08 import (US-015-a, ERD import_jobs): its file, the check and import progress, and the wrong rows. */
class ImportJob extends Model
{
    public const CHECKING = 'checking';

    public const CHECKED = 'checked';

    public const IMPORTING = 'importing';

    public const DONE = 'done';

    public const FAILED = 'failed';

    protected $fillable = ['type', 'file_name', 'path', 'status', 'failure', 'progress', 'total_rows', 'ok_count', 'skipped_count', 'errors', 'record_ids', 'user_id'];

    protected function casts(): array
    {
        return ['errors' => 'array', 'record_ids' => 'array', 'progress' => 'integer', 'total_rows' => 'integer', 'ok_count' => 'integer', 'skipped_count' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function running(): bool
    {
        return in_array($this->status, [self::CHECKING, self::IMPORTING], true);
    }
}
