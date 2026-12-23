<?php

namespace Tests\Support;

use App\Contracts\WhatsApp;

/** Keeps the WhatsApp messages a test sent, full text included, and sends nothing. */
class FakeWhatsApp implements WhatsApp
{
    /** @var list<array{phone: string, text: string, masked: string}> */
    public array $sent = [];

    public static function install(): self
    {
        $fake = new self;
        app()->instance(WhatsApp::class, $fake);

        return $fake;
    }

    public function send(string $phone, string $text, string $masked): ?string
    {
        $this->sent[] = compact('phone', 'text', 'masked');

        return null;
    }

    /** The code in the last N-31 text. */
    public function lastCode(): ?string
    {
        $last = end($this->sent);

        return $last && preg_match('/: (\d{6})\./u', $last['text'], $m) ? $m[1] : null;
    }

    /** The temporary password in the last N-30 text. */
    public function lastPassword(): ?string
    {
        $last = end($this->sent);

        return $last && preg_match('/كلمة المرور المؤقتة: (\S+)\./u', $last['text'], $m) ? $m[1] : null;
    }
}
