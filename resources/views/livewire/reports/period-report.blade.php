{{-- RPT-03 · تقرير التنظيم لفترة (US-078), as the prototype: the period with its shortcuts, the branch, the staff member
     responsible and the types; then the days and their bookings, «طباعة» and «تصدير إكسل». --}}
<div>
    <div class="ph">
        <a class="btn o" href="{{ route('rpt01') }}" data-back>الرجوع</a>
        <h2>تقرير التنظيم لفترة</h2>
    </div>

    <section class="card" style="margin-bottom:10px">
        <div class="row" style="gap:6px;flex-wrap:wrap;margin-bottom:8px">
            <button type="button" class="chip" wire:click="preset('week')" data-sc="w">هذا الأسبوع</button>
            <button type="button" class="chip" wire:click="preset('month')" data-sc="m">هذا الشهر</button>
            <button type="button" class="chip" wire:click="preset('next')" data-sc="n">الشهر القادم</button>
        </div>
        <div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end">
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
        <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:8px" data-types>
            @foreach ($typeOptions as $t)
                <label class="chip"><input type="checkbox" wire:model.live="types" value="{{ $t->value }}" data-type="{{ $t->value }}"> {{ $t->label() }}</label>
            @endforeach
        </div>
    </section>

    @if ($report === null)
        <p class="muted" data-notready>أدخل الفترة بالشكل الصحيح.</p>
    @else
        <div class="row" style="gap:8px;flex-wrap:wrap;margin:8px 0">
            <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة</button>
            <button type="button" class="btn o" data-export wire:click="export">تصدير إكسل</button>
            <span class="small muted">{{ $report['total'] }} حجوزات</span>
        </div>

        @if ($report['empty'])
            <div class="state"><p class="muted" data-empty>لا توجد حجوزات في هذه الفترة.</p></div>
        @else
            @include('livewire.reports.partials.period-days', ['days' => $report['days']])
        @endif

        @if ($sheet)
            <x-doc-page :sheet="$sheet" note="تقرير التنظيم لفترة على ورقة A4 أفقية" />
        @endif
    @endif
</div>
