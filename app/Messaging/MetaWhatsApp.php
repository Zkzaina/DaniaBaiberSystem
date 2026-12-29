<?php

namespace App\Messaging;

use App\Contracts\WhatsApp;
use App\Support\Settings;

/**
 * Meta's WhatsApp Cloud API (US-090; started by Zeina, 28-12-2026). A message the business starts must use a template
 * Meta approved, so send() needs one (MetaTemplates::message()): a plain text reaches only a person who wrote to the
 * number in the last 24 hours, and the system never sends one.
 */
class MetaWhatsApp implements WhatsApp
{
    /** Meta's own name for the free test number: SET-11 may then hold any sender, as its number is not a real one. */
    private const TEST_NUMBER = 'Test Number';

    public function send(string $phone, string $text, string $masked, ?array $template = null): ?string
    {
        if (! Settings::whatsappReady() || Settings::get('wa_provider') !== 'meta') {
            throw new WhatsAppSendFailed('إرسال واتساب متوقف أو بيانات الربط غير مكتملة');
        }
        if ($template === null) {
            throw new WhatsAppSendFailed('لا يوجد قالب معتمد لهذه الرسالة');
        }

        $params = array_map(fn (string $v) => ['type' => 'text', 'text' => $v], $template['params']);
        $components = $params === [] ? [] : [['type' => 'body', 'parameters' => $params]];
        if ($template['auth']) {   // the code goes twice: in the text and behind the «copy» button
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $params];
        }

        try {
            $answer = MetaClient::saved()->post(Settings::secret('wa_phone_number_id').'/messages', [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $template['name'],
                    'language' => ['code' => MetaTemplates::LANGUAGE],
                    'components' => $components,
                ],
            ]);
        } catch (MetaError $e) {
            throw new WhatsAppSendFailed($e->getMessage().($e->metaCode !== null ? ' ('.$e->metaCode.')' : ''));
        }

        $id = $answer['messages'][0]['id'] ?? null;
        if (! is_string($id) || $id === '') {
            throw new WhatsAppSendFailed('لم تُرجع Meta معرّف الرسالة');
        }

        return $id;
    }

    public function testConnection(string $provider, string $accountId, string $apiKey, string $phoneNumberId, string $sender): array
    {
        if ($provider !== 'meta') {
            throw new WhatsAppConnectionFailed('الربط جاهز مع Meta مباشرة فقط');
        }

        try {
            $client = new MetaClient($apiKey);
            $number = collect($client->all($accountId.'/phone_numbers', 'id,display_phone_number,verified_name'))
                ->first(fn (array $row) => (string) ($row['id'] ?? '') === $phoneNumberId);
            if (! $number) {
                throw new WhatsAppConnectionFailed('معرّف رقم الهاتف غير تابع لحساب واتساب المدخل');
            }

            $digits = fn (?string $v) => preg_replace('/\D+/', '', (string) $v);
            if (($number['verified_name'] ?? '') !== self::TEST_NUMBER
                && $digits($number['display_phone_number'] ?? '') !== $digits($sender)) {
                throw new WhatsAppConnectionFailed('رقم الإرسال لا يطابق الرقم المسجّل لدى Meta');
            }

            return MetaTemplates::refresh(MetaTemplates::remote($client, $accountId));
        } catch (MetaError $e) {
            throw new WhatsAppConnectionFailed($e->getMessage());
        }
    }
}
