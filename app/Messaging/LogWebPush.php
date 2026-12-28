<?php

namespace App\Messaging;

use App\Contracts\WebPush;
use App\Models\Notification;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;

/** The «log» driver: records which notice would go to which device, without its text, and sends nothing. */
class LogWebPush implements WebPush
{
    public function send(PushSubscription $device, Notification $notice): void
    {
        Log::info('Browser notification (log driver, not sent)', ['user' => $device->user_id, 'device' => $device->id, 'code' => $notice->code]);
    }
}
