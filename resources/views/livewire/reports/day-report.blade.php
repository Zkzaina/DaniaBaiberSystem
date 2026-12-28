{{-- RPT-02 · تقرير التنظيم اليومي (US-077), as the prototype: the header with «طباعة» and «تنزيل PDF», the filter card (the day
     with its arrows, the branch, the booking types, «إظهار المتبقي»), then the report paper with one card per booking.
     «طباعة» opens the A4 sheet the PDF is made from (App\Support\Reports\DayReport). --}}
@php
    use App\Support\AmmanTime;
    use App\Support\Money;
@endphp
<div>
    <div class="ph">
        <a class="btn o" href="{{ route('rpt01') }}" data-back>الرجوع</a>
        <h2>تقرير التنظيم اليومي</h2>
        @if ($report !== null && ! $report['empty'])
            <div class="bar">
                <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة</button>
                <button type="button" class="btn o" data-pdf wire:click="printPdf">تنزيل PDF</button>
            </div>
        @endif
    </div>

    <section class="card rfil" data-filters>
        <div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end">
            <button type="button" class="ib" wire:click="shift(-1)" aria-label="اليوم السابق" data-day="-1" style="transform:scaleX(-1)"><x-icon name="back" /></button>
            <x-date name="date" label="التاريخ" required wire:model.live="date" />
            <button type="button" class="ib" wire:click="shift(1)" aria-label="اليوم التالي" data-day="1"><x-icon name="back" /></button>
            <x-field name="branch" label="الفرع">
                <select id="branch" class="sel" wire:model.live="branch" data-branch>
                    <option value="">الكل</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        <div class="f">
            <div class="lbl">نوع الحجز</div>
            <div class="chips" data-types>
                @foreach ($typeOptions as $t)
                    <label class="chip"><input type="checkbox" wire:model.live="types" value="{{ $t->value }}" data-type="{{ $t->value }}"> {{ $t->label() }}</label>
                @endforeach
            </div>
        </div>
        <label class="check"><input type="checkbox" role="switch" wire:model.live="showRemaining" data-remaining> إظهار المتبقي</label>
    </section>

    @if ($report === null)
        <p class="muted" data-notready>أدخل التاريخ بالشكل الصحيح.</p>
    @elseif ($report['empty'])
        <div class="state"><div class="orn"></div><p class="muted" data-empty>لا توجد حجوزات في هذا اليوم.</p></div>
    @else
        <section class="rpaper">
            <div class="rhead">
                <img src="{{ $logo }}" alt="">
                <div>
                    <b>تقرير التنظيم — {{ AmmanTime::dayLabel($report['date']) }}</b>
                    <div class="small muted">{{ $branchName }} · {{ count($report['cards']) }} حجوزات</div>
                </div>
            </div>
            @foreach ($report['cards'] as $c)
                @include('livewire.reports.partials.day-card', ['c' => $c])
            @endforeach
        </section>

        @if ($sheet)
            <x-doc-page :sheet="$sheet" note="تقرير التنظيم على ورقة A4" />
        @endif
    @endif
</div>
