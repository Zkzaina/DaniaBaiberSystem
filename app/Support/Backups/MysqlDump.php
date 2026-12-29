<?php

namespace App\Support\Backups;

use App\Contracts\DatabaseDump;
use App\Support\SystemEnvironment;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * mysqldump of the default MySQL connection. The program comes from BACKUP_MYSQLDUMP in .env (on Windows the full path
 * to mysqldump.exe). The password goes through the MYSQL_PWD environment variable, never on the command line.
 */
class MysqlDump implements DatabaseDump
{
    public function dumpTo(string $file): void
    {
        $db = config('database.connections.'.config('database.default'));
        $program = (string) config('services.backup.mysqldump', 'mysqldump');

        $process = new Process([
            $program,
            '--host='.$db['host'], '--port='.$db['port'], '--user='.$db['username'],
            '--single-transaction', '--routines', '--triggers', '--no-tablespaces',
            '--default-character-set=utf8mb4', '--result-file='.$file,
            $db['database'],
        ], null, ['MYSQL_PWD' => (string) $db['password']] + SystemEnvironment::variables(), null, 3600);

        try {
            $process->run();
        } catch (\Throwable $e) {
            throw new RuntimeException('تعذّر تشغيل mysqldump ('.$program.')', 0, $e);
        }

        if (! $process->isSuccessful() || ! is_file($file) || filesize($file) === 0) {
            throw new RuntimeException('mysqldump: '.trim(mb_substr($process->getErrorOutput(), 0, 300)) ?: 'mysqldump failed');
        }
    }
}
