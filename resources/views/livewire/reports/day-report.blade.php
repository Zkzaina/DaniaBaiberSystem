{{-- RPT-02 · تقرير التنظيم اليومي (US-077), as the prototype: the day, the branch and the types, the switch «إظهار المتبقي», then the
     A4 sheet with «طباعة» and «تنزيل PDF». The sheet is the page the PDF is made from (App\Support\Reports\DayReport). --}}
<div>
    <div class="ph">
        <a class="btn o" href="{{ route('rpt01') }}" data-back>الرجوع</a>
        <h2>تقرير التنظيم اليومي</h2>
    </div>

    <div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end;margin-bottom:8px">
        <button type="button" class="ib" wire:click="shift(-1)" aria-label="اليوم السابق" data-day="-1" style="transform:scaleX(1)"><x-icon name="back" /></button>
        <x-date name="date" label="التاريخ" required wire:model.live="date" />
        <button type="button" class="ib" wire:click="shift(1)" aria-label="اليوم التالي" data-day="1" style="transform:scaleX(-1)"><x-icon name="back" /></button>
        <x-field name="branch" label="الفرع">
            <select id="branch" class="sel" wire:model.live="branch" data-branch>
                <option value="">الكل</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
        </x-field>
    </div>

    <div class="row" style="gap:8px;flex-wrap:wrap;margin-bottom:8px" data-types>
        @foreach ($typeOptions as $t)
            <label class="chip"><input type="checkbox" wire:model.live="types" value="{{ $t->value }}" data-type="{{ $t->value }}"> {{ $t->label() }}</label>
        @endforeach
    </div>

    <label class="check" style="margin-bottom:10px"><input type="checkbox" role="switch" wire:model.live="showRemaining" data-remaining> إظهار المتبقي</label>

    @if ($report === null)
        <p class="muted" data-notready>أدخل التاريخ بالشكل الصحيح.</p>
    @elseif ($report['empty'])
        <div class="state"><p class="muted" data-empty>لا توجد حجوزات في هذا اليوم.</p></div>
    @else
        <x-doc-page :sheet="$sheet" note="تقرير التنظيم على ورقة A4" />
    @endif
</div>
