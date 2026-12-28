<?php

namespace Tests\Support;

use App\Contracts\WhatsApp;
use App\Messaging\WhatsAppConnectionFailed;
use App\Messaging\WhatsAppSendFailed;

/** Keeps the WhatsApp messages a test sent, full text included, and sends nothing. */
class FakeWhatsApp implements WhatsApp
{
    /** @var list<array{phone: string, text: string, masked: string}> */
    public array $sent = [];

    /** US-037-b: when true, the next send is refused like a provider failure (E-122). */
    public bool $refuse = false;

    public static function install(): self
    {
        $fake = new self;
        app()->instance(WhatsApp::class, $fake);

        return $fake;
    }

    public function send(string $phone, string $text, string $masked): ?string
    {
        if ($this->refuse) {
            throw new WhatsAppSendFailed('refused by the fake');
        }
        $this->sent[] = compact('phone', 'text', 'masked');

        return null;
    }

    public function sendTemplate(string $phone, string $templateCode, array $parameters): ?string
    {
        if ($this->refuse) {
            throw new WhatsAppSendFailed('refused by the fake');
        }
        $this->sent[] = ['phone' => $phone, 'text' => $templateCode, 'masked' => $templateCode, 'parameters' => $parameters];

        return null;
    }

    /** «اختبار الاتصال»: the calls made, and the reason it fails with when set. */
    public array $tests = [];

    public ?string $failWith = null;

    /** @var array<string, string> */
    public array $statuses = [];

    public function testConnection(string $provider, string $accountId, string $apiKey, string $phoneNumberId, string $sender): array
    {
        $this->tests[] = compact('provider', 'accountId', 'apiKey', 'phoneNumberId', 'sender');
        if ($this->failWith !== null) {
            throw new WhatsAppConnectionFailed($this->failWith);
        }

        return $this->statuses;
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
