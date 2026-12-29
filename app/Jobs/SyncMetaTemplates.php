<?php

namespace App\Jobs;

use App\Messaging\MetaError;
use App\Messaging\MetaTemplates;
use App\Support\Settings;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/** Sends new template texts to Meta and reads the approvals (US-090): after «اختبار الاتصال», after a new text, and hourly. */
class SyncMetaTemplates implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 80;

    public int $uniqueFor = 120;

    public function __construct(public bool $again = false)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        Settings::forget();
        if (! MetaTemplates::on() || ! Settings::whatsappReady()) {
            return;
        }

        try {
            MetaTemplates::sync($this->again);
        } catch (MetaError $e) {
            Log::warning('Meta templates not refreshed: '.$e->getMessage(), ['code' => $e->metaCode]);   // the next hour tries again
        }
    }
}
