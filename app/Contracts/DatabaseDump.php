<?php

namespace App\Contracts;

/**
 * Writes a full dump of the application database to a local file (SET-11 backups, US-013).
 * The real driver runs mysqldump (BACKUP_MYSQLDUMP in .env); tests bind a fake.
 */
interface DatabaseDump
{
    /** @throws \RuntimeException with a reason that holds no secret */
    public function dumpTo(string $file): void;
}
