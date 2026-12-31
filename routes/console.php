<?php

use App\Jobs\SyncMetaTemplates;
use App\Messaging\MetaClient;
use App\Messaging\MetaError;
use App\Messaging\MetaTemplates;
use App\Messaging\NoWhatsAppNumber;
use App\Models\User;
use App\Support\Accounts;
use App\Support\Audit;
use App\Support\Backups\BackupRunner;
use App\Support\DemoData;
use App\Support\EventReminders;
use App\Support\MorningSummary;
use App\Support\Phone;
use App\Support\PushCrypto;
use App\Support\ReturnReminders;
use App\Support\Settings;
use App\Support\SupplierAlerts;
use App\Support\TeamAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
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

// A backup is encrypted with APP_KEY: this turns the downloaded or stored file back into plain SQL, to restore it with mysql
// (docs/SETUP.md step 9). It changes nothing in the database.
Artisan::command('backups:open {file : The .sql.enc file} {to : The .sql file to write}', function () {
    [$file, $to] = [(string) $this->argument('file'), (string) $this->argument('to')];
    if (! is_file($file) || file_exists($to)) {
        $this->error(is_file($file) ? 'Already there: '.$to : 'No such file: '.$file);

        return 1;
    }
    ini_set('memory_limit', '-1');
    try {
        $sql = Crypt::decryptString((string) file_get_contents($file));
    } catch (DecryptException) {
        $this->error('Not opened: the file is damaged, or APP_KEY is not the one the backup was made with.');

        return 1;
    }
    file_put_contents($to, $sql);
    $this->info('Written: '.$to.'. It holds customer data: delete it after the restore.');

    return 0;
})->purpose('Decrypt a database backup into a .sql file');

// US-061-a (N-13): the morning summary at SET-07 morning_summary_time. Checked every minute, so a summary the server
// missed is sent when it is back; the dedupe row stops a second copy the same day (MorningSummary).
Artisan::command('summaries:morning', function () {
    $sent = MorningSummary::runDue(CarbonImmutable::now());
    $this->info($sent ? 'Summaries sent: '.$sent : 'Nothing to do.');
})->purpose('Send the morning summary (N-13) when its time has come');

Schedule::command('summaries:morning')->everyMinute()->withoutOverlapping();

// US-061-b (N-08, N-09): the event-day reminders at SET-07 event_reminder_time; once per booking and recipient (EventReminders).
Artisan::command('reminders:event-day', function () {
    $sent = EventReminders::runDue(CarbonImmutable::now());
    $this->info($sent ? 'Reminders logged: '.$sent : 'Nothing to do.');
})->purpose('Send the event-day reminders (N-08, N-09) when their time has come');

Schedule::command('reminders:event-day')->everyMinute()->withoutOverlapping();

// US-091 (N-19, N-20): the 48-hour team alerts, checked every hour; the window is SET-07 alert_hours (TeamAlerts).
Artisan::command('alerts:team', function () {
    $sent = TeamAlerts::runDue(CarbonImmutable::now());
    $this->info($sent ? 'Alerts written: '.$sent : 'Nothing to do.');
})->purpose('Send the team alerts (N-19, N-20) for events starting within the alert window');

Schedule::command('alerts:team')->hourly()->withoutOverlapping();

// US-028 (N-21): the suppliers not confirmed yet, checked every hour with the same window (SupplierAlerts).
Artisan::command('alerts:suppliers', function () {
    $sent = SupplierAlerts::runDue(CarbonImmutable::now());
    $this->info($sent ? 'Alerts written: '.$sent : 'Nothing to do.');
})->purpose('Send the alerts of unconfirmed suppliers (N-21) for bookings starting within the alert window');

Schedule::command('alerts:suppliers')->hourly()->withoutOverlapping();

// US-057 (N-26): the returns not confirmed the morning after, at SET-07 morning_summary_time; once a day for each user (ReturnReminders).
Artisan::command('reminders:returns', function () {
    $sent = ReturnReminders::runDue(CarbonImmutable::now());
    $this->info($sent ? 'Reminders sent: '.$sent : 'Nothing to do.');
})->purpose('Remind the warehouse of the returns not confirmed yet (N-26) when their time has come');

Schedule::command('reminders:returns')->everyMinute()->withoutOverlapping();

// US-090: the texts of SET-05 at Meta (docs/WHATSAPP-META.md). Every hour the server reads the approvals and sends what is new.
Schedule::job(new SyncMetaTemplates)->hourly()->when(fn () => MetaTemplates::on());

Artisan::command('whatsapp:templates', function () {
    if (! MetaTemplates::on() || ! Settings::whatsappReady()) {
        $this->error('WHATSAPP_DRIVER=meta in .env and a successful «اختبار الاتصال» in SET-11 are needed first.');

        return 1;
    }
    try {
        $rows = MetaTemplates::sync(again: true);
    } catch (MetaError $e) {
        $this->error($e->getMessage().($e->detail !== '' ? ' — '.$e->detail : ''));

        return 1;
    }
    $this->table(['Code', 'Template at Meta', 'Status', 'Category', 'Reason'], array_map(array_values(...), $rows));

    return 0;
})->purpose('Send the message templates to Meta for approval and show the status of each');

