<?php

namespace App\Contracts;

use App\Models\Notification;
use App\Models\PushSubscription;

/**
 * Sends one in-app notice to a browser that switched on «إشعارات المتصفح» (US-003, A-97). PUSH_DRIVER chooses: «log» (the
 * default) records it and sends nothing; «browser» sends it. Notices::send may run inside a transaction: a real driver
 * queues its call to run after the commit.
 */
interface WebPush
{
    public function send(PushSubscription $device, Notification $notice): void;
}
