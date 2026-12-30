{{-- CUS-01 · العملاء (US-020), as the prototype: a table on a computer, cards on a phone. --}}
@php
    use App\Support\AmmanTime;
    use App\Support\Phone;
    use Carbon\CarbonImmutable;
    $list = $this->listView();
    $last = fn ($c) => $c->last_booking_at ? AmmanTime::date(CarbonImmutable::parse($c->last_booking_at, AmmanTime::ZONE)) : null;
@endphp
<div>
    <div class="ph">
        <h2>العملاء</h2>
        <div class="bar">
            <button type="button" class="btn" x-data x-on:click="Livewire.dispatch('open-customer-form', {})" data-new><x-icon name="plus" /> عميل</button>
            <x-list.export />
            <x-list.import kind="customers" />
        </div>
    </div>

    <x-list :list="$list" placeholder="الاسم أو الرقم أو رقم واتساب" empty-title="لا يوجد عملاء بعد.">
        <x-slot:empty>
            <button type="button" class="btn" x-data x-on:click="Livewire.dispatch('open-customer-form', {})"><x-icon name="plus" /> عميل</button>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="phone" label="الرقم" />
                        <x-list.th :list="$list" key="area" label="المنطقة" />
                        <x-list.th :list="$list" key="source" label="المصدر" />
                        <x-list.th :list="$list" key="bookings_count" label="عدد الحجوزات" sortable />
                        <x-list.th :list="$list" key="bookings_sum_fils" label="مجموع الحجوزات" sortable />
                        <x-list.th :list="$list" key="credit_fils" label="الرصيد الدائن" sortable />
                        <x-list.th :list="$list" key="last_booking_at" label="آخر حجز" sortable />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $c)
                        <tr data-row="{{ $c->id }}" wire:key="r{{ $c->id }}" class="clk" x-data x-on:click="location.href = @js(route('cus03', $c->id))">
                            <td><b>{{ $c->displayName() }}</b>@if ($c->is_demo)<x-demo-tag />@endif</td>
                            <td class="num">@if ($c->phone)<span dir="ltr">{{ Phone::format($c->phone) }}</span>@else<span class="muted">—</span>@endif</td>
                            <td>{{ $c->area ?: '—' }}</td>
                            <td>{{ $c->source?->label() ?? '—' }}</td>
                            <td class="num">{{ $c->bookings_count }}</td>
                            <td class="num">{{ money((int) $c->bookings_sum_fils) }}</td>
                            <td class="num">@if ($c->credit_fils > 0)<b class="ok-t">{{ money((int) $c->credit_fils) }}</b>@else<span class="muted">{{ money(0) }}</span>@endif</td>
                            <td class="num">{{ $last($c) ?? '—' }}</td>
                            <td class="acts" x-on:click.stop>@include('livewire.customers.customers-menu', ['c' => $c])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $c)
                <article class="card bcard clk" data-card="{{ $c->id }}" wire:key="c{{ $c->id }}" x-data x-on:click="location.href = @js(route('cus03', $c->id))">
                    <div class="row" style="padding-inline-end:40px"><b>{{ $c->displayName() }}</b><span class="grow"></span>
                        @if ($c->credit_fils > 0)<span class="bd st-ok">رصيد {{ money((int) $c->credit_fils) }}</span>@endif</div>
                    <div class="small muted"><span class="num" dir="ltr">{{ $c->phone ? Phone::format($c->phone) : 'بدون رقم' }}</span> · {{ $c->area ?: '—' }} · {{ $c->source?->label() ?? '—' }}</div>
                    <div class="small">{{ $c->bookings_count }} حجوزات · {{ money((int) $c->bookings_sum_fils) }}@if ($last($c)) · آخر حجز {{ $last($c) }}@endif</div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.customers.customers-menu', ['c' => $c])</div>
                </article>
            @endforeach
        </div>
    </x-list>

    <livewire:customers.customer-form />
</div>
