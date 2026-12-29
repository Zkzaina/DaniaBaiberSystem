<?php

namespace App\Support\Backups;

use App\Contracts\DatabaseDump;
use App\Enums\Role;
use App\Models\Backup;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notices;
use App\Support\Settings;
use App\Support\SystemErrors;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Database backups (SET-11 «النسخ الاحتياطي», US-013, NFR-06).
 * - One at a time: an atomic cache lock («backup») is held for the whole run (AC-6), so a second start is refused
 *   even when two people press «نسخة احتياطية الآن» together, or the daily run starts meanwhile.
 * - The dump is encrypted with the application key and stored on the private «backups» disk, never under public/.
 * - A failure writes the error to «سجل أخطاء النظام» and sends N-32 to every active SA (in-app), then removes the line.
 */
final class BackupRunner
{
    public const LOCK = 'backup';

    public const LOCK_SECONDS = 3600;

    public const DISK = 'backups';

    /** Takes the lock and adds the «جارية» line; null when a backup is already running. */
    public static function start(?User $by): ?array
    {
        $lock = Cache::lock(self::LOCK, self::LOCK_SECONDS);
        if (! $lock->get()) {
            return null;
        }

        $backup = Backup::create(['status' => Backup::RUNNING, 'started_by' => $by?->id, 'started_at' => now()]);
        Audit::log('backup', $backup, [Audit::row('النسخ الاحتياطي', null, 'بدأت')], $by ?? false);

        return [$backup, $lock->owner()];
    }

    /** Runs a started backup and releases its lock, whatever happens. */
    public static function run(Backup $backup, string $owner): void
    {
        ini_set('memory_limit', '-1');   // encrypting needs several times the size of the dump, and running out would leave the lock held
        $tmp = storage_path('app/private/tmp-backup-'.Str::uuid().'.sql');

        try {
            app(DatabaseDump::class)->dumpTo($tmp);
            $path = 'dania-'.now()->format('Y-m-d-His').'-'.$backup->id.'.sql.enc';
            Storage::disk(self::DISK)->put($path, Crypt::encryptString((string) file_get_contents($tmp)));
            $backup->update([
                'status' => Backup::DONE, 'path' => $path, 'finished_at' => now(),
                'size_bytes' => Storage::disk(self::DISK)->size($path),
            ]);
        } catch (Throwable $e) {
            self::failed($backup, $e);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
            Cache::restoreLock(self::LOCK, $owner)->release();
        }
    }

    /** Whether a backup holds the lock now («نسخة احتياطية الآن» disabled). */
    public static function running(): bool
    {
        $lock = Cache::lock(self::LOCK, 1);
        if ($lock->get()) {
            $lock->release();

            return false;
        }

        return true;
    }

    private static function failed(Backup $backup, Throwable $e): void
    {
        SystemErrors::record($e, 'النسخ الاحتياطي');
        $reason = Str::limit(SystemErrors::clean($e->getMessage() ?: class_basename($e)), 200);

        Notices::send(User::query()->where('role', Role::SA)->where('is_active', true)->get(), 'N-32',
            ['السبب' => $reason], '/settings/technical?tab=backup');

        $backup->delete();
    }

    /** The daily run: once a day when the saved time is reached (every minute from the scheduler). */
    public static function daily(): ?Backup
    {
        $now = now();
        if (Settings::get('backup_last_day') === $now->toDateString() || $now->format('H:i') < (string) Settings::get('backup_time')) {
            return null;
        }

        $started = self::start(null);
        if (! $started) {
            return null;
        }
        Settings::put('backup_last_day', $now->toDateString());
        [$backup, $owner] = $started;
        self::run($backup, $owner);
        self::prune();

        return $backup->exists ? $backup->fresh() : null;
    }

    /** Deletes the backups older than «مدة الاحتفاظ بالنسخ بالأيام». */
    public static function prune(): int
    {
        $old = Backup::query()->where('status', Backup::DONE)
            ->where('started_at', '<', now()->subDays(Settings::int('backup_retention')))->get();
        foreach ($old as $b) {
            if ($b->path) {
                Storage::disk(self::DISK)->delete($b->path);
            }
            $b->delete();
        }

        return $old->count();
    }
}
