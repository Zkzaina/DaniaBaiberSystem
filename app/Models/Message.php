<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One WhatsApp message in the log (FSD §10 messages; MSG-01 lists them later). */
class Message extends Model
{
    /** Recorded by the «log» driver: nothing was sent (until US-090 names the provider). */
    public const LOGGED = 'logged';

    protected $fillable = [
        'template_code', 'recipient_type', 'recipient_id', 'phone', 'body', 'booking_id',
        'status', 'attempts', 'provider_message_id', 'failure_reason', 'sent_at',
    ];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'sent_at' => 'datetime'];
    }
}
