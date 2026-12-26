<?php

namespace App\Livewire\Organisation;

use App\Enums\Role;
use App\Livewire\Concerns\WithPrint;
use App\Models\Branch;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use App\Support\Reports\OrganisationDay;
use Carbon\CarbonImmutable;
use Livewire\Component;

/**
 * ORG-02 · إصدار التنظيمات (US-051): the day's arrangements sheet, opened from BKG-01 «إصدار التنظيمات», the calendar's day
 * panel (?date=) and the «المزيد» menu. SA, AD and EM; the route's role middleware and boot() refuse WH on every request.
 * The rows, columns and numbers come from App\Support\Reports\OrganisationDay only.
 */
class OrganisationReportPage extends Component
{
    use WithPrint;

    /** The day as typed (dd/mm/yyyy, CMP-09). */
    public string $date = '';

    /** '' = «الكل», or a branch id. */
    public string $branch = '';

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

        $branch = $q['branch'] ?? null;
        $this->branch = is_scalar($branch) && ctype_digit((string) $branch) ? (string) $branch : '';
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

    /** «‹» and «›»: the day before or after. */
    public function shift(int $days): void
    {
        $day = $this->day() ?? CarbonImmutable::now(AmmanTime::ZONE);
        $this->date = AmmanTime::date($day->addDays($days));
    }

    private function branchId(): ?int
    {
        return $this->branch === '' ? null : (int) $this->branch;
    }

    /** The sheet for the filters, or null when the date is not valid. */
    private function report(): ?array
    {
        $day = $this->day();

        return $day === null ? null : OrganisationDay::build($day, $this->branchId());
    }

    protected function printDocument(): PrintDocument
    {
        $day = $this->day();
        abort_if($day === null, 404);

        $report = OrganisationDay::build($day, $this->branchId());
        $branch = $this->branchId() === null ? null : Branch::query()->find($this->branchId());

        return new PrintDocument(
            title: 'تنظيمات يوم '.AmmanTime::dayLabel($day),
            html: view('print.organisation', [
                'report' => $report,
                'branchName' => $branch?->name ?? 'كل الفروع',
                'logo' => Printer::logo(),
            ])->render(),
            filename: 'تنظيمات_'.$day->format('Y-m-d'),
            landscape: true,
            image: true,
            branch: $branch,
            letterhead: false,
        );
    }

    /** «طباعة», «حفظ PDF», «حفظ صورة» and «مشاركة» write «طباعة تقرير» and «تصدير تقرير» with the date (FSD §7.5). */
    protected function auditPrint(PrintDocument $doc, string $action, string $value): void
    {
        Audit::log($action.'_organisation', null, [Audit::row('التاريخ', null, $this->date)]);
    }

    /** The day's path with its filters, for ORG-01's «إلغاء» and «×» to come back to this sheet. */
    private function backPath(): string
    {
        return route('org02', array_filter(['date' => $this->date ? (AmmanTime::parseDate($this->date)?->format('Y-m-d')) : null, 'branch' => $this->branchId()]), absolute: false);
    }

    public function render()
    {
        $report = $this->report();

        return view('livewire.organisation.report', [
            'report' => $report,
            'branches' => Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            'back' => $this->backPath(),
        ])->layout('components.layouts.app', ['title' => 'إصدار التنظيمات', 'screen' => 'ORG-02']);
    }
}
