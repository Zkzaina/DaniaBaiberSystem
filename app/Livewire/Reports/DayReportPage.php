<?php

namespace App\Livewire\Reports;

use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Concerns\WithDocPage;
use App\Models\Branch;
use App\Support\AmmanTime;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use App\Support\Reports\DayReport;
use Carbon\CarbonImmutable;
use Livewire\Component;

/**
 * RPT-02 · تقرير التنظيم اليومي (US-077), from BKG-01 «تقرير اليوم» (?date=, ?branch=), DSH-02 and RPT-01. SA, AD and EM;
 * the route's role middleware and boot() refuse WH on every request. The cards come from App\Support\Reports\DayReport.
 */
class DayReportPage extends Component
{
    use WithDocPage;

    /** The day as typed (dd/mm/yyyy, CMP-09). */
    public string $date = '';

    /** '' = «الكل», or a branch id. */
    public string $branch = '';

    /** BookingType values; empty = every type. */
    public array $types = [];

    /** «إظهار المتبقي»: off until it is switched on, and then the cards and the PDF show what is left to collect. */
    public bool $showRemaining = false;

    /** «طباعة» opens the A4 sheet below the paper (the same sheet the PDF is made from). */
    public bool $showPrint = false;

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $q = request()->query();
        $ymd = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;

        $day = CarbonImmutable::parse($ymd($q['date'] ?? null) ?? CarbonImmutable::now(AmmanTime::ZONE)->toDateString(), AmmanTime::ZONE);
        $this->date = AmmanTime::date($day);

        // BR-002: an employee (EM) starts on her own branch; SA and AD start on «الكل».
        $user = auth()->user();
        $own = $user->role === Role::EM && $user->branch_id ? (string) $user->branch_id : '';

        $branch = $q['branch'] ?? null;
        $this->branch = is_scalar($branch) && ctype_digit((string) $branch) ? (string) $branch : $own;
    }

    /** The day, or null after an error under the field: E-001 when empty, E-005 when not a date. */
    private function day(): ?CarbonImmutable
    {
        $this->resetErrorBag('date');

        if (trim($this->date) === '') {
            $this->addError('date', msg('E-001'));

            return null;
        }

        $day = AmmanTime::parseDate($this->date);
        if ($day === null) {
            $this->addError('date', msg('E-005'));

            return null;
        }

        return $day;
    }

    /** «اليوم السابق» and «اليوم التالي»: one day before or after. */
    public function shift(int $days): void
    {
        $day = $this->day() ?? CarbonImmutable::now(AmmanTime::ZONE);
        $this->date = AmmanTime::date($day->addDays($days));
    }

    private function branchId(): ?int
    {
        return $this->branch === '' ? null : (int) $this->branch;
    }

    /** @return list<string> */
    private function typeValues(): array
    {
        $known = array_map(fn (BookingType $t) => $t->value, BookingType::cases());

        return array_values(array_intersect($this->types, $known));
    }

    /** The report for the filters, or null when the date is not valid. */
    private function report(): ?array
    {
        $day = $this->day();

        return $day === null ? null : DayReport::build($day, $this->branchId(), $this->typeValues(), $this->showRemaining);
    }

    protected function printDocument(): PrintDocument
    {
        $day = $this->day();
        abort_if($day === null, 404);

        $report = DayReport::build($day, $this->branchId(), $this->typeValues(), $this->showRemaining);
        $branch = $this->branchId() === null ? null : Branch::query()->find($this->branchId());

        return new PrintDocument(
            title: 'تقرير التنظيم — '.AmmanTime::dayLabel($day),
            html: view('print.day-report', [
                'report' => $report,
                'branchName' => $branch?->name ?? 'كل الفروع',
                'logo' => Printer::logo(),
            ])->render(),
            filename: 'تنظيم-'.$day->format('Y-m-d'),
            entity: $branch,
            letterhead: false,
        );
    }

    /** «طباعة» and «تنزيل PDF» write «طباعة تقرير التنظيم اليومي» and «تنزيل …» with the day (FSD §7.5). */
    protected function docAudit(): array
    {
        return ['day_report', $this->date];
    }

    public function render()
    {
        $report = $this->report();

        $sheet = null;
        if ($this->showPrint && $report !== null && ! $report['empty']) {
            $sheet = app(Printer::class)->html($this->printDocument());
        }

        return view('livewire.reports.day-report', [
            'report' => $report,
            'sheet' => $sheet,
            'branchName' => $this->branchId() === null ? 'كل الفروع' : (Branch::query()->find($this->branchId())?->name ?? 'كل الفروع'),
            'logo' => Printer::logo(),
            'branches' => Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            // not «types»: that name is the public property of the chips, which would replace this list
            'typeOptions' => BookingType::cases(),
        ])->layout('components.layouts.app', ['title' => 'تقرير التنظيم اليومي', 'screen' => 'RPT-02']);
    }
}
