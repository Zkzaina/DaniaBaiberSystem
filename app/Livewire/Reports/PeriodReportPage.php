<?php

namespace App\Livewire\Reports;

use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Concerns\WithDocPage;
use App\Models\Branch;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use App\Support\Reports\PeriodReport;
use App\Support\Xlsx;
use Carbon\CarbonImmutable;
use Livewire\Component;
use Throwable;

/**
 * RPT-03 · تقرير التنظيم لفترة (US-078), from BKG-01 «تقرير لفترة» (?from=&to=&branch=) and RPT-01. SA, AD and EM; the
 * route's role middleware and boot() refuse WH on every request. The rows come from App\Support\Reports\PeriodReport;
 * this page reads the filters, checks the period (E-001, E-005, E-016, E-760) and writes the print and the Excel file.
 */
class PeriodReportPage extends Component
{
    use WithDocPage;

    /** The period as typed (dd/mm/yyyy, CMP-09). Defaults: today to today + 6 (the spec). */
    public string $from = '';

    public string $to = '';

    /** '' = «الكل», or a branch id. */
    public string $branch = '';

    /** BookingType values; empty = every type. */
    public array $types = [];

    /** '' = every staff member, or the id of the staff member responsible for the booking. */
    public string $follower = '';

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

        // BKG-01 «تقرير لفترة» passes the period of its filter; without it: today to today + 6.
        $from = CarbonImmutable::parse($ymd($q['from'] ?? null) ?? $today->toDateString(), AmmanTime::ZONE);
        $to = CarbonImmutable::parse($ymd($q['to'] ?? null) ?? $from->addDays(6)->toDateString(), AmmanTime::ZONE);
        $this->from = AmmanTime::date($from);
        $this->to = AmmanTime::date($to);

        // BR-002: an employee (EM) starts on her own branch; SA and AD start on «الكل».
        $user = auth()->user();
        $own = $user->role === Role::EM && $user->branch_id ? (string) $user->branch_id : '';

        $branch = $q['branch'] ?? null;
        $this->branch = is_scalar($branch) && ctype_digit((string) $branch) ? (string) $branch : $own;
    }

    /** «هذا الأسبوع» (Saturday to Friday), «هذا الشهر», «الشهر القادم»: fills «من» and «إلى». */
    public function preset(string $key): void
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE);

        if ($key === 'week') {
            $from = $today->subDays(($today->dayOfWeek + 1) % 7);
            $to = $from->addDays(6);
        } elseif ($key === 'month') {
            $from = $today->startOfMonth();
            $to = $today->endOfMonth();
        } elseif ($key === 'next') {
            $from = $today->addMonthNoOverflow()->startOfMonth();
            $to = $from->endOfMonth();
        } else {
            return;
        }

        $this->from = AmmanTime::date($from);
        $this->to = AmmanTime::date($to);
        $this->built = null;
        $this->builtDone = false;
    }

    /**
     * The period, or null after an error under its field: E-001 when empty, E-005 when not a date, E-016 when the end is
     * before the start, E-760 when it is longer than one year.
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

    private function branchId(): ?int
    {
        return $this->branch === '' ? null : (int) $this->branch;
    }

    private function responsibleId(): ?int
    {
        return ctype_digit($this->follower) && $this->follower !== '' ? (int) $this->follower : null;
    }

    /** @return list<string> */
    private function typeValues(): array
    {
        $known = array_map(fn (BookingType $t) => $t->value, BookingType::cases());

        return array_values(array_intersect($this->types, $known));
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

        return $this->built = PeriodReport::build(
            $period[0],
            $period[1],
            $this->branchId(),
            $this->typeValues(),
            $this->responsibleId(),
        );
    }

    protected function printDocument(): PrintDocument
    {
        $report = $this->report();
        abort_if($report === null, 404);

        $branch = $report['branchId'] === null ? null : Branch::query()->find($report['branchId']);

        return new PrintDocument(
            title: 'تقرير التنظيم — من '.AmmanTime::date($report['from']).' إلى '.AmmanTime::date($report['to']),
            html: view('print.period-report', [
                'report' => $report,
                'branchName' => $branch?->name ?? 'كل الفروع',
                'logo' => Printer::logo(),
            ])->render(),
            filename: 'تنظيم-'.$report['from']->format('Y-m-d').'-'.$report['to']->format('Y-m-d'),
            landscape: true,
            entity: $branch,
            letterhead: false,
        );
    }

    /** «طباعة» and «تنزيل PDF» write «طباعة تقرير التنظيم لفترة» and «تنزيل …» with the period (FSD §7.5). */
    protected function docAudit(): array
    {
        return ['period_report', $this->from.' - '.$this->to];
    }

    /** «تصدير إكسل»: one row per booking (S-003). E-019 when nothing matches, E-020 above 10,000 rows, E-900 when the file cannot be made. */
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
        if (PeriodReport::exceedsExport($report['total'])) {
            $this->toast(msg('E-020'), 'e');

            return null;
        }

        $file = 'تقرير_التنظيم_'.CarbonImmutable::now(AmmanTime::ZONE)->format('Y-m-d').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'dania-xlsx');

        try {
            Xlsx::writeSheets($path, [[
                'name' => 'تقرير التنظيم',
                'header' => PeriodReport::HEADER,
                'money' => [],
                'rows' => PeriodReport::exportRows($report),
            ]]);
        } catch (Throwable $e) {
            report($e);
            @unlink($path);
            $this->toast(msg('E-900'), 'e');

            return null;
        }

        Audit::log(Audit::EXPORT, null, [
            'list' => 'RPT-03',
            'period' => AmmanTime::date($report['from']).' - '.AmmanTime::date($report['to']),
            'branch' => $report['branchId'] === null ? 'الكل' : Branch::query()->whereKey($report['branchId'])->value('name'),
            'follower' => $report['responsibleId'] === null ? 'الكل' : User::query()->whereKey($report['responsibleId'])->value('name'),
            'bookings' => $report['total'],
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
        if ($this->showPrint && $report !== null && ! $report['empty']) {
            $sheet = app(Printer::class)->html($this->printDocument());
        }

        return view('livewire.reports.period-report', [
            'report' => $report,
            'sheet' => $sheet,
            'logo' => Printer::logo(),
            'periodLabel' => $this->from.' إلى '.$this->to,
            'branchName' => $this->branch === '' ? 'كل الفروع' : (Branch::query()->find((int) $this->branch)?->name ?? 'كل الفروع'),
            'branches' => Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            // AD and EM only: the staff members a booking can be followed by (the team's filter)
            'followers' => User::query()
                ->whereIn('role', [Role::AD->value, Role::EM->value])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'typeOptions' => BookingType::cases(),
        ])->layout('components.layouts.app', ['title' => 'تقرير التنظيم لفترة', 'screen' => 'RPT-03']);
    }
}
