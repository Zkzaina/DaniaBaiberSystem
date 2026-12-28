<?php

namespace App\Messaging;

use App\Contracts\WhatsApp;
use App\Models\MessageTemplate;
use App\Support\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Official Meta WhatsApp Cloud API driver.
 *
 * Free-form text is accepted by Meta only inside the customer-service window.
 * Business-initiated notifications outside that window must use an approved
 * Meta template; template mapping is intentionally not guessed from local copy.
 */
class MetaWhatsApp implements WhatsApp
{
    public function send(string $phone, string $text, string $masked): ?string
    {
        if (! Settings::whatsappReady()) {
            throw new WhatsAppSendFailed('إرسال واتساب متوقف أو بيانات الربط غير مكتملة.');
        }

        $phoneNumberId = (string) Settings::secret('wa_phone_number_id');
        $token = (string) Settings::secret('wa_api_key');

        try {
            $response = $this->client($token)->post($this->url($phoneNumberId.'/messages'), [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => preg_replace('/\D+/', '', $phone),
                'type' => 'text',
                'text' => ['preview_url' => false, 'body' => $text],
            ]);
        } catch (ConnectionException) {
            throw new WhatsAppSendFailed('انتهت مهلة الاتصال بخدمة Meta.');
        }

        if (! $response->successful()) {
            $message = (string) $response->json('error.message', 'رفضت Meta إرسال الرسالة.');
            throw new WhatsAppSendFailed(Str::limit($message, 220, ''));
        }

        $id = $response->json('messages.0.id');
        if (! is_string($id) || $id === '') {
            throw new WhatsAppSendFailed('لم تُرجع Meta معرّف الرسالة.');
        }

        return $id;
    }

    public function testConnection(string $provider, string $accountId, string $apiKey, string $phoneNumberId, string $sender): array
    {
        if ($provider !== 'meta' || blank($accountId) || blank($apiKey) || blank($phoneNumberId) || blank($sender)) {
            throw new WhatsAppConnectionFailed('بيانات Meta المطلوبة غير مكتملة.');
        }

        try {
            $client = $this->client($apiKey);
            $numbers = $client->get($this->url($accountId.'/phone_numbers'), [
                'fields' => 'id,display_phone_number,verified_name',
                'limit' => 100,
            ]);
            if (! $numbers->successful()) {
                throw new WhatsAppConnectionFailed((string) $numbers->json('error.message', 'تعذّر قراءة أرقام حساب واتساب للأعمال.'));
            }

            $number = collect($numbers->json('data', []))->first(
                fn (array $row) => (string) ($row['id'] ?? '') === $phoneNumberId
            );
            if (! $number) {
                throw new WhatsAppConnectionFailed('Phone Number ID غير تابع لحساب WABA ID المدخل.');
            }

            $normalise = fn ($value) => preg_replace('/\D+/', '', (string) $value);
            if ($normalise($number['display_phone_number'] ?? '') !== $normalise($sender)) {
                throw new WhatsAppConnectionFailed('رقم الإرسال لا يطابق الرقم المرتبط بـ Phone Number ID.');
            }

            $templates = $client->get($this->url($accountId.'/message_templates'), [
                'fields' => 'id,name,status,language',
                'limit' => 100,
            ]);
            if (! $templates->successful()) {
                throw new WhatsAppConnectionFailed((string) $templates->json('error.message', 'تم التحقق من الرقم، لكن تعذّر قراءة قوالب Meta.'));
            }

            $statuses = [];
            foreach ($templates->json('data', []) as $template) {
                $code = strtoupper(str_replace('_', '-', (string) ($template['name'] ?? '')));
                if (! preg_match('/^N-\d{2}$/', $code)) {
                    continue;
                }

                $status = match (strtoupper((string) ($template['status'] ?? ''))) {
                    'APPROVED' => MessageTemplate::APPROVED,
                    'REJECTED' => MessageTemplate::REJECTED,
                    default => MessageTemplate::PENDING,
                };
                $statuses[$code] = $status;

                MessageTemplate::query()->where('code', $code)->update([
                    'provider_template_id' => (string) ($template['id'] ?? ''),
                ]);
            }

            return $statuses;
        } catch (WhatsAppConnectionFailed $e) {
            throw $e;
        } catch (ConnectionException) {
            throw new WhatsAppConnectionFailed('انتهت مهلة الاتصال بخدمة Meta.');
        } catch (Throwable $e) {
            report($e);
            throw new WhatsAppConnectionFailed('تعذّر إكمال اختبار الاتصال مع Meta.');
        }
    }

    private function client(string $token)
    {
        return Http::acceptJson()->asJson()->withToken($token)->timeout(20);
    }

    private function url(string $path): string
    {
        $version = (string) config('services.whatsapp.graph_version', 'v27.0');

        return 'https://graph.facebook.com/'.$version.'/'.$path;
    }
}
