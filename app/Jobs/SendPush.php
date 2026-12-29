<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\PushSubscription;
use App\Support\PushCrypto;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends one in-app notice to one browser through the push service that browser named (US-003, A-97). The text travels
 * encrypted for that browser. A browser the service no longer knows is forgotten; a busy service is tried again.
 */
class SendPush implements ShouldQueue
{
    use Queueable;

    /** The push services of the browsers (Chrome and Edge on Android, Firefox, Edge and Windows, Safari): nothing is sent elsewhere. */
    private const SERVICES = ['*.googleapis.com', '*.google.com', '*.push.services.mozilla.com', '*.notify.windows.com', '*.push.apple.com'];

    /** A notice not delivered in a day (phone off) is dropped: it still waits in the system. */
    private const KEEP_SECONDS = 86400;

    public int $tries = 4;

    public int $timeout = 30;

    /** @var list<int> */
    public array $backoff = [30, 300, 1800];

    public function __construct(public int $deviceId, public int $noticeId) {}

    public function handle(): void
    {
        $device = PushSubscription::query()->with('user')->find($this->deviceId);
        $notice = Notification::query()->find($this->noticeId);
        // switched off, signed out or given to another user since; or already read in the system
        if (! $device || ! $device->user || ! $notice || $device->user_id !== $notice->user_id || $notice->read_at) {
            return;
        }
        if (! Str::is(self::SERVICES, (string) parse_url($device->endpoint, PHP_URL_HOST))) {
            Log::warning('Browser notification not sent: unknown push service', ['device' => $device->id]);

            return;
        }

        $push = config('services.push');
        $text = json_encode([
            'id' => $notice->id,
            'body' => $notice->text,
            'url' => self::path($notice->target($device->user)),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $answer = Http::timeout(15)->withoutRedirecting()
            ->withHeaders([
                'Authorization' => PushCrypto::authorization($device->endpoint, $push['public_key'], $push['private_key'], $push['subject']),
                'Content-Encoding' => 'aes128gcm',
                'TTL' => (string) self::KEEP_SECONDS,
                'Urgency' => 'high',
            ])
            ->withBody(PushCrypto::encrypt($text, $device->p256dh, $device->auth), 'application/octet-stream')
            ->post($device->endpoint);

        if (in_array($answer->status(), [404, 410], true)) {
            $device->delete();   // the browser took its permission back, or was reinstalled
        } elseif ($answer->status() === 429 || $answer->serverError()) {
            $answer->throw();   // tried again later
        } elseif (! $answer->successful()) {
            Log::error('Browser notification refused', ['device' => $device->id, 'status' => $answer->status()]);
        }
    }

    /** Without the site's address: the queue knows only APP_URL, and the browser may have opened the system by another name. */
    private static function path(string $url): string
    {
        $query = parse_url($url, PHP_URL_QUERY);

        return (parse_url($url, PHP_URL_PATH) ?: '/').($query ? '?'.$query : '');
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Browser notification not sent', ['device' => $this->deviceId, 'notice' => $this->noticeId]);
    }
}
