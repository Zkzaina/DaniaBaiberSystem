{{-- CAL-01 · «التقويم» (US-064), as the prototype: the month with the arrows and «اليوم», the filters (not for WH),
     the grid with the week from Saturday, and CAL-02 «لوحة اليوم» when a day is tapped. Swiping the grid changes the month
     (manual QA on a phone). Each cell carries data-day, data-count and data-red for the tests. --}}
<div class="cal-page">
    <div class="cal-head">
        <div class="cal-nav">
            <button type="button" class="ib" wire:click="prev" data-prev aria-label="الشهر السابق"><x-icon name="back" /></button>
            <h2 class="cal-title" data-title>{{ $title }}</h2>
            <button type="button" class="ib" wire:click="next" data-next aria-label="الشهر التالي"><span class="cal-flip"><x-icon name="back" /></span></button>
        </div>
        <button type="button" class="btn o" wire:click="today" data-today @disabled($isCurrent)>اليوم</button>
    </div>

    @unless ($isWarehouse)
        <div class="cal-filters">
            <div class="cal-seg" role="group" aria-label="حجوزاتي أو الكل">
                <button type="button" class="{{ $mine ? 'on' : '' }}" wire:click="$set('mine', true)"
                        aria-pressed="{{ $mine ? 'true' : 'false' }}" data-mine>حجوزاتي فقط</button>
                <button type="button" class="{{ $mine ? '' : 'on' }}" wire:click="$set('mine', false)"
                        aria-pressed="{{ $mine ? 'false' : 'true' }}" data-all>الكل</button>
            </div>
            <label class="cal-pick"><span class="sr-only">الفرع</span>
                <select class="in" wire:model.live="branch" data-filter-branch>
                    <option value="">كل الفروع</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="cal-pick"><span class="sr-only">نوع المناسبة</span>
                <select class="in" wire:model.live="eventType" data-filter-event-type>
                    <option value="">كل أنواع المناسبات</option>
                    @foreach ($eventTypes as $e)
                        <option value="{{ $e->id }}">{{ $e->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="cal-pick"><span class="sr-only">نوع الحجز</span>
                <select class="in" wire:model.live="type" data-filter-type>
                    <option value="">كل أنواع الحجوزات</option>
                    @foreach ($types as $t)
                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    @endunless

    @if ($error)
        <div class="card cal-error" data-error>
            <p>{{ msg('E-900') }}</p>
            <button type="button" class="btn o" wire:click="$refresh" data-retry>إعادة المحاولة</button>
        </div>
    @else
        <div class="cal-grid" data-grid
             x-data="{ sx: null }"
             x-on:touchstart.passive="sx = $event.touches[0].clientX"
             x-on:touchend.passive="if (sx !== null) { const dx = $event.changedTouches[0].clientX - sx; sx = null; if (Math.abs(dx) > 60) { dx < 0 ? $wire.next() : $wire.prev() } }">
            @foreach ($weekdays as $w)
                <div class="cal-wk">{{ $w }}</div>
            @endforeach

            @foreach ($cells as $c)
                @if (! $c['in'])
                    {{-- the days of the other months are blank, as the prototype draws them --}}
                    <span class="cal-blank" aria-hidden="true"></span>
                @else
                    <button type="button"
                            class="cal-cell{{ $c['today'] ? ' today' : '' }}{{ $c['selected'] ? ' sel' : '' }}"
                            data-day="{{ $c['key'] }}" data-count="{{ $c['count'] }}" data-red="{{ $c['red'] ? 1 : 0 }}"
                            wire:click="openDay('{{ $c['key'] }}')"
                            aria-label="{{ $c['date']->day }}: {{ $c['count'] }} {{ $isWarehouse ? 'مهام' : 'حجوزات' }}{{ $c['red'] ? '، بدون فري لانسر' : '' }}">
                        <span class="cal-num">{{ $c['date']->day }}</span>
                        @if ($c['count'] > 0)
                            <span class="cal-count">{{ $c['count'] }}</span>
                        @endif
                        @if ($c['types'])
                            <span class="cal-dots" aria-hidden="true">
                                @foreach ($c['types'] as $t)
                                    <i class="cal-dot cal-dot-{{ $t }}"></i>
                                @endforeach
                            </span>
                        @endif
                        @if ($c['red'])
                            <span class="cal-red" aria-hidden="true"></span>
                        @endif
                    </button>
                @endif
            @endforeach
        </div>

        @if ($total === 0)
            <p class="cal-empty muted" data-empty>لا توجد حجوزات في هذا الشهر.</p>
        @endif

        {{-- the legend under the grid, as the prototype: the booking types (or the warehouse tasks) and the red dot --}}
        <div class="cal-legend" data-legend>
            @if ($isWarehouse)
                <span><i class="cal-dot cal-dot-prep"></i>تجهيز</span>
                <span><i class="cal-dot cal-dot-return"></i>إرجاع</span>
            @else
                @foreach ($types as $t)
                    <span><i class="cal-dot cal-dot-{{ $t->value }}"></i>{{ $t->label() }}</span>
                @endforeach
                <span><i class="cal-red-dot"></i>بدون فري لانسر</span>
            @endif
        </div>
    @endif

    @if ($panel)
        <div class="cal-back" wire:click="closeDay" aria-hidden="true"></div>
        <aside class="cal-sheet" role="dialog" aria-modal="true" aria-label="{{ \App\Support\AmmanTime::dayLabel($panel['day']) }}" data-sheet>
            <div class="cal-sheet-head">
                <h3>{{ \App\Support\AmmanTime::dayLabel($panel['day']) }}</h3>
                <button type="button" class="btn o" wire:click="closeDay" aria-label="إغلاق" data-close>×</button>
            </div>

            <div class="cal-sheet-body">
                @if ($isWarehouse)
                    @forelse ($panel['tasks'] as $t)
                        <a class="card cal-task" href="{{ $t['url'] }}" data-task>
                            <b>{{ $t['label'] }}</b>
                            <span class="small">الموعد: <span class="num">{{ $t['time'] }}</span></span>
                            <span class="small">عدد الأغراض: <span class="num">{{ $t['items'] }}</span></span>
                            <span class="small muted">الحالة: {{ $t['status'] }}</span>
                        </a>
                    @empty
                        <p class="muted" data-empty-day>لا توجد مهام في هذا اليوم.</p>
                    @endforelse
                @else
                    @forelse ($panel['bookings'] as $b)
                        <x-booking-card :b="$b" />
                    @empty
                        <p class="muted" data-empty-day>لا توجد حجوزات في هذا اليوم.</p>
                    @endforelse
                @endif
            </div>

            @unless ($isWarehouse)
                <div class="cal-sheet-actions">
                    <a class="btn" href="{{ route('bkg02', ['date' => $panel['key']]) }}" data-add>+ حجز في هذا اليوم</a>
                    @if ($panel['canOrg'])
                        <a class="btn o" href="{{ route('org02', ['date' => $panel['key']]) }}" data-org>إصدار التنظيمات</a>
                    @else
                        <span class="btn o" aria-disabled="true" data-org-off>إصدار التنظيمات</span>
                    @endif
                </div>
            @endunless
        </aside>
    @endif
</div>
