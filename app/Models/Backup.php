<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One backup of the database (SET-11 «النسخ الاحتياطي», US-013). The file is encrypted on the private «backups» disk. */
class Backup extends Model
{
    public const RUNNING = 'running';

    public const DONE = 'done';

    protected $fillable = ['status', 'path', 'size_bytes', 'started_by', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime', 'size_bytes' => 'integer'];
    }

    /** «19.6 ميغابايت», as the prototype shows the size. */
    public function sizeLabel(): string
    {
        $b = (int) $this->size_bytes;
        if ($this->status !== self::DONE) {
            return '—';
        }
        if ($b >= 1024 * 1024) {
            return round($b / 1024 / 1024, 1).' ميغابايت';
        }

        return max(1, (int) round($b / 1024)).' كيلوبايت';
    }
}
