{{-- SET-08 · استيراد البيانات (US-015-a), as the prototype: the steps, one card per step, «رجوع» / «البدء من جديد» /
     «التالي» below. While the check or the import runs: a progress bar, polling, and the browser asks before the tab closes.
     «رجوع» is data-step-back: data-back belongs to the header's button and leaves the page (dania.js). --}}
@php
    use App\Livewire\Settings\ImportPage as Page;
    use App\Models\ImportJob;
    $running = $job?->running();
    $hasFile = $step === 4 || $running;
@endphp
<div>
    <div class="ph"><h2>استيراد البيانات</h2><div class="bar"><x-list.export :disabled="! $type" /></div></div>

    <ol class="stepper">
        @foreach (Page::STEPS as $i => $name)
            <li @class(['on' => $i + 1 === $step, 'done' => $i + 1 < $step]) @if ($i + 1 === $step) aria-current="step" @endif><span class="num">{{ $i + 1 }}</span>{{ $name }}</li>
        @endforeach
    </ol>

    <section class="card fsec" data-step="{{ $step }}">
        <h3>{{ $step }}. {{ Page::STEPS[$step - 1] }}@if ($kind && $step > 1) — {{ $kind->label() }}@endif</h3>

        @if ($step === 1)
            <div @class(['f', 'bad' => $errors->has('type')])>
                <div class="lbl req" id="type-label">نوع البيانات</div>
                <div class="chips" role="group" aria-labelledby="type-label">
                    @foreach ($kinds as $key => $label)
                        <button type="button" class="chip" data-kind="{{ $key }}" aria-pressed="{{ $type === $key ? 'true' : 'false' }}" wire:click="pick('{{ $key }}')">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="ferr" role="alert">{{ $errors->first('type') }}</div>
            </div>
        @elseif ($step === 2)
            <p>القالب ملف إكسل بأعمدة «{{ $kind->label() }}» وتعليمات في ورقة ثانية.</p>
            <p class="small muted">{{ implode('، ', $kind->columns()) }}</p>
            <a class="btn" href="{{ route('set08template', $type) }}" data-template download><x-icon name="dl" /> تنزيل القالب</a>
        @elseif ($step === 3)
            <div @class(['f', 'bad' => $errors->has('file')]) x-data="{ pick(e) { const f = e.target.files[0]; e.target.value = ''; if (! f) return;
                    if (! /\.xlsx$/i.test(f.name)) return Dania.toast(Dania.msg('E-810'), 'e');
                    if (f.size > {{ App\Support\Imports\Imports::MAX_KB * 1024 }}) return Dania.toast(Dania.msg('E-811'), 'e');
                    $wire.upload('file', f); } }">
                <div class="lbl req">الملف</div>
                <label @class(['btn', 'o', 'disabled' => $running]) for="im-file"><x-icon name="dl" /> رفع الملف</label>
                <input id="im-file" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" hidden data-file
                       x-on:change="pick($event)" @disabled($running) aria-describedby="file-error">
                <div class="hint">ملف xlsx حتى 10 ميغابايت و5000 صف، بأعمدة القالب نفسها.</div>
                <div class="ferr" id="file-error" role="alert">{{ $errors->first('file') }}</div>
            </div>
            <div wire:loading wire:target="file"><div class="prog"><i style="width:30%"></i></div></div>
        @elseif ($step === 4)
            <div class="kpis">
                <div class="kpi"><small>صفوف سليمة</small><b class="num" data-ok>{{ $job->ok_count }}</b></div>
                <div class="kpi"><small>صفوف فيها أخطاء</small><b class="num" data-bad @if ($job->skipped_count) style="color:var(--err)" @endif>{{ $job->skipped_count }}</b></div>
            </div>
            @include('livewire.settings.import-errors')
            <div style="margin-top:12px">
                <button type="button" class="btn" data-import data-save @disabled(! $job->ok_count || $running)
                        x-on:click="Dania.confirm({ code: 'C-807', title: 'استيراد', vars: { 'العدد': {{ $job->ok_count }}, 'الملف': @js($job->file_name) }, then: () => $wire.import() })">استيراد {{ $job->ok_count }} صفاً سليماً</button>
            </div>
        @elseif ($step === 5)
            <div class="banner info" data-done><x-icon name="check" /><span>{{ msg('S-807', ['العدد' => $job->ok_count, 'المتخطى' => $job->skipped_count]) }}</span></div>
            @if ($made->isNotEmpty())
                <div class="scroll" style="max-height:320px;position:relative">
                    <table class="tbl" data-made>
                        <thead><tr><th>رقم الحجز</th><th>العميل</th><th>التاريخ</th></tr></thead>
                        <tbody>
                            @foreach ($made as $b)
                                <tr wire:key="made-{{ $b->id }}"><td><a href="{{ route('bkg07', $b) }}"><bdi>{{ $b->number }}</bdi></a></td><td>{{ $b->customer?->name ?? '—' }}</td><td class="num">{{ $b->event_date ? App\Support\AmmanTime::date($b->event_date) : '—' }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if ($job->ok_count)
                <a class="btn" href="{{ route(App\Support\Navigation::routeName($kind->screen())) }}{{ $type === 'bookings' ? '?quick=up' : '' }}" data-show-list style="margin-top:12px"><x-icon name="list" /> عرض {{ $type === 'bookings' ? 'الحجوزات' : $kind->label() }}</a>
            @endif
            @if ($job->skipped_count)
                <a class="btn sm o" href="{{ route('set08errors', $job) }}" data-errors download><x-icon name="dl" /> تنزيل الأخطاء</a>
            @endif
        @endif

        @if ($running)
            <div wire:poll.1s="poll" x-data="{ init() { window.onbeforeunload = () => true }, destroy() { window.onbeforeunload = null } }" data-progress>
                <div class="prog" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $job->progress }}"><i style="width:{{ max(5, $job->progress) }}%"></i></div>
                <p class="small muted">{{ $job->status === ImportJob::CHECKING ? 'جاري الفحص…' : 'جاري الاستيراد…' }}</p>
            </div>
        @endif
    </section>

    <div class="row" style="gap:8px">
        @if (($step > 1 && $step < 5) || $this->backLeaves())
            <button type="button" class="btn o" data-step-back @disabled($running)
                    x-on:click="@if ($hasFile) Dania.confirm({ code: 'C-001', title: 'رجوع', then: () => $wire.back() }) @else $wire.back() @endif">رجوع</button>
        @endif
        @if ($step > 1)
            <button type="button" class="btn g" data-restart @disabled($running)
                    x-on:click="@if ($hasFile) Dania.confirm({ code: 'C-001', title: 'البدء من جديد', then: () => $wire.restart() }) @else $wire.restart() @endif">البدء من جديد</button>
        @endif
        <span class="grow"></span>
        @if ($step === 1 || $step === 2)
            <button type="button" class="btn" data-next wire:click="next" @disabled(! $type)>التالي</button>
        @endif
    </div>
</div>
