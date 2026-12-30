{{-- SUP-04 · المشتريات (US-033), as the prototype: a table on a computer, cards on a phone. --}}
@php
    use App\Support\AmmanTime;
    $list = $this->listView();
@endphp
<div>
    <div class="ph">
        <h2>المشتريات</h2>
        <div class="bar">
            <a class="btn" href="{{ route('sup05.new') }}" data-new><x-icon name="plus" /> أمر شراء</a>
            <x-list.export />
            <x-list.import kind="purchases" />
        </div>
    </div>

    <x-list :list="$list" placeholder="رقم الأمر أو المورد أو اسم المنتج" empty-title="لا توجد أوامر شراء بعد.">
        <x-slot:empty>
            <a class="btn" href="{{ route('sup05.new') }}"><x-icon name="plus" /> أمر شراء</a>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="number" label="الرقم" sortable />
                        <x-list.th :list="$list" key="order_date" label="التاريخ" sortable />
                        <x-list.th :list="$list" key="supplier_name" label="المورد" sortable />
                        <x-list.th :list="$list" key="lines_count" label="عدد الأصناف" />
                        <x-list.th :list="$list" key="total_fils" label="الإجمالي" sortable />
                        <x-list.th :list="$list" key="expected_date" label="التاريخ المتوقع" sortable />
                        <x-list.th :list="$list" key="status" label="حالة الاستلام" />
                        <x-list.th :list="$list" key="pay_key" label="حالة الدفع" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $p)
                        @php [, $payLabel, $payClass] = $p->payState(); @endphp
                        <tr data-row="{{ $p->id }}" wire:key="r{{ $p->id }}" class="clk" x-data x-on:click="location.href = @js(route('sup05', $p->id))">
                            <td><b class="num" dir="ltr">{{ $p->number }}</b></td>
                            <td class="num">{{ AmmanTime::date($p->order_date) }}</td>
                            <td>{{ $p->supplier_name }}</td>
                            <td class="num">{{ $p->lines_count }}</td>
                            <td class="num">{{ money((int) $p->total_fils) }}</td>
                            <td><span class="num">{{ AmmanTime::date($p->expected_date) }}</span>@if ($p->isLate()) <span class="bd tg-late" data-late>متأخرة</span>@endif</td>
                            <td><span class="bd {{ $p->status->badge() }}">{{ $p->status->label() }}</span></td>
                            <td><span class="bd {{ $payClass }}">{{ $payLabel }}</span></td>
                            <td class="acts" x-on:click.stop>@includeWhen($p->isAwaiting(), 'livewire.purchases.purchases-menu', ['p' => $p])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $p)
                @php [, $payLabel, $payClass] = $p->payState(); @endphp
                <article class="card bcard clk" data-card="{{ $p->id }}" wire:key="c{{ $p->id }}" x-data x-on:click="location.href = @js(route('sup05', $p->id))">
                    <div class="row" style="padding-inline-end:40px"><b class="num" dir="ltr">{{ $p->number }}</b><span class="grow"></span><span class="bd {{ $p->status->badge() }}">{{ $p->status->label() }}</span></div>
                    <div class="small">{{ $p->supplier_name }} · {{ $p->lines_count }} أصناف · <b class="num">{{ money((int) $p->total_fils) }}</b></div>
                    <div class="small muted"><span class="num">{{ AmmanTime::date($p->order_date) }}</span> · المتوقع <span class="num">{{ AmmanTime::date($p->expected_date) }}</span> @if ($p->isLate())<span class="bd tg-late">متأخرة</span>@endif <span class="bd {{ $payClass }}">{{ $payLabel }}</span></div>
                    @if ($p->isAwaiting())
                        <div class="card-acts" x-on:click.stop>@include('livewire.purchases.purchases-menu', ['p' => $p])</div>
                    @endif
                </article>
            @endforeach
        </div>
    </x-list>
</div>
