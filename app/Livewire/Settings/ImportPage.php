<?php

namespace App\Livewire\Settings;

use App\Jobs\CheckImport;
use App\Jobs\RunImport;
use App\Livewire\Concerns\ExportsImportKind;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\ImportJob;
use App\Support\AuditHistory;
use App\Support\Imports\Importer;
use App\Support\Imports\Imports;
use App\Support\Navigation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

/**
 * SET-08 · استيراد البيانات (US-015-a), for SA and AD only, also on Livewire's own requests. Five steps as the
 * prototype: (1) the kind, (2) «تنزيل القالب», (3) «رفع الملف» (xlsx, 10 MB: E-810, E-811 here; the 5000 rows and
 * the template columns, E-811 and E-812, in the queued check), (4) the valid count and the errors table with
 * «تنزيل الأخطاء» and «استيراد {العدد} صفاً سليماً» (C-807), (5) the summary (S-807). While the check or the import
 * runs, a progress bar shows and the browser asks before the tab closes. «رجوع» and «البدء من جديد» ask C-001
 * once a file is uploaded.
 */
class ImportPage extends Component
{
    use ExportsImportKind, WithFileUploads, WithFormFeedback;

    public const STEPS = ['نوع البيانات', 'تنزيل القالب', 'رفع الملف', 'المعاينة والتحقق', 'الاستيراد'];

    public int $step = 1;

    public string $type = '';

    /** The file chosen in step 3, uploaded by Livewire. */
    public $file = null;

    #[Locked]
    public ?int $importId = null;

    /** Opened by «استيراد» of a list: its kind, and the address «رجوع» goes back to (Leen, 30-12-2026). */
    #[Locked]
    public string $listKind = '';

    #[Locked]
    public string $listUrl = '';

    public function boot(): void
    {
        abort_unless(Gate::allows(AuditHistory::GATE), 403);
    }

    /** Step 5 names this many of the bookings made; the rest are in the list. */
    private const MADE = 50;

    /** «استيراد» of a list opens the page with its kind chosen, on «تنزيل القالب». */
    public function mount(): void
    {
        $type = request()->query('type');
        if (is_string($type) && Imports::has($type)) {
            $this->type = $this->listKind = $type;
            $this->step = 2;
            // the address she came from keeps the tab and the page of the list; any other address is not used
            $list = route(Navigation::routeName(Imports::make($type)->screen()));
            $from = url()->previous();
            $this->listUrl = Str::before($from, '?') === $list ? $from : $list;
        }
    }

    /** Whether «رجوع» leaves SET-08 for the list: from the step the list opened, step 1, or the end. */
    public function backLeaves(): bool
    {
        return $this->listUrl !== '' && ($this->step === 1 || $this->step === 5 || ($this->step === 2 && $this->type === $this->listKind));
    }

    /** «تصدير»: the records of the chosen kind in the template's columns (S-003); E-019 when there are none. */
    public function export()
    {
        if (! Imports::has($this->type)) {
            $this->addError('type', msg('E-001'));

            return null;
        }

        return $this->exportKind(Imports::make($this->type));
    }

    public function pick(string $type): void
    {
        if (Imports::has($type)) {
            $this->type = $type;
        }
    }

    /** «التالي» on steps 1 and 2. */
    public function next(): void
    {
        if ($this->step === 1 && ! Imports::has($this->type)) {
            $this->addError('type', msg('E-001'));

            return;
        }
        if ($this->step < 3) {
            $this->step++;
        }
    }

    /** #2 «رفع الملف»: the file arrived; it is checked here for its type and size, then row by row in the queue. */
    public function updatedFile(): void
    {
        $this->resetErrorBag('file');
        $file = $this->file;
        $this->file = null;
        if ($this->step !== 3 || ! Imports::has($this->type) || ! $file instanceof TemporaryUploadedFile) {
            return;
        }

        if (strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            $this->addError('file', msg('E-810'));

            return;
        }
        if ($file->getSize() > Imports::MAX_KB * 1024) {
            $this->addError('file', msg('E-811'));

            return;
        }

        try {
            $path = $file->storeAs((string) auth()->id(), Str::uuid().'.xlsx', Importer::DISK);
            $job = ImportJob::create([
                'type' => $this->type, 'file_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'path' => $path,
                'status' => ImportJob::CHECKING, 'user_id' => auth()->id(),
            ]);
        } catch (Throwable $e) {
            report($e);
            $this->addError('file', msg('E-900'));

            return;
        }

        $this->importId = $job->id;
        CheckImport::dispatch($job->id);
        $this->poll();
    }

    /** Called every second while the job runs, and once after it is queued. */
    public function poll(): void
    {
        $job = $this->job();
        if (! $job) {
            return;
        }

        if ($job->status === ImportJob::FAILED) {
            $failed = $job->failure ?? 'E-900';
            if ($this->step === 3) {
                $this->importId = null;
                $this->addError('file', msg($failed));
            } else {
                $this->toast(msg($failed), 'e', true);
            }
        } elseif ($job->status === ImportJob::CHECKED && $this->step === 3) {
            $this->step = 4;
        } elseif ($job->status === ImportJob::DONE && $this->step === 4) {
            $this->step = 5;
            $this->toast(msg('S-807', ['العدد' => $job->ok_count, 'المتخطى' => $job->skipped_count]));
        }
    }

    /** #4 «استيراد {العدد} صفاً سليماً», after C-807 in the page. */
    public function import(): void
    {
        $job = $this->job();
        if ($this->step !== 4 || ! $job || $job->status !== ImportJob::CHECKED || $job->ok_count === 0) {
            return;
        }

        $job->forceFill(['status' => ImportJob::IMPORTING, 'progress' => 0])->save();
        RunImport::dispatch($job->id);
        $this->poll();
    }

    /** #5 «رجوع» (C-001 is asked in the page once a file is uploaded). */
    public function back(): void
    {
        if ($this->job()?->running()) {
            return;
        }
        if ($this->backLeaves()) {
            $this->redirect($this->listUrl);

            return;
        }
        if ($this->step === 1 || $this->step === 5) {
            return;
        }
        if ($this->step === 4) {
            $this->forgetFile();
        }
        $this->step--;
        $this->resetErrorBag();
    }

    /** #5 «البدء من جديد». */
    public function restart(): void
    {
        if ($this->job()?->running()) {
            return;
        }
        if ($this->step === 4) {
            $this->forgetFile();
        }
        $this->reset('step', 'type', 'importId');
        $this->resetErrorBag();
    }

    /** A checked file that will not be imported: its upload is removed (the job row stays). */
    private function forgetFile(): void
    {
        if (($job = $this->job()) && $job->status === ImportJob::CHECKED) {
            Importer::fail($job, null);
        }
        $this->importId = null;
    }

    private function job(): ?ImportJob
    {
        return $this->importId ? ImportJob::query()->where('user_id', auth()->id())->find($this->importId) : null;
    }

    public function render()
    {
        $job = $this->job();
        $kind = Imports::has($this->type) ? Imports::make($this->type) : null;

        return view('livewire.settings.import', [
            'kinds' => array_map(fn ($c) => (new $c)->label(), Imports::KINDS),
            'kind' => $kind,
            'job' => $job,
            'made' => $this->step === 5 && $job?->record_ids
                ? Booking::query()->with(['customer', 'eventType'])->whereKey($job->record_ids)->orderBy('id')->limit(self::MADE)->get() : collect(),
        ])->layout('components.layouts.app', ['title' => 'استيراد البيانات', 'screen' => 'SET-08']);
    }
}
