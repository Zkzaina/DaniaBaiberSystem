{{-- REV-01 · التقييمات (US-070): indicators, the list on a computer (table) and on a phone (cards), and REV-02 as a window. --}}
@php
    use App\Support\AmmanTime;
    use App\Support\ReviewIndicators;
    $list = $this->listView();
    $s = $this->summary();
@endphp
<div>
    <div class="ph">
        <h2>التقييمات</h2>
        <div class="bar">
            <x-list.export />
        </div>
    </div>

    <section class="card rvs" aria-label="مؤشرات التقييمات" data-summary>
        <div class="rvs-main">
            <div>
                <span class="small muted">متوسط التقييم</span>
                <b class="num" data-average>{{ $s['average'] ?? '—' }}</b>
                @if ($s['average'] !== null)
                    <span class="rvs-stars" aria-hidden="true" data-stars>{{ ReviewIndicators::stars((int) round((float) $s['average'])) }}</span>
                @endif
            </div>
            <div>
                <span class="small muted">عدد التقييمات</span>
                <b class="num" data-count>{{ $s['count'] }}</b>
            </div>
            <div>
                <span class="small muted">نسبة من قيّم</span>
                <b class="num" data-rate>{{ $s['rate'] !== null ? $s['rate'].'%' : '—' }}</b>
            </div>
        </div>

        <div class="rvs-dist" data-distribution>
            @foreach ([5, 4, 3, 2, 1] as $star)
                @php($d = $s['distribution'][$star])
                <button type="button" class="rvs-row" wire:click="filterStars({{ $star }})" @disabled($d['count'] === 0)
                        data-star="{{ $star }}" aria-label="{{ $star }} من 5 نجوم: {{ $d['count'] }} تقييم، {{ $d['pct'] }}%">
                    <span>{{ $star }} {{ $star === 1 ? 'نجمة' : 'نجوم' }}</span>
                    <span class="rvs-bar" aria-hidden="true"><span style="width: {{ $d['pct'] }}%"></span></span>
                    <span class="num" data-star-count>{{ $d['count'] }} · {{ $d['pct'] }}%</span>
                </button>
            @endforeach
        </div>
    </section>

    <x-list :list="$list" placeholder="الاسم، الرقم، رقم الحجز، الملاحظات" empty-title="لا توجد تقييمات بعد.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="date" label="التاريخ" sortable />
                        <th>اسم العميل</th>
                        <x-list.th :list="$list" key="stars" label="النجوم" sortable />
                        <th>نوع المناسبة</th>
                        <th>رقم الحجز</th>
                        <th>الفرع</th>
                        <th>الموظفة المسؤولة</th>
                        <th>مقتطف الملاحظات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $r)
                        <tr data-row="{{ $r->id }}" wire:key="r{{ $r->id }}">
                            <td class="num">{{ AmmanTime::dateTime($r->submitted_at) }}</td>
                            <td><button type="button" class="rvs-name" wire:click="show({{ $r->id }})" data-open>{{ $r->name ?: '—' }}</button></td>
                            <td><span class="rvs-stars" aria-hidden="true">{{ ReviewIndicators::stars($r->stars) }}</span> <span class="num">{{ $r->stars }} من 5</span></td>
                            <td>{{ $r->eventType?->name ?? '—' }}</td>
                            <td class="num" dir="ltr">{{ $r->booking?->number ?? '—' }}</td>
                            <td>{{ $r->booking?->branch?->name ?? '—' }}</td>
                            <td>{{ $r->booking?->responsible?->name ?? '—' }}</td>
                            <td class="wrap small">{{ $r->comment ? \Illuminate\Support\Str::limit($r->comment, 80) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="only-mob">
            @foreach ($this->listCards as $r)
                <article class="card bcard" data-card="{{ $r->id }}" wire:key="c{{ $r->id }}">
                    <div class="row" style="flex-wrap:wrap">
                        <button type="button" class="rvs-name" wire:click="show({{ $r->id }})" data-open>{{ $r->name ?: '—' }}</button>
                        <span class="grow"></span>
                        <span class="rvs-stars" aria-hidden="true">{{ ReviewIndicators::stars($r->stars) }}</span>
                        <span class="num">{{ $r->stars }} من 5</span>
                    </div>
                    <div class="small">{{ AmmanTime::dateTime($r->submitted_at) }} · <span class="num" dir="ltr">{{ $r->booking?->number ?? '—' }}</span></div>
                    <div class="small muted">{{ $r->eventType?->name ?? '—' }} · {{ $r->booking?->branch?->name ?? '—' }} · {{ $r->booking?->responsible?->name ?? '—' }}</div>
                    @if ($r->comment)<div class="small">{{ \Illuminate\Support\Str::limit($r->comment, 80) }}</div>@endif
                </article>
            @endforeach
        </div>
    </x-list>

    @php($current = $this->current())
    @if ($current)
        @include('livewire.reviews.window', ['r' => $current])
    @endif
</div>
