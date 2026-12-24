<?php

namespace App\Jobs;

use App\Models\ImportJob;
use App\Support\Imports\Importer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** SET-08 step 4: checks the uploaded file row by row, with progress (US-015-a). */
class CheckImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $importId) {}

    public function handle(): void
    {
        if ($job = ImportJob::find($this->importId)) {
            Importer::check($job);
        }
    }

    public function failed(?Throwable $e): void
    {
        if ($job = ImportJob::find($this->importId)) {
            Importer::fail($job, 'E-900');
        }
    }
}
