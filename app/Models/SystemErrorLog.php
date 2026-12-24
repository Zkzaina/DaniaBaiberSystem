<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One server error (SET-11 «سجل أخطاء النظام», NFR-20). Written by App\Support\SystemErrors only. */
class SystemErrorLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['occurred_at', 'source', 'message', 'details'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
