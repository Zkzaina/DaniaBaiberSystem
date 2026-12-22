<?php

namespace App\Contracts;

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
}
