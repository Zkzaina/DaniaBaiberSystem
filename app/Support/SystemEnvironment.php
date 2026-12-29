<?php

namespace App\Support;

/**
 * What Windows gives every program and a program we start needs too. Under «php artisan serve» the Process class passes on
 * only the values of .env, so Chrome (PDF and images) and mysqldump (backups) start without SystemRoot, cannot open a
 * network port, and stop at once. Every place that starts a program gives it these.
 */
final class SystemEnvironment
{
    private const NAMES = ['SystemRoot', 'SystemDrive', 'windir', 'PATH', 'TEMP', 'TMP', 'USERPROFILE', 'LOCALAPPDATA', 'APPDATA', 'ProgramData', 'ProgramFiles', 'ProgramFiles(x86)'];

    /** @return array<string, string> empty when the server is not Windows */
    public static function variables(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        return array_filter(array_combine(self::NAMES, array_map(fn (string $name) => getenv($name), self::NAMES)), 'is_string');
    }
}
