<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One WhatsApp message in the log (FSD §10 messages; MSG-01 lists them later). */
class Message extends Model
{
    /** «قيد الإرسال»: waiting for the queue, or between two tries (US-090). */
    public const QUEUED = 'queued';

    /** «أُرسلت»: the provider accepted it. Whether it reached the phone is not known: there is no delivery receipt. */
    public const SENT = 'sent';

    /** Recorded by the «log» driver: nothing was sent. Shown «أُرسلت» too. */
    public const LOGGED = 'logged';

    /** «لم تُرسل — لا يوجد رقم»: the recipient has no number, nothing was sent, and it cannot be resent (A-86). */
    public const NO_NUMBER = 'no_number';

    /** «فشلت»: the provider refused it. A later successful resend changes the status, so the row leaves the failed list (DSH-01 card 8). */
    public const FAILED = 'failed';

    protected $fillable = [
        'template_code', 'recipient_type', 'recipient_id', 'phone', 'body', 'booking_id', 'event_day',
        'status', 'attempts', 'provider_message_id', 'failure_reason', 'sent_at',
        'provider_template',
    ];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'sent_at' => 'datetime', 'provider_template' => 'array'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
