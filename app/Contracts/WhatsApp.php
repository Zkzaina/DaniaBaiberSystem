<?php

namespace App\Contracts;

use App\Messaging\WhatsAppConnectionFailed;
use App\Messaging\WhatsAppSendFailed;

/**
 * Sends one WhatsApp message (US-090). The driver of .env: «log» records it and sends nothing, «meta» sends it through
 * Meta's Cloud API. Tests bind a fake (tests/Support/FakeWhatsApp).
 */
interface WhatsApp
{
    /**
     * @param  string  $phone  962791234567
     * @param  string  $text  the full text, as the recipient must read it
     * @param  string  $masked  the same text with its secrets masked, for anything that keeps a copy
     * @param  array{name: string, auth: bool, params: list<string>}|null  $template  the provider's template of the text (MetaTemplates)
     * @return string|null the provider's message id, or null when nothing was sent
     *
     * @throws WhatsAppSendFailed when the provider refuses it or does not answer
     */
    public function send(string $phone, string $text, string $masked, ?array $template = null): ?string;

    /**
     * «اختبار الاتصال» (SET-11, US-013): checks the saved provider, credentials and sender with the provider and
     * returns the approval status of each message template it knows (template code => status), for SET-05.
     *
     * @throws WhatsAppConnectionFailed with the reason shown in E-814
     */
    public function testConnection(string $provider, string $accountId, string $apiKey, string $phoneNumberId, string $sender): array;
}
