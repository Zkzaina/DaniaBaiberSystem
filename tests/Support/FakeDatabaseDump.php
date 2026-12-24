<?php

namespace Tests\Support;

use App\Contracts\DatabaseDump;
use RuntimeException;

/** Writes a small fake dump, or fails with $failWith (SET-11 backups, US-013). Never runs mysqldump. */
class FakeDatabaseDump implements DatabaseDump
{
    public const CONTENT = "-- fake dump\nCREATE TABLE t (id int);\n";

    public ?string $failWith = null;

    public int $runs = 0;

    public static function install(): self
    {
        $fake = new self;
        app()->instance(DatabaseDump::class, $fake);

        return $fake;
    }

    public function dumpTo(string $file): void
    {
        $this->runs++;
        if ($this->failWith !== null) {
            throw new RuntimeException($this->failWith);
        }
        file_put_contents($file, self::CONTENT);
    }
}
