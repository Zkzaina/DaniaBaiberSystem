<?php

use App\Support\Backups\BackupRunner;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// SET-11 (US-013): the daily backup at the saved time, then the backups older than «مدة الاحتفاظ» are deleted.
// The scheduler runs it every minute (cron or Windows Task Scheduler on the server; `php artisan schedule:work` locally).
Artisan::command('backups:daily', function () {
    $backup = BackupRunner::daily();
    $this->info($backup ? 'Backup done: '.$backup->path : 'Nothing to do.');
})->purpose('Run the daily database backup when its time has come');

Schedule::command('backups:daily')->everyMinute()->withoutOverlapping();
