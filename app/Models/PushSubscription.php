<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One browser where its user switched on «إشعارات المتصفح» (US-003, A-97). Written through App\Support\PushDevices. */
class PushSubscription extends Model
{
    protected $fillable = ['user_id', 'device', 'endpoint', 'p256dh', 'auth'];

    protected $hidden = ['endpoint', 'p256dh', 'auth'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
