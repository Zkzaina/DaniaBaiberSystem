<?php

namespace App\Models\Concerns;

use App\Exceptions\VersionConflict;
use Illuminate\Support\Facades\DB;

/**
 * FSD §7.4 and A-23: the record's version goes up by one with every saved change.
 * A form keeps the version it opened (WithVersion) and saves through saveAtVersion(), which refuses
 * the save with VersionConflict when someone else saved in between. Needs an integer `version` column.
 */
trait Versioned
{
    public static function bootVersioned(): void
    {
        static::creating(function ($model) {
            $model->version ??= 1;
        });

        static::updating(function ($model) {
            if (! $model->isDirty('version')) {
                $model->version = (int) $model->getOriginal('version') + 1;
            }
        });
    }

    public function initializeVersioned(): void
    {
        $this->casts['version'] = 'integer';
    }

    /**
     * Save the changes only if the stored record is still at the version the form opened.
     * The row is locked while it is checked, so two saves at the same moment cannot both pass.
     *
     * @throws VersionConflict
     */
    public function saveAtVersion(int $opened): void
    {
        DB::transaction(function () use ($opened) {
            $stored = static::query()->whereKey($this->getKey())->lockForUpdate()->value('version');

            if ((int) $stored !== $opened) {
                throw new VersionConflict;
            }

            $this->version = $opened;
            $this->syncOriginalAttribute('version');
            $this->save();
        });
    }
}
