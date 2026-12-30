<?php

namespace App\Livewire\Concerns;

use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Imports\ImportFile;
use App\Support\Imports\ImportKind;
use Carbon\CarbonImmutable;

/** «تصدير» of SET-08 and SET-04: the records of a kind in the template's columns (S-003); E-019 when there are none. */
trait ExportsImportKind
{
    protected function exportKind(ImportKind $kind)
    {
        $rows = collect($kind->rows());
        if ($rows->isEmpty()) {
            $this->toast(msg('E-019'), 'e');

            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'dania-xlsx');
        ImportFile::template($kind, $path, $rows);
        Audit::log(Audit::EXPORT, null, ['list' => $kind->label(), 'search' => '', 'filters' => [], 'rows' => $rows->count()]);
        $this->toast(msg('S-003'));

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, $kind->label().'_'.CarbonImmutable::now(AmmanTime::ZONE)->format('Y-m-d').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
