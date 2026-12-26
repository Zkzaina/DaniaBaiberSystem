{{-- RPT-03 · تقرير التنظيم لفترة (US-078): the days of the period, one table each, split between the A4 pages by the print
     engine (x-print-pages). The rows come from App\Support\Reports\PeriodReport; nothing here shows a price or a cost. --}}
@php
    use App\Support\AmmanTime;
@endphp
<x-print-pages :watermark="null">
    <x-slot:head>
        <div class="ph1">
            <img src="{{ $logo }}" alt="">
            <div class="grow">
                <div class="bn">دانيا بيبرس</div>
                <div class="sm" data-branch>{{ $branchName }} · {{ $report['total'] }} حجوزات</div>
            </div>
            <div class="tt">
                تقرير التنظيم — من {{ AmmanTime::date($report['from']) }} إلى {{ AmmanTime::date($report['to']) }}<br>
                <span class="sm num" dir="ltr">{{ $report['from']->format('Y-m-d') }} — {{ $report['to']->format('Y-m-d') }}</span>
            </div>
        </div>
    </x-slot:head>

    @if ($report['empty'])
        <p class="muted">لا توجد حجوزات في هذه الفترة.</p>
    @else
        @include('livewire.reports.partials.period-days', ['days' => $report['days']])
    @endif
</x-print-pages>
