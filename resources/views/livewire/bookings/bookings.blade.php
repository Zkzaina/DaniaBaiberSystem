{{-- BKG-01 · الحجوزات (US-049), as the prototype: buttons, quick chips, search and filters, a table on a computer, cards on a phone. --}}
@php
    use App\Livewire\Bookings\BookingsPage;
    use App\Support\BookingBalance;
    use App\Support\Navigation;
    $list = $this->listView();
    [$sortKey] = $list['sort'];
    $tags = fn ($b) => $this->tags($b);
@endphp
<div>
    <div class="ph">
        <h2>الحجوزات</h2>
        <div class="bar">
            <a class="btn" href="{{ route(Navigation::routeName('BKG-02')) }}" data-new><x-icon name="plus" /> حجز جديد</a>
            <a class="btn o" href="{{ route(Navigation::routeName('ORG-02')) }}" data-org><x-icon name="doc" /> إصدار التنظيمات</a>
            <x-list.export />
            <x-list.import kind="bookings" />
        </div>
    </div>

    <div class="chips qchips" role="group" aria-label="عرض الحجوزات">
        @foreach (BookingsPage::QUICK as $key => $label)
            <button type="button" class="chip" wire:click="setQuick(@js($key))" aria-pressed="{{ $quick === $key ? 'true' : 'false' }}" data-quick="{{ $key }}">{{ $label }}</button>
        @endforeach
        <span class="grow"></span>
        <span class="rbtns">
            <a class="btn sm o" href="{{ $this->dayReportUrl() }}" data-r2><x-icon name="doc" /> تقرير اليوم</a>
            <a class="btn sm o" href="{{ $this->periodReportUrl() }}" data-r3><x-icon name="cal" /> تقرير لفترة</a>
        </span>
    </div>

    <x-list :list="$list" placeholder="رقم الحجز، اسم العميل أو رقمه، المكان" empty-title="لا توجد حجوزات بعد.">
        <x-slot:empty>
            <a class="btn" href="{{ route(Navigation::routeName('BKG-02')) }}"><x-icon name="plus" /> حجز جديد</a>
        </x-slot:empty>

        <div class="row bsort">
            <span class="grow"></span>
            <select class="sel" aria-label="ترتيب حسب" x-data x-on:change="$wire.sortPick($event.target.value)" data-sortsel>
                @foreach (['date' => 'التاريخ', 'number' => 'رقم الحجز', 'final_price_fils' => 'السعر النهائي', 'remaining_fils' => 'المتبقي', 'created_at' => 'تاريخ الإنشاء'] as $key => $label)
                    <option value="{{ $key }}" @selected($sortKey === $key)>ترتيب: {{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="number" label="رقم الحجز" sortable />
                        <th>النوع</th>
                        <th>نوع المناسبة</th>
                        <x-list.th :list="$list" key="date" label="التاريخ والوقت" sortable />
                        <th>العميل</th>
                        <th>الفرع</th>
                        <th>المكان</th>
                        <th>الحالة</th>
                        <th>الوسوم</th>
                        <th>المسؤولة</th>
                        <x-list.th :list="$list" key="final_price_fils" label="السعر النهائي" sortable />
                        <x-list.th :list="$list" key="remaining_fils" label="المتبقي" sortable />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $b)
                        <tr data-row="{{ $b->id }}" wire:key="r{{ $b->id }}" class="clk" x-data x-on:click="location.href = @js(route('bkg07', $b->id))">
                            <td class="num" dir="ltr" style="text-align:right"><b>{{ $b->number }}</b>@if ($b->is_demo)<x-demo-tag />@endif</td>
                            <td>@include('livewire.bookings.partials.type-tag', ['b' => $b])</td>
                            <td>{{ $b->eventType?->name ?? '—' }}</td>
                            <td class="num">@foreach (BookingsPage::whenLines($b) as $line){{ $line }}@unless ($loop->last)<br>@endunless @endforeach</td>
                            <td>{{ BookingsPage::customerName($b) }}</td>
                            <td>{{ $b->branch?->name ?? '—' }}</td>
                            <td class="wrap">{{ $b->venue ?: '—' }}</td>
                            <td><x-badge :status="$b->status->value" /></td>
                            <td data-tags>@foreach ($tags($b) as $t)<x-badge group="tag" :status="$t" /> @endforeach</td>
                            <td>{{ $b->responsible?->name ?? '—' }}</td>
                            <td class="num">{{ money((int) $b->final_price_fils) }}</td>
                            {{-- a cancelled booking owes nothing: «—» (BookingBalance::remainingText) --}}
                            <td><span class="num {{ BookingsPage::remainingIsLate($b) ? 'red' : '' }}" data-remaining>{{ BookingBalance::remainingText($b) }}</span></td>
                            <td class="acts" x-on:click.stop>@include('livewire.bookings.partials.row-menu', ['b' => $b])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="only-mob">
            @foreach ($this->listCards as $b)
                <article class="card bcard clk" data-card="{{ $b->id }}" wire:key="c{{ $b->id }}" tabindex="0"
                         x-data x-on:click="location.href = @js(route('bkg07', $b->id))" x-on:keydown.enter.self="location.href = @js(route('bkg07', $b->id))">
                    <div class="row" style="padding-inline-end:40px;flex-wrap:wrap">
                        <b class="num" dir="ltr">{{ $b->number }}</b>@if ($b->is_demo)<x-demo-tag />@endif@include('livewire.bookings.partials.type-tag', ['b' => $b])
                        @if ($b->eventType)<span class="muted">· {{ $b->eventType->name }}</span>@endif
                    </div>
                    <div class="num"><b>{{ BookingsPage::when($b) }}</b></div>
                    <div><b>{{ BookingsPage::customerName($b) }}</b> <span class="muted">· {{ $b->branch?->name }}@if ($b->venue) · {{ $b->venue }}@endif</span></div>
                    <div class="row" style="flex-wrap:wrap;gap:6px"><x-badge :status="$b->status->value" /> @foreach ($tags($b) as $t)<x-badge group="tag" :status="$t" /> @endforeach</div>
                    <div class="row small" style="flex-wrap:wrap">
                        <span class="grow muted">المسؤولة: {{ $b->responsible?->name ?? '—' }}</span>
                        <span>السعر <b class="num">{{ money((int) $b->final_price_fils) }}</b></span>
                        @if (BookingBalance::showsRemaining($b))
                            <span data-card-remaining>المتبقي <span class="num {{ BookingsPage::remainingIsLate($b) ? 'red' : '' }}">{{ money((int) $b->remaining_fils) }}</span></span>
                        @endif
                    </div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.bookings.partials.row-menu', ['b' => $b])</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