Artisan::command('whatsapp:register', function () {
    $pin = (string) $this->secret('A new 6-digit PIN for the number (keep it: Meta asks for it to move the number)');
    if (! preg_match('/^\d{6}$/', $pin)) {
        $this->error('The PIN is 6 digits.');

        return 1;
    }
    try {
        MetaClient::saved()->post(Settings::secret('wa_phone_number_id').'/register', ['messaging_product' => 'whatsapp', 'pin' => $pin]);
    } catch (MetaError $e) {
        $this->error($e->getMessage().($e->detail !== '' ? ' — '.$e->detail : ''));

        return 1;
    }
    $this->info('The number is registered with the Cloud API.');

    return 0;
})->purpose('Register the sending number of SET-11 with Meta, once, for error 133010');

// US-003 (AUTH-04 #3): the key pair (VAPID) that lets browsers register for notifications. Once per machine, like key:generate.
Artisan::command('push:keys', function () {
    $env = app()->environmentFilePath();
    $text = (string) file_get_contents($env);
    if (preg_match('/^VAPID_PUBLIC_KEY=\S+/m', $text)) {
        $this->info('The keys are already there: nothing changed.');   // new ones would cut off every registered device

        return 0;
    }

    [$public, $secret] = PushCrypto::newPair();

    $text = preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=.*\R?/m', '', $text);
    file_put_contents($env, rtrim($text).PHP_EOL.PHP_EOL
        .'VAPID_PUBLIC_KEY='.PushCrypto::encode($public).PHP_EOL
        .'VAPID_PRIVATE_KEY='.PushCrypto::encode($secret).PHP_EOL);
    $this->info('The keys were written to the .env file.');

    return 0;
})->purpose('Make the keys of the browser notifications and keep them in .env');

// The shared demo data of docs/demo-data/demo-data.xlsx (App\Support\DemoData): the same customers, catalogue and bookings on
// every development machine. Adds only what is missing; never on a real server, never with a real WhatsApp provider.
// Demo and real (Zeina, 31-12-2026): bookings, customers, freelancers and suppliers are demo data; the catalogue and the
// stock are real, and reach the real server through SET-08 («تصدير» on this machine, «استيراد» on the server).
Artisan::command('demo:mark', function () {
    if (! app()->environment('local', 'testing')) {
        $this->error('Only on a development machine.');

        return 1;
    }
    foreach (DemoData::markExisting() as $table => $count) {
        $this->line($table.': '.$count);
    }
    $this->info('Done. Bookings, customers, freelancers and suppliers are demo data; the catalogue and the stock are real.');

    return 0;
})->purpose('Flag what the development database holds: bookings, customers, freelancers and suppliers as demo data («تجريبي»), the catalogue and the stock as real');

Artisan::command('demo:load {file? : Another workbook with the same sheets}', function () {
    if (! app()->environment('local', 'testing') || config('services.whatsapp.driver') !== 'log') {
        $this->error('Only on a development machine with the «log» WhatsApp driver.');

        return 1;
    }
    $password = (string) env('SEED_PASSWORD');
    if (strlen($password) < 8 || ! preg_match('/\pL/u', $password) || ! preg_match('/\d/', $password)) {
        $this->error('Put SEED_PASSWORD in .env: at least 8 characters with a letter and a number.');

        return 1;
    }
    $path = $this->argument('file') ?? base_path('docs/demo-data/demo-data.xlsx');
    if (! is_file($path)) {
        $this->error('No such file: '.$path);

        return 1;
    }

    DemoData::load($path, $password, fn (string $sheet, int $added) => $this->line($sheet.': '.$added));
    $this->info('Done. The demo users sign in with SEED_PASSWORD.');

    return 0;
})->purpose('Fill the development database with the shared demo data');

// A way back in for an account nobody can renew from SET-01: the system manager, whom that screen never lists, while WhatsApp
// is not connected and the code of «نسيت كلمة المرور» reaches no one (Zeina, 31-12-2026). Whoever runs the server runs it
// there. It does what «إعادة إرسال بيانات الدخول» does: a new temporary password, every device signed out, a line in the
// audit log (as the system), a new password asked at the first sign-in. The password is printed once, here only, and only
// when no WhatsApp message carries it.
Artisan::command('account:password {phone : The mobile number the account signs in with, as 0791234567}', function () {
    $phone = Phone::parse($this->argument('phone'));
    $user = $phone ? User::where('phone', $phone)->first() : null;
    if (! $user) {
        $this->error('No account signs in with this number.');

        return 1;
    }
    if (! $user->is_active) {
        $this->error('This account is switched off («معطّل»): a manager switches it on from the users screen first.');

        return 1;
    }

    try {
        $password = Accounts::issueTemporaryPassword($user);
    } catch (NoWhatsAppNumber $e) {
        $this->error($e->getMessage());

        return 1;
    }
    Accounts::endSessions($user);
    Audit::log('resend_login', $user, [Audit::row('كلمة المرور', Audit::NONE, 'مؤقتة جديدة')]);

    if ($password === null) {
        $this->info('Sent to the account by WhatsApp (N-30). Nothing is shown here.');

        return 0;
    }
    $this->line('Temporary password of '.Phone::format($user->phone).', shown this once; a new one is asked at the first sign-in:');
    $this->line($password);

    return 0;
})->purpose('Give an account a new temporary password from the server, when nobody can renew its sign-in details from the users screen');
