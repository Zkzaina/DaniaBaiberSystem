<?php

namespace App\Models;

use App\Support\Phone;
use App\Support\RecycleBin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A row of SET-09 (US-016): read-only, over RecycleBin::query() (one UNION ALL over the soft-deleted tables).
 * Restoring goes through RecycleBin::restore() on the real record.
 */
class TrashEntry extends Model
{
    protected $table = 'trash_entries';

    protected $primaryKey = 'entry_key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['deleted_at' => 'datetime', 'record_id' => 'integer', 'deleted_by' => 'integer'];
    }

    public function newQuery(): Builder
    {
        return parent::newQuery()->fromSub(RecycleBin::query(), $this->table);
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function kindLabel(): string
    {
        return RecycleBin::KINDS[$this->kind] ?? '—';
    }

    /** «الاسم أو الرقم». */
    public function displayName(): string
    {
        if ($this->kind === 'customer' && blank($this->label)) {
            return $this->number ? Phone::format($this->number) : Customer::NO_NAME;
        }

        return (string) $this->label;
    }
}
