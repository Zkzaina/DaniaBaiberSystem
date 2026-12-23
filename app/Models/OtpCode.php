<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A verification code for AUTH-02 (US-002), stored hashed. */
class OtpCode extends Model
{
    protected $fillable = ['user_id', 'code_hash', 'expires_at', 'attempts', 'sent_count'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
