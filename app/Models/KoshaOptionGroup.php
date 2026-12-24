<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An option group of a kosha («الثيمة»، «الألوان»، «الورد»…), in «sort» order (US-024, BR-012). */
class KoshaOptionGroup extends Model
{
    protected $fillable = ['kosha_id', 'name', 'sort'];

    public function kosha(): BelongsTo
    {
        return $this->belongsTo(Kosha::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(KoshaOptionValue::class, 'group_id')->orderBy('sort')->orderBy('id');
    }
}
