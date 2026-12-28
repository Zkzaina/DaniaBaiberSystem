{{-- RPT-03 · تقرير التنظيم لفترة (US-078), as the prototype: the header with «طباعة» and «تصدير إكسل», the filter card (the
     shortcuts, the period, the branch, the staff member responsible, the types), then the report paper: one heading per day
     with its bookings. «طباعة» opens the A4 sheet the PDF is made from. --}}
<div>
    <div class="ph">
        <a class="btn o" href="{{ route('rpt01') }}" data-back>الرجوع</a>
        <h2>تقرير التنظيم لفترة</h2>
        @if ($report !== null)
            <div class="bar">
                <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة</button>
                <button type="button" class="btn o" data-export wire:click="export">تصدير إكسل</button>
            </div>
        @endif
    </div>

    <section class="card rfil" data-filters>
        <div class="row" style="gap:6px;flex-wrap:wrap;margin-bottom:8px">
            <button type="button" class="chip" wire:click="preset('week')" data-sc="w">هذا الأسبوع</button>
            <button type="button" class="chip" wire:click="preset('month')" data-sc="m">هذا الشهر</button>
            <button type="button" class="chip" wire:click="preset('next')" data-sc="n">الشهر القادم</button>
        </div>
        <div class="g2">
            <x-date name="from" label="من" required wire:model.live="from" />
            <x-date name="to" label="إلى" required wire:model.live="to" />
            <x-field name="branch" label="الفرع">
                <select id="branch" class="sel" wire:model.live="branch" data-branch>
                    <option value="">الكل</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field name="follower" label="الموظفة المسؤولة">
                <select id="follower" class="sel" wire:model.live="follower" data-follower>
                    <option value="">الكل</option>
                    @foreach ($followers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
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
    </section>

    @if ($report === null)
        <p class="muted" data-notready>أدخل الفترة بالشكل الصحيح.</p>
    @else
        <section class="rpaper">
            <div class="rhead">
                <img src="{{ $logo }}" alt="">
                <div>
                    <b>تقرير التنظيم — {{ $periodLabel }}</b>
                    <div class="small muted">{{ $branchName }} · {{ $report['total'] }} حجوزات</div>
                </div>
            </div>

            @if ($report['empty'])
                <div class="state"><div class="orn"></div><p class="muted" data-empty>لا توجد حجوزات في هذه الفترة.</p></div>
            @else
                @include('livewire.reports.partials.period-days', ['days' => $report['days']])
            @endif
        </section>

        @if ($sheet)
            <x-doc-page :sheet="$sheet" note="تقرير التنظيم لفترة على ورقة A4 أفقية" />
        @endif
    @endif
</div>
