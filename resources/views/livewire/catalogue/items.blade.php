{{-- INV-01 · الأغراض (US-026), as the prototype's shared catalogue list: a table on a computer, cards on a phone. --}}
@php
    $list = $this->listView();
    $branches = $this->priceBranches();
    $warning = $this->priceWarning();
@endphp
<div>
    <div class="ph">
        <h2>الأغراض</h2>
        <div class="bar">
            <a class="btn" href="{{ route('inv02.new') }}" data-new><x-icon name="plus" /> غرض</a>
            <x-list.export />
            <x-list.import kind="items" />
        </div>
    </div>

    @if ($warning)
        <div class="banner w" role="status" data-w802><x-icon name="alert" /><span>{{ $warning }}</span></div>
    @endif

    <x-list :list="$list" placeholder="الاسم بالعربية أو الإنجليزية" empty-title="لا توجد أغراض بعد.">
        <x-slot:empty>
            <a class="btn" href="{{ route('inv02.new') }}"><x-icon name="plus" /> غرض</a>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="location" label="الموقع" />
                        <x-list.th :list="$list" key="quantity" label="الكمية الكلية" sortable />
                        <x-list.th :list="$list" key="is_rentable" label="يُؤجَّر" />
                        @foreach ($branches as $b)
                            <x-list.th :list="$list" :key="'price_'.$b->id" :label="'سعر '.$b->name" sortable />
                        @endforeach
                        <x-list.th :list="$list" key="is_active" label="الحالة" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $i)
                        <tr data-row="{{ $i->id }}" wire:key="r{{ $i->id }}" @class(['clk', 'dim' => ! $i->is_active]) x-data x-on:click="location.href = @js(route('inv02', $i->id))">
                            <td>@include('livewire.catalogue.partials.thumb', ['row' => $i])</td>
                            <td><b>{{ $i->name }}</b>@if ($i->is_demo)<x-demo-tag />@endif@if ($i->name_en)<div class="small muted" dir="ltr" style="text-align:right">{{ $i->name_en }}</div>@endif</td>
                            <td>{{ $i->location?->name }}</td>
                            <td class="num">{{ $i->quantity }}</td>
                            <td>{{ $i->is_rentable ? 'نعم' : 'لا' }}</td>
                            @foreach ($branches as $b)
                                <td class="num">{{ money((int) $i->{'price_'.$b->id}) }}</td>
                            @endforeach
                            <td>@if ($i->is_active)<span class="bd st-ok">نشط</span>@else<span class="bd st-draft">معطّل</span>@endif</td>
                            <td class="acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $i])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $i)
                <article @class(['card bcard clk', 'dim' => ! $i->is_active]) data-card="{{ $i->id }}" wire:key="c{{ $i->id }}" x-data x-on:click="location.href = @js(route('inv02', $i->id))">
                    <div class="row" style="padding-inline-end:40px;gap:10px">
                        @include('livewire.catalogue.partials.thumb', ['row' => $i, 'big' => true])
                        <span class="grow"><b>{{ $i->name }}</b>@if ($i->is_demo)<x-demo-tag />@endif<br>
                            <span class="small muted">{{ $i->location?->name }} · الكمية {{ $i->quantity }}</span><br>
                            <span class="small num">{{ $branches->map(fn ($b) => str_replace('فرع ', '', $b->name).' '.money((int) $i->{'price_'.$b->id}))->implode(' · ') }}</span></span>
                        @unless ($i->is_active)<span class="bd st-draft">معطّل</span>@endunless
                    </div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $i])</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
