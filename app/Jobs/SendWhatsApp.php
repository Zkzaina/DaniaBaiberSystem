<?php

namespace App\Jobs;

use App\Contracts\WhatsApp;
use App\Messaging\Messenger;
use App\Messaging\WhatsAppSendFailed;
use App\Models\Message;
use App\Support\Settings;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one message of the log (US-090): three tries within 15 minutes (A-85), then «فشلت» and N-22.
 * Encrypted in the queue: the values may hold a code or a temporary password, which the log keeps masked.
 */
class SendWhatsApp implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /** @param array{name: string, auth: bool, params: list<string>} $template */
    public function __construct(public int $messageId, public array $template)
    {
        $this->afterCommit();
    }

    /** Seconds before the next try. A code lives 10 minutes, so its tries are close together. */
    private function wait(): int
    {
        return $this->template['auth'] ? 30 : 300;
    }

    public function handle(WhatsApp $whatsapp): void
    {
        $m = Message::query()->find($this->messageId);
        if (! $m || $m->status !== Message::QUEUED) {
            return;
        }
        Settings::forget();   // the worker lives long: read SET-11 as it is now
        $m->increment('attempts');

        try {
            $id = $whatsapp->send((string) $m->phone, $m->body, $m->body, $this->template);
        } catch (WhatsAppSendFailed $e) {
            if ($this->attempts() >= $this->tries) {
                app(Messenger::class)->recordFailure($m, $e->getMessage());
            } else {
                $this->release($this->wait());
            }

            return;
        }

        $m->forceFill(['status' => Message::SENT, 'provider_message_id' => $id, 'failure_reason' => null, 'sent_at' => now()])->save();
    }

    /** The job itself broke or ran out of time: the line does not stay «قيد الإرسال» for ever. */
    public function failed(?Throwable $e): void
    {
        $m = Message::query()->find($this->messageId);
        if ($m?->status === Message::QUEUED) {
            app(Messenger::class)->recordFailure($m, 'تعذّر إكمال الإرسال');
        }
    }
}
