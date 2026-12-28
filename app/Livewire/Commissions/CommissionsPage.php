<?php

namespace App\Livewire\Commissions;

use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Branch;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Commissions;
use App\Support\Money;
use App\Support\Settings;
use App\Support\Xlsx;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Component;
use Throwable;

/**
 * COM-01 · العمولات الشهرية (US-081): the commissions and henna shares of each staff member for one month (BR-150,
 * BR-151, BR-153). SA and AD see every staff member, use the filters and export. EM sees only her own row and gets
 * no filters or export (A-11), enforced here on the server. WH is refused on every request.
 */
class CommissionsPage extends Component
{
    use WithFormFeedback;

    public string $month = '';

    public string $branch = '';

    public bool $withInactive = false;

    public string $search = '';

    public string $sortBy = 'total';

    public string $sortDir = 'desc';

    /** The staff member whose details are open (one at a time). */
    public ?int $open = null;

    /** The details tab: 'com' (العمولات) or 'henna' (نسب الحنة). */
    public string $tab = 'com';

    /** A message shown above the table (E-781 for a future month). */
    public ?string $error = null;

    private const SORTABLE = ['count', 'sales', 'commission', 'henna', 'total'];

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $this->month = Commissions::currentMonth();
        $requested = Commissions::parseMonth(request()->query('month'));
        if ($requested !== null) {
            $this->month = $requested;
            $this->checkFuture();
        }
    }

    /** The month picker: anything that is not a month is put back to the current one. */
    public function updatedMonth($value): void
    {
        $month = Commissions::parseMonth($value);
        if ($month === null) {
            $this->month = Commissions::currentMonth();
            $this->error = null;

            return;
        }
        $this->month = $month;
        $this->open = null;
        $this->checkFuture();
    }

    public function previous(): void
    {
        $this->moveTo(Commissions::shift($this->month, -1));
    }

    /** «التالي» is disabled on the current month; a future month is refused with E-781. */
    public function next(): void
    {
        $this->moveTo(Commissions::shift($this->month, 1));
    }

    public function toggle(int $id): void
    {
        if (! $this->canSee($id)) {
            return;
        }
        $this->open = $this->open === $id ? null : $id;
        $this->tab = 'com';
    }

    public function showTab(string $tab): void
    {
        $this->tab = $tab === 'henna' ? 'henna' : 'com';
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE, true)) {
            return;
        }
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'desc' ? 'asc' : 'desc';

            return;
        }
        $this->sortBy = $column;
        $this->sortDir = 'desc';
    }

    /** CMP-11: the summary and the details, one sheet each (SA, AD). */
    public function export()
    {
        abort_if($this->isStaffView(), 403);

        $rows = $this->rows();
        if ($rows->isEmpty()) {
            $this->toast(msg('E-019'), 'e');

            return null;
        }

        $file = 'العمولات_'.CarbonImmutable::now(AmmanTime::ZONE)->format('Y-m-d').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'dania-xlsx');

        try {
            Xlsx::writeSheets($path, $this->sheets($rows));
        } catch (Throwable $e) {
            report($e);
            @unlink($path);
            $this->toast(msg('E-900'), 'e');

            return null;
        }

        Audit::log(Audit::EXPORT, null, [
            'list' => 'COM-01',
            'month' => $this->month,
            'branch' => $this->branch === '' ? 'الكل' : Branch::query()->whereKey((int) $this->branch)->value('name'),
            'search' => $this->search,
            'rows' => $rows->count(),
        ]);
        $this->toast(msg('S-003'));

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function render()
    {
        $future = Commissions::isFuture($this->month);
        $rows = $future ? collect() : $this->rows();

        if ($this->open !== null && ! $rows->contains(fn (array $r) => $r['user']->id === $this->open)) {
            $this->open = null;
        }

        $details = null;
        if ($this->open !== null) {
            $details = [
                'user' => $rows->first(fn (array $r) => $r['user']->id === $this->open)['user'],
                'lines' => Commissions::lines($this->open, $this->month),
                'henna' => Commissions::hennaDays($this->open, $this->month),
            ];
        }

        return view('livewire.commissions.commissions-page', [
            'rows' => $future ? collect() : $this->sorted($rows),
            'details' => $details,
            'staff' => $this->isStaffView(),
            'current' => Commissions::currentMonth(),
            'monthTitle' => AmmanTime::monthTitle(CarbonImmutable::createFromFormat('!Y-m', $this->month, AmmanTime::ZONE)),
            'paidLabel' => Commissions::statusLabel(Commissions::PAID),
            'rate' => Settings::formatPercent(Settings::int('commission_rate')),
            'hennaRate' => Settings::formatPercent(Settings::int('henna_rate')),
            'hennaMin' => Money::number(Settings::int('henna_threshold')),
            'branches' => $this->isStaffView() ? collect() : Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']),
        ])->layout('components.layouts.app', ['title' => $this->isStaffView() ? 'عمولتي' : 'العمولات الشهرية', 'screen' => 'COM-01']);
    }

    private function moveTo(string $month): void
    {
        if (Commissions::isFuture($month)) {
            $this->error = msg('E-781');

            return;
        }
        $this->month = $month;
        $this->open = null;
        $this->error = null;
    }

    private function checkFuture(): void
    {
        $this->error = Commissions::isFuture($this->month) ? msg('E-781') : null;
    }

    private function isStaffView(): bool
    {
        return auth()->user()->role === Role::EM;
    }

    /** EM sees her own row only, whatever she sends (A-11). */
    private function canSee(int $id): bool
    {
        return ! $this->isStaffView() || $id === auth()->id();
    }

    /** @return Collection<int, array{user: User, count: int, sales: int, commission: int, henna: int, total: int, status: string}> */
    private function rows(): Collection
    {
        $staff = $this->isStaffView();

        return Commissions::rows(
            $this->month,
            $staff ? auth()->id() : null,
            $staff || $this->branch === '' ? null : (int) $this->branch,
            ! $staff && $this->withInactive,
            $staff ? '' : trim($this->search),
        );
    }

    private function sorted(Collection $rows): Collection
    {
        $column = $this->sortBy;

        return $this->sortDir === 'asc'
            ? $rows->sortBy($column)->values()
            : $rows->sortByDesc($column)->values();
    }

    /** @param  Collection<int, array{user: User, count: int, sales: int, commission: int, henna: int, total: int, status: string}>  $rows */
    private function sheets(Collection $rows): array
    {
        $summary = $rows->map(fn (array $r) => [
            $r['user']->name, $r['count'], $r['sales'], $r['commission'], $r['henna'], $r['total'], $r['status'],
        ])->values()->all();

        $details = [];
        foreach ($rows as $r) {
            foreach (Commissions::lines($r['user']->id, $this->month) as $line) {
                $details[] = [
                    $r['user']->name,
                    $line->kind === CommissionKind::Adjustment ? 'تسوية' : 'عمولة',
                    $line->booking?->number ?? '—',
                    $line->source_date->format('d/m/Y'),
                    $line->booking?->event_date?->format('d/m/Y') ?? '—',
                    (int) $line->base_fils,
                    $line->rate / 100,
                    (int) $line->amount_fils,
                ];
            }
            foreach (Commissions::hennaDays($r['user']->id, $this->month) as $day) {
                $details[] = [
                    $r['user']->name, 'نسبة الحنة', '—', CarbonImmutable::parse($day['day'])->format('d/m/Y'), '—',
                    $day['total'], $day['rate'] / 100, $day['share'],
                ];
            }
        }

        return [
            ['name' => 'الملخص', 'header' => ['الموظفة', 'حجوزات المناسبة المؤكدة', 'المبيعات', 'العمولة', 'نسب الحنة', 'الإجمالي', 'حالة الكشف'],
                'money' => [2, 3, 4, 5], 'rows' => $summary],
            ['name' => 'التفاصيل', 'header' => ['الموظفة', 'النوع', 'رقم الحجز', 'تاريخ التأكيد', 'تاريخ المناسبة', 'السعر النهائي', 'النسبة', 'العمولة'],
                'money' => [5, 7], 'rows' => $details],
        ];
    }
}
