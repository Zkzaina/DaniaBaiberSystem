<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One setting (FSD §10 settings). Read and written through App\Support\Settings. The «logo» row owns the logo photo. */
class Setting extends Model
{
    public const LOGO = 'logo';

    protected $fillable = ['key', 'value', 'version', 'updated_by'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }
}
