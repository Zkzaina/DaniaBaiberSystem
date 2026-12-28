<?php

namespace App\Messaging;

use App\Contracts\WhatsApp;
use App\Models\MessageTemplate;
use Illuminate\Support\Facades\Log;

/** The «log» driver: writes the masked text to the application log and sends nothing. */
class LogWhatsApp implements WhatsApp
{
    public function send(string $phone, string $text, string $masked): ?string
    {
        Log::info('WhatsApp (log driver, not sent)', ['phone' => $phone, 'text' => $masked]);

        return null;
    }

    /**
     * No provider yet: the connection always works, and every text waiting for approval comes back approved
     * (team choice for US-012, 24-12-2026, as the prototype). US-090 replaces it with the provider's statuses.
     */
    public function sendTemplate(string $phone, string $templateCode, array $parameters): ?string
    {
        Log::info('WhatsApp template (log driver, not sent)', ['phone' => $phone, 'template' => $templateCode]);

        return null;
    }

    public function testConnection(string $provider, string $accountId, string $apiKey, string $phoneNumberId, string $sender): array
    {
        Log::info('WhatsApp connection test (log driver)', ['provider' => $provider, 'sender' => $sender]);

        return MessageTemplate::query()->where('approval_status', MessageTemplate::PENDING)->pluck('code')
            ->mapWithKeys(fn ($code) => [$code => MessageTemplate::APPROVED])->all();
    }
}
