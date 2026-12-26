<?php

namespace App\Livewire\Reports;

use App\Enums\Role;
use App\Support\AmmanTime;
use Carbon\CarbonImmutable;
use Livewire\Component;

/**
 * RPT-01 · مركز التقارير (US-077): the seven report cards, each opening its screen. SA, AD and EM; the route's role
 * middleware and boot() refuse WH. The commission card is COM-01: it shows an employee her own commission only (A-11,
 * COM-01 itself, US-081). The RPT-03 card opens «قيد البناء» until US-078 builds it.
 */
class ReportCenterPage extends Component
{
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** @return list<array{id: string, title: string, text: string, icon: string, href: string}> */
    public function cards(): array
    {
        $today = AmmanTime::date(CarbonImmutable::now(AmmanTime::ZONE));
        $employee = auth()->user()->role === Role::EM;

        return [
            ['id' => 'RPT-02', 'title' => 'تقرير التنظيم اليومي', 'text' => 'كل حجوزات يوم واحد بتفاصيلها التشغيلية لمشاركتها مع الفريق.', 'icon' => 'cal', 'href' => route('rpt02', ['date' => $today])],
            ['id' => 'RPT-03', 'title' => 'تقرير التنظيم لفترة', 'text' => 'حجوزات فترة مجمّعة حسب اليوم.', 'icon' => 'list', 'href' => route('rpt03')],
            ['id' => 'ORG-02', 'title' => 'تقرير التنظيمات اليومي', 'text' => 'جدول التنظيمات بشكله الحالي.', 'icon' => 'doc', 'href' => route('org02', ['date' => $today])],
            ['id' => 'RPT-04', 'title' => 'الإيرادات والمدفوعات', 'text' => 'حركة المال لفترة، صافي الحركة النقدية وربح الحجوزات.', 'icon' => 'money', 'href' => route('rpt04')],
            ['id' => 'RPT-05', 'title' => 'الملخص الأسبوعي والشهري', 'text' => 'المبيعات والربح والمستحقات والعمولات والتقييمات.', 'icon' => 'chart', 'href' => route('rpt05')],
            ['id' => 'FIN-04', 'title' => 'الصندوق اليومي', 'text' => 'حركة كل صندوق ليوم والتسكير.', 'icon' => 'box', 'href' => route('fin04')],
            $employee
                ? ['id' => 'COM-01', 'title' => 'عمولتي', 'text' => 'عمولتك ونسبة الحنة لكل شهر.', 'icon' => 'pct', 'href' => route('com01')]
                : ['id' => 'COM-01', 'title' => 'العمولات والرواتب', 'text' => 'عمولات الموظفات ونسب الحنة وكشوف الرواتب.', 'icon' => 'pct', 'href' => route('com01')],
        ];
    }

    public function render()
    {
        return view('livewire.reports.center', ['cards' => $this->cards()])
            ->layout('components.layouts.app', ['title' => 'مركز التقارير', 'screen' => 'RPT-01']);
    }
}
