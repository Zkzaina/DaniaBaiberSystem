{{--
    ORG-02 · تنظيمات يوم (US-051, CMP-12): the day's arrangements on A4 landscape pages. The head repeats on every page and the
    table goes on under its own header (x-print-pages). The numbers come from App\Support\Reports\OrganisationDay only.
--}}
@php
    use App\Support\AmmanTime;
@endphp
<style>
    .orgt { width: 100%; border-collapse: collapse; font-size: 12px; }
    .orgt th, .orgt td { border: 1px solid #d9c6a8; padding: 5px 7px; vertical-align: top; text-align: start; }
    .orgt th { background: #f3e6d1; color: #771d36; font-weight: 600; }
    .orgt .num { white-space: nowrap; }
</style>
<x-print-pages :watermark="null">
    <x-slot:head>
        <div class="ph1">
            <img src="{{ $logo }}" alt="">
            <div class="grow">
                <div class="bn">دانيا بيبرس</div>
                <div class="sm" data-branch>{{ $branchName }}</div>
            </div>
            <div class="tt">
                تنظيمات يوم {{ AmmanTime::dayLabel($report['date']) }}<br>
                <span class="sm num" dir="ltr">{{ $report['date']->format('Y-m-d') }}</span>
            </div>
        </div>
    </x-slot:head>

    <section data-split="rows" data-part="parties">
        <h5>الحفلات</h5>
        @include('livewire.organisation.table', ['report' => $report, 'print' => true, 'back' => null])
    </section>

    <section data-part="dress">
        <div class="dress">
            <b>لباس الفرقة</b>
            @forelse ($report['dress'] as $group)
                <div>{{ $group['colour'] }}: {{ implode('، ', $group['names']) }}</div>
            @empty
                <div>لا ألوان محددة.</div>
            @endforelse
            <div style="margin-top:6px"><b>المشاركون اليوم: {{ $report['participants'] }}</b></div>
        </div>
    </section>
</x-print-pages>
