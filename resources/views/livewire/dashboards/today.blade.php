{{-- DSH-02 · «يومي» (US-063), as the prototype: the greeting and «تقرير اليوم», «تحتاج متابعة» (gone when empty, the
     first 4 lines and «عرض الكل»), the tabs with «حجوزاتي / الكل», the booking cards, and «إنجازي هذا الشهر» for EM. --}}
@php
    use App\Livewire\Bookings\BookingsPage;
    use App\Livewire\Dashboards\TodayPage;
    use App\Support\AmmanTime;
    $first = 4;
@endphp
<div>
    <div class="greet">
        <div class="grow">
            <h2 data-greeting>{{ $greeting }}</h2>
            <div class="muted" data-summary>{{ $todayCount }} حجوزات اليوم · {{ count($followUps) }} تحتاج متابعة</div>
        </div>
        <a class="btn o" data-report href="{{ $reportUrl }}"><x-icon name="doc" /> تقرير اليوم</a>
    </div>

    @if ($followUps)
        <section class="card fol" aria-labelledby="fol-title" x-data="{ all: false }" data-follow>
            <b class="small" id="fol-title">تحتاج متابعة</b>
            @foreach ($followUps as $i => $f)
                <a href="{{ route('bkg07', ['booking' => $f['booking']->id, 'tab' => $f['tab']]) }}" wire:key="f{{ $f['booking']->id }}"
                   data-fo="{{ $f['booking']->id }}" @if ($i >= $first) x-show="all" x-cloak @endif>
                    <x-icon :name="$f['icon']" />
                    <span class="grow">{{ BookingsPage::customerName($f['booking']) }}
                        <span class="small muted num">{{ $f['booking']->number }} · {{ AmmanTime::date($f['booking']->list_at) }}</span></span>
                    <span class="small why">{{ $f['text'] }}</span>
                </a>
            @endforeach
            @if (count($followUps) > $first)
                <button type="button" class="btn sm g" x-show="! all" x-on:click="all = true" data-fox>عرض الكل ({{ count($followUps) }})</button>
            @endif
        </section>
    @endif

    <div class="row dtabs">
        <div class="tabs grow" role="tablist" aria-label="الفترة">
            @foreach (TodayPage::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="show(@js($key))" data-tab="{{ $key }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="seg" role="group" aria-label="الحجوزات المعروضة">
            <button type="button" aria-pressed="{{ $mine ? 'true' : 'false' }}" wire:click="showMine(true)" data-mine="1">حجوزاتي</button>
            <button type="button" aria-pressed="{{ $mine ? 'false' : 'true' }}" wire:click="showMine(false)" data-mine="0">الكل</button>
        </div>
    </div>

    <x-skeleton rows="3" height="150" wire:loading.block wire:target="show, showMine" />
    <div role="tabpanel" wire:loading.remove wire:target="show, showMine" data-list>
        @if ($bookings->isEmpty())
            <x-state kind="empty" :text="TodayPage::NOTHING[$tab]">
                <a class="btn" href="{{ route('bkg02') }}" data-new><x-icon name="plus" /> حجز جديد</a>
            </x-state>
        @else
            <div class="bkl">
                @foreach ($bookings as $b)
                    <x-booking-card :b="$b" wire:key="b{{ $b->id }}" />
                @endforeach
            </div>
        @endif
    </div>

    {{-- her own figures only (A-11); US-081 adds «العمولة حتى اليوم» as the third figure --}}
    @if ($month)
        <a class="card mine" href="{{ route('com01') }}" data-month>
            <b class="h">إنجازي هذا الشهر</b>
            <span><b class="num" data-fig="count">{{ $month['count'] }}</b><span class="small muted">حجوزات</span></span>
            <span><b class="num" data-fig="sales">{{ money($month['sales_fils']) }}</b><span class="small muted">مبيعات</span></span>
            <span><b class="num" data-fig="earned">{{ money($month['earned_fils']) }}</b><span class="small muted">العمولة حتى اليوم</span></span>
        </a>
    @endif
</div>
