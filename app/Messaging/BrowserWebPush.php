<?php

namespace App\Messaging;

use App\Contracts\WebPush;
use App\Jobs\SendPush;
use App\Models\Notification;
use App\Models\PushSubscription;

/** The «browser» driver (PUSH_DRIVER=browser): each notice is a queued job, put in the queue only after the commit. */
class BrowserWebPush implements WebPush
{
    public function send(PushSubscription $device, Notification $notice): void
    {
        SendPush::dispatch($device->id, $notice->id)->afterCommit();
    }
}
