<?php

namespace App\Messaging;

use App\Contracts\WhatsApp;
use Illuminate\Support\Facades\Log;

/** The «log» driver: writes the masked text to the application log and sends nothing. */
class LogWhatsApp implements WhatsApp
{
    public function send(string $phone, string $text, string $masked): ?string
    {
        Log::info('WhatsApp (log driver, not sent)', ['phone' => $phone, 'text' => $masked]);

        return null;
    }
}
