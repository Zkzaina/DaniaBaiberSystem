<?php

namespace App\Livewire\Reports;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Concerns\WithDocPage;
use App\Models\Branch;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use App\Support\Reports\RevenueReport;
use App\Support\Xlsx;
use Carbon\CarbonImmutable;
use Livewire\Component;
use Throwable;

/**
 * RPT-04 · تقرير الإيرادات والمدفوعات (US-079), from FIN-01 «تقرير الفترة». The numbers are App\Support\Reports\RevenueReport;
 * this screen reads the filters, checks the period (E-001, E-005, E-016, E-760) and writes the print and the Excel file.
 * SA, AD and EM may open it; the route's role middleware and boot() refuse WH on every request.
 */
class RevenueReportPage extends Component
{
    use WithDocPage;

    /** The period as typed (dd/mm/yyyy, CMP-09). */
    public string $from = '';

    public string $to = '';

    /** '' = «الكل», or a branch id. */
    public string $branch = '';

    /** 'confirmed' = مؤكد فقط (default), 'all' = يشمل بانتظار التأكيد. */
    public string $status = 'confirmed';

    /** Payment method values; empty = every method. */
    public array $methods = [];

    public bool $showPrint = false;

    /** The report for the current filters, built once per request. */
    private ?array $built = null;

    private bool $builtDone = false;

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $q = request()->query();
        $ymd = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $today = CarbonImmutable::now(AmmanTime::ZONE);

        // FIN-01 «تقرير الفترة» passes from, to and branch; without them: the first of this month to today (the spec).
        $from = CarbonImmutable::parse($ymd($q['from'] ?? null) ?? $today->startOfMonth()->toDateString(), AmmanTime::ZONE);
        $to = CarbonImmutable::parse($ymd($q['to'] ?? null) ?? $today->toDateString(), AmmanTime::ZONE);
        $this->from = AmmanTime::date($from);
        $this->to = AmmanTime::date($to);

        $branch = $q['branch'] ?? null;
        $this->branch = is_scalar($branch) && ctype_digit((string) $branch) ? (string) $branch : '';
    }

    /**
     * The period, or null after an error under its field: E-001 empty, E-005 not a date, E-016 the end before the start,
     * E-760 longer than one year.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private function period(): ?array
    {
        $this->resetErrorBag(['from', 'to']);

        $from = $this->parseField('from');
        $to = $this->parseField('to');
        if ($from === null || $to === null) {
            return null;
        }
        if ($to->lessThan($from)) {
            $this->addError('to', msg('E-016'));

            return null;
        }
        if ($to->greaterThan($from->addYear()->subDay())) {
            $this->addError('to', msg('E-760'));

            return null;
        }

        return [$from, $to];
    }

    private function parseField(string $name): ?CarbonImmutable
    {
        if (trim($this->{$name}) === '') {
            $this->addError($name, msg('E-001'));

            return null;
        }
        $date = AmmanTime::parseDate($this->{$name});
        if ($date === null) {
            $this->addError($name, msg('E-005'));

            return null;
        }

        return $date;
    }

    /** The report for the filters, or null when the period is not valid. */
    private function report(): ?array
    {
        if ($this->builtDone) {
            return $this->built;
        }
        $this->builtDone = true;

        $period = $this->period();
        if ($period === null) {
            return $this->built = null;
        }

        $known = array_map(fn (PaymentMethod $m) => $m->value, RevenueReport::methods());
        $methods = array_values(array_intersect($this->methods, $known));

        return $this->built = RevenueReport::build(
            $period[0],
            $period[1],
            $this->branch === '' ? null : (int) $this->branch,
            $this->status === 'all',
            $methods,
        );
    }

    protected function printDocument(): PrintDocument
    {
        $report = $this->report();
        abort_if($report === null, 404);

        $from = CarbonImmutable::parse($report['period']['from'], AmmanTime::ZONE);
        $to = CarbonImmutable::parse($report['period']['to'], AmmanTime::ZONE);
        $branch = $report['branch'] === null ? null : Branch::query()->find($report['branch']);

        return new PrintDocument(
            title: 'تقرير الإيرادات والمدفوعات من '.AmmanTime::date($from).' إلى '.AmmanTime::date($to),
            html: view('print.report', [
                'report' => $report,
                'from' => $from,
                'to' => $to,
                'branchName' => $branch?->name ?? 'كل الفروع',
                'logo' => Printer::logo(),
                'methodLabels' => collect(RevenueReport::methods())->mapWithKeys(fn (PaymentMethod $m) => [$m->value => $m->label()])->all(),
            ])->render(),
            filename: 'تقرير-الإيرادات-'.$from->format('Y-m-d').'-'.$to->format('Y-m-d'),
            landscape: true,
            entity: $branch,
            letterhead: false,
        );
    }

    protected function docAudit(): array
    {
        return ['report', $this->from.' - '.$this->to];
    }

    /** «تصدير إكسل»: one sheet per section (S-003). E-019 when nothing matches, E-900 when the file cannot be made. */
    public function export()
    {
        $report = $this->report();
        if ($report === null) {
            return null;
        }
        if ($report['empty']) {
            $this->toast(msg('E-019'), 'e');

            return null;
        }

        $from = $report['period']['from'];
        $to = $report['period']['to'];
        $file = 'تقرير-الإيرادات-'.$from.'-'.$to.'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'dania-xlsx');

        try {
            Xlsx::writeSheets($path, RevenueReport::sheets($report));
        } catch (Throwable $e) {
            report($e);
            @unlink($path);
            $this->toast(msg('E-900'), 'e');

            return null;
        }

        Audit::log(Audit::EXPORT, null, [
            'list' => 'RPT-04',
            'period' => $from.' - '.$to,
            'branch' => $report['branch'] === null ? 'الكل' : Branch::query()->whereKey($report['branch'])->value('name'),
            'status' => $this->status === 'all' ? 'يشمل بانتظار التأكيد' : 'مؤكد فقط',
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
        if ($this->showPrint && $report !== null) {
            $sheet = app(Printer::class)->html($this->printDocument());
        }

        return view('livewire.reports.revenue-report', [
            'report' => $report,
            'branches' => Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            'allMethods' => RevenueReport::methods(),   // not «methods»: the chosen ones are the public property
            'sheet' => $sheet,
        ])->layout('components.layouts.app', ['title' => 'الإيرادات والمدفوعات', 'screen' => 'RPT-04']);
    }
}
