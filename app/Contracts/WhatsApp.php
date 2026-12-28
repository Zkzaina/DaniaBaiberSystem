<?php

namespace App\Contracts;

use App\Messaging\WhatsAppConnectionFailed;

/**
 * Sends one WhatsApp text. The provider is not chosen yet (team decision 11): until US-090 the «log»
 * driver records the message and sends nothing. Tests bind a fake (tests/Support/FakeWhatsApp).
 */
interface WhatsApp
{
    /**
     * @param  string  $phone  962791234567
     * @param  string  $text  the full text, as the recipient must read it
     * @param  string  $masked  the same text with its secrets masked, for anything that keeps a copy
     * @return string|null the provider's message id, or null when nothing was sent
     */
    public function send(string $phone, string $text, string $masked): ?string;

    /** Send a business-initiated notification using an approved Meta template. */
    public function sendTemplate(string $phone, string $templateCode, array $parameters): ?string;

    /**
     * «اختبار الاتصال» (SET-11, US-013): checks the saved provider, credentials and sender with the provider and
     * returns the approval status of each message template it knows (template code => status), for SET-05.
     *
     * @throws WhatsAppConnectionFailed with the reason shown in E-814
     */
    public function testConnection(string $provider, string $accountId, string $apiKey, string $phoneNumberId, string $sender): array;
}
