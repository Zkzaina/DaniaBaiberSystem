<?php

namespace App\Models\Concerns;

use App\Support\DemoData;
use Illuminate\Database\Eloquent\Model;

/**
 * Marks a record the demo loader creates (is_demo), so the screens show the «تجريبي» badge. Only while DemoData::$marking is on.
 */
trait MarksDemo
{
    // MySQL returns the flag as 0 or 1: the cast makes it a true boolean on every model that uses the trait.
    protected function initializeMarksDemo(): void
    {
        $this->casts['is_demo'] = 'boolean';
    }

    protected static function bootMarksDemo(): void
    {
        static::creating(function (Model $model) {
            if (DemoData::$marking) {
                $model->setAttribute('is_demo', true);
            }
        });
    }
}
