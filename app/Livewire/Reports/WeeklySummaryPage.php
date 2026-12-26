<?php

namespace App\Livewire\Reports;

use App\Enums\Role;
use App\Livewire\Concerns\WithDocPage;
use App\Models\Branch;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use App\Support\Reports\WeeklySummary;
use App\Support\Xlsx;
use Carbon\CarbonImmutable;
use Livewire\Component;
use Throwable;

/**
 * RPT-05 · الملخص الأسبوعي والشهري (US-080). The numbers are App\Support\Reports\WeeklySummary; this screen reads the
 * filters, writes the print and the Excel file, and gives an EM her own commission row only (A-11, on the server).
 * SA, AD and EM may open it; boot() refuses WH on every request.
 */
class WeeklySummaryPage extends Component
{
    use WithDocPage;

    /** WeeklySummary::WEEK or MONTH. */
    public string $type = WeeklySummary::MONTH;

    /** A date inside the period (Y-m-d). */
    public string $anchor = '';

    /** '' = «الكل», or a branch id. */
    public string $branch = '';

    public bool $showPrint = false;

    private ?array $built = null;

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $q = request()->query();
        $ymd = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;

        $this->type = ($q['type'] ?? null) === WeeklySummary::WEEK ? WeeklySummary::WEEK : WeeklySummary::MONTH;
        $this->anchor = $ymd($q['date'] ?? null) ?? CarbonImmutable::now(AmmanTime::ZONE)->toDateString();

        $branch = $q['branch'] ?? null;
        if (is_scalar($branch) && ctype_digit((string) $branch)) {
            $this->branch = (string) $branch;
        } elseif (auth()->user()->role === Role::EM && auth()->user()->branch_id !== null) {
            // BR-002: a staff member's default is her own branch
            $this->branch = (string) auth()->user()->branch_id;
        }
    }

    /** Switches between «أسبوع» and «شهر», keeping the date of the period. */
    public function setType(string $type): void
    {
        if (in_array($type, [WeeklySummary::WEEK, WeeklySummary::MONTH], true)) {
            $this->type = $type;
            $this->built = null;
        }
    }

    /** «السابق» (-1) and «التالي» (+1): moves the period by one week or one month. */
    public function move(int $steps): void
    {
        $this->anchor = WeeklySummary::shiftAnchor($this->type, $this->anchorDate(), $steps)->toDateString();
        $this->built = null;
    }

    private function anchorDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->anchor, AmmanTime::ZONE);
    }

    /** The summary for the filters, built once per request. */
    private function report(): array
    {
        return $this->built ??= WeeklySummary::build(
            $this->type,
            $this->anchorDate(),
            $this->branch === '' ? null : (int) $this->branch,
            auth()->user()->role === Role::EM ? auth()->id() : null,
        );
    }

    private function periodLabel(array $report): string
    {
        return AmmanTime::date($report['from']).' إلى '.AmmanTime::date($report['to']);
    }

    protected function printDocument(): PrintDocument
    {
        $report = $this->report();
        $branch = $report['branch'] === null ? null : Branch::query()->find($report['branch']);

        return new PrintDocument(
            title: 'الملخص '.($report['type'] === WeeklySummary::WEEK ? 'الأسبوعي' : 'الشهري').' من '.$this->periodLabel($report),
            html: view('print.summary', [
                'report' => $report,
                'branchName' => $branch?->name ?? 'كل الفروع',
                'logo' => Printer::logo(),
                'typeLabel' => $report['type'] === WeeklySummary::WEEK ? 'الأسبوعي' : 'الشهري',
                'periodLabel' => $this->periodLabel($report),
            ])->render(),
            filename: 'الملخص-'.$report['from']->format('Y-m-d').'-'.$report['to']->format('Y-m-d'),
            landscape: false,
            entity: $branch,
            letterhead: false,
        );
    }

    protected function docAudit(): array
    {
        return ['summary', $this->periodLabel($this->report())];
    }

    /** «تصدير إكسل» (S-003). E-019 when nothing matches, E-900 when the file cannot be made. */
    public function export()
    {
        $report = $this->report();
        if ($report['empty']) {
            $this->toast(msg('E-019'), 'e');

            return null;
        }

        $from = $report['from']->toDateString();
        $to = $report['to']->toDateString();
        $file = 'الملخص-'.$from.'-'.$to.'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'dania-xlsx');

        try {
            Xlsx::writeSheets($path, WeeklySummary::sheets($report));
        } catch (Throwable $e) {
            report($e);
            @unlink($path);
            $this->toast(msg('E-900'), 'e');

            return null;
        }

        Audit::log(Audit::EXPORT, null, [
            'list' => 'RPT-05',
            'period' => $from.' - '.$to,
            'type' => $report['type'] === WeeklySummary::WEEK ? 'أسبوع' : 'شهر',
            'branch' => $report['branch'] === null ? 'الكل' : Branch::query()->whereKey($report['branch'])->value('name'),
            'bookings' => $report['bookings'],
        ]);
        $this->toast(msg('S-003'));

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function render()
    {
        $report = $this->report();

        $sheet = null;
        if ($this->showPrint) {
            $sheet = app(Printer::class)->html($this->printDocument());
        }

        return view('livewire.reports.weekly-summary', [
            'report' => $report,
            'periodLabel' => $this->periodLabel($report),
            'branches' => Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            'sheet' => $sheet,
        ])->layout('components.layouts.app', ['title' => 'الملخص الأسبوعي والشهري', 'screen' => 'RPT-05']);
    }
}
