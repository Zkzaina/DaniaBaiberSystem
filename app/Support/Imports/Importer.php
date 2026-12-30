<?php

namespace App\Support\Imports;

use App\Models\ImportJob;
use App\Support\Audit;
use App\Support\Refusal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Runs the SET-08 check (step 4) and import (step 5) of one file, from the queued jobs (App\Jobs\CheckImport and
 * App\Jobs\RunImport). The header must match the template (E-812) and the file may hold 5000 rows (E-811). The
 * import checks every row again (a number may have been added since) and creates only the valid ones; each import
 * writes one audit line with the kind, the file, the valid and skipped counts and the user.
 */
final class Importer
{
    public const DISK = 'imports';

    public static function check(ImportJob $job): void
    {
        self::scan($job, false);
    }

    public static function import(ImportJob $job): void
    {
        self::scan($job, true);
    }

    private static function scan(ImportJob $job, bool $commit): void
    {
        $kind = Imports::make($job->type);
        $kind->user = $job->user;
        try {
            $rows = ImportFile::read(Storage::disk(self::DISK)->path($job->path), Imports::MAX_ROWS + 2);   // the header and one row too many
        } catch (Throwable) {
            self::fail($job, 'E-810');

            return;
        }

        $columns = $kind->columns();
        $header = array_slice(array_pad($rows[1] ?? [], count($columns), ''), 0, count($columns));
        if ($header !== $columns) {
            self::fail($job, 'E-812');

            return;
        }

        $data = array_filter(array_slice($rows, 1, null, true), fn ($r) => implode('', $r) !== '');
        if (count($data) > Imports::MAX_ROWS) {
            self::fail($job, 'E-811');

            return;
        }

        $seen = [];
        $errors = [];
        $ok = 0;
        $i = 0;
        foreach ($data as $n => $row) {
            $row = array_slice(array_pad($row, count($columns), ''), 0, count($columns));
            $found = $kind->check($row, $seen);
            if (! $found && $commit) {
                try {
                    $kind->commit($row);
                } catch (Refusal $e) {   // refused by the service that writes it, as a box closed meanwhile (E-401)
                    $found = [[0, msg(...$e->refusal)]];
                } catch (QueryException) {   // taken by someone else meanwhile (unique number)
                    $found = [[1, msg('IMP-DUP')]];
                }
            }
            $found ? $errors[] = ['row' => $n, 'values' => $row, 'errors' => $found] : $ok++;

            if (++$i % 50 === 0) {
                $job->forceFill(['progress' => intdiv($i * 100, count($data))])->save();
            }
        }

        $job->forceFill([
            'status' => $commit ? ImportJob::DONE : ImportJob::CHECKED,
            'progress' => 100, 'total_rows' => count($data), 'ok_count' => $ok, 'skipped_count' => count($errors), 'errors' => $errors,
            'record_ids' => $kind->created ?: null,
        ])->save();

        if ($commit) {
            self::forget($job);
            Audit::log('import', $job, [
                Audit::row('النوع', null, $kind->label()),
                Audit::row('الملف', null, $job->file_name),
                Audit::row('السليم', null, (string) $ok),
                Audit::row('المتخطى', null, (string) count($errors)),
            ], $job->user);
        }
    }

    /** The file cannot be used ($code), or the user left a checked file (null): its upload is removed. */
    public static function fail(ImportJob $job, ?string $code): void
    {
        $job->forceFill(['status' => ImportJob::FAILED, 'failure' => $code, 'progress' => 0])->save();
        self::forget($job);
    }

    /** Removes the uploaded file; one still locked (Windows) is left for the next cleanup rather than failing. */
    private static function forget(ImportJob $job): void
    {
        try {
            $job->path && Storage::disk(self::DISK)->delete($job->path);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
