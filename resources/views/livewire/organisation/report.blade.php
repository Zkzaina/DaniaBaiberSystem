{{-- ORG-02 · إصدار التنظيمات (US-051): the day's arrangements sheet, with «طباعة», «حفظ PDF», «حفظ صورة» and «مشاركة» (CMP-12).
     Clicking a row opens ORG-01, which comes back here (the report is rebuilt from the saved arrangements). --}}
@php
    use App\Support\AmmanTime;
@endphp
<div class="page" data-org-report>
    <div class="ftop">
        <div class="row" style="gap:4px;align-items:end">
            <button type="button" class="ib" wire:click="shift(-1)" aria-label="اليوم السابق" data-day="-1"><x-icon name="back" /></button>
            <x-date name="date" label="التاريخ" required wire:model.live="date" />
            <button type="button" class="ib" wire:click="shift(1)" aria-label="اليوم التالي" data-day="1" style="transform:scaleX(-1)"><x-icon name="back" /></button>
        </div>
        <x-field name="branch" label="الفرع">
            <select id="branch" class="in" wire:model.live="branch" data-branch>
                <option value="">الكل</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
        </x-field>
        <span class="grow"></span>
        @if ($report !== null)
            <div class="bar">
                <button type="button" class="btn" wire:click="openPrint" data-print @disabled($report['empty'])><x-icon name="print" /> طباعة</button>
                <button type="button" class="btn o" wire:click="printPdf" wire:loading.attr="disabled" wire:target="printPdf" data-org-pdf @disabled($report['empty'])><x-icon name="dl" /> حفظ PDF</button>
                <button type="button" class="btn o" wire:click="printPng" wire:loading.attr="disabled" wire:target="printPng" data-org-png @disabled($report['empty'])><x-icon name="image" /> حفظ صورة</button>
                <button type="button" class="btn o only-mob" wire:click="openPrint" data-org-share @disabled($report['empty'])><x-icon name="share" /> مشاركة</button>
            </div>
        @endif
    </div>

    @if ($report === null)
        <p class="muted" data-notready>أدخل التاريخ بالشكل الصحيح.</p>
    @else
        <section class="card" style="padding:14px 16px" data-org-sheet>
            <div class="orgh">
                <img src="{{ asset('img/logo.jpg') }}" alt="شعار دانيا بيبرس">
                <h3>تنظيمات يوم {{ AmmanTime::dayLabel($report['date']) }}</h3>
                @if ($report['branchId'])
                    <span class="muted">{{ $branches->firstWhere('id', $report['branchId'])?->name }}</span>
                @endif
            </div>

            @if ($report['empty'])
                <div class="state"><p class="muted" data-empty>لا توجد حفلات مؤكدة في هذا اليوم.</p></div>
            @else
                <div class="scroll">
                    @include('livewire.organisation.table', ['report' => $report, 'print' => false, 'back' => $back])
                </div>

                <div class="dress" style="margin-top:12px" data-dress>
                    <b>لباس الفرقة</b>
                    @forelse ($report['dress'] as $group)
                        <div>{{ $group['colour'] }}: {{ implode('، ', $group['names']) }}</div>
                    @empty
                        <div class="muted">لا ألوان محددة.</div>
                    @endforelse
                    <div style="margin-top:6px"><b data-participants>المشاركون اليوم: {{ $report['participants'] }}</b></div>
                </div>
            @endif
        </section>
        <p class="hint" style="margin-top:8px">انقري على صف لفتح تنظيمات الحفلة. لا تظهر في التقرير مبالغ ولا أرقام هواتف، ولا المسودات والملغاة والمؤجلة بلا موعد.</p>
    @endif

    <x-print-preview />
</div>
