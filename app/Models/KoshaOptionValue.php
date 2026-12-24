<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One option of a kosha option group, in «sort» order (US-024). */
class KoshaOptionValue extends Model
{
    protected $fillable = ['group_id', 'value', 'sort'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(KoshaOptionGroup::class, 'group_id');
    }
}
