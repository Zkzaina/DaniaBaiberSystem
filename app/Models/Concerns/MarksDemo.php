<?php

namespace App\Models\Concerns;

use App\Support\DemoData;
use Illuminate\Database\Eloquent\Model;

/**
 * Marks a new record as demo data (is_demo), so the screens show the «تجريبي» badge. DemoData::marks() holds the rule:
 * the loader's rows and, on a development machine, every booking, customer, freelancer and supplier; never the catalogue
 * or the stock, and nothing on the real server.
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
            if (DemoData::marks($model)) {
                $model->setAttribute('is_demo', true);
            }
        });
    }
}
