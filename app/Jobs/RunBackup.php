<?php

namespace App\Jobs;

use App\Models\Backup;
use App\Support\Backups\BackupRunner;
use Illuminate\Foundation\Bus\Dispatchable;

/** «نسخة احتياطية الآن» runs after the response is sent, so the page shows the «جارية» line at once. */
class RunBackup
{
    use Dispatchable;

    public function __construct(public int $backupId, public string $owner) {}

    public function handle(): void
    {
        if ($backup = Backup::find($this->backupId)) {
            BackupRunner::run($backup, $this->owner);
        }
    }
}
