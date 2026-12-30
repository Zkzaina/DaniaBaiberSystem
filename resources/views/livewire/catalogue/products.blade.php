{{-- INV-03 · المنتجات (US-027), as the prototype's shared catalogue list: a table on a computer, cards on a phone. --}}
@php
    $list = $this->listView();
    $branches = $this->priceBranches();
    $warning = $this->priceWarning();
    $purchase = fn ($p) => $p->is_active ? route('sup05.new', ['product' => $p->id]) : null;
@endphp
<div>
    <div class="ph">
        <h2>المنتجات</h2>
        <div class="bar">
            <a class="btn" href="{{ route('inv04.new') }}" data-new><x-icon name="plus" /> منتج</a>
            <x-list.export />
            <x-list.import kind="products" />
        </div>
    </div>

    @if ($warning)
        <div class="banner w" role="status" data-w802><x-icon name="alert" /><span>{{ $warning }}</span></div>
    @endif

    <x-list :list="$list" placeholder="الاسم بالعربية أو الإنجليزية" empty-title="لا توجد منتجات بعد.">
        <x-slot:empty>
            <a class="btn" href="{{ route('inv04.new') }}"><x-icon name="plus" /> منتج</a>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="kind" label="النوع" />
                        <x-list.th :list="$list" key="location" label="الموقع" />
                        <x-list.th :list="$list" key="quantity" label="الكمية" sortable />
                        <x-list.th :list="$list" key="avg_cost_fils" label="متوسط التكلفة" sortable />
                        @foreach ($branches as $b)
                            <x-list.th :list="$list" :key="'price_'.$b->id" :label="'سعر البيع — '.$b->name" sortable />
                        @endforeach
                        <x-list.th :list="$list" key="show_on_website" label="على الموقع" />
                        <x-list.th :list="$list" key="is_active" label="الحالة" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $p)
                        <tr data-row="{{ $p->id }}" wire:key="r{{ $p->id }}" @class(['clk', 'dim' => ! $p->is_active]) x-data x-on:click="location.href = @js(route('inv04', $p->id))">
                            <td>@include('livewire.catalogue.partials.thumb', ['row' => $p])</td>
                            <td><b>{{ $p->name }}</b>@if ($p->is_demo)<x-demo-tag />@endif@if ($p->name_en)<div class="small muted" dir="ltr" style="text-align:right">{{ $p->name_en }}</div>@endif</td>
                            <td>{{ $p->kind->label() }}</td>
                            <td>{{ $p->location?->name }}</td>
                            <td class="num">@if ($p->isReady())<span @class(['err-t' => $p->quantity <= 0])>{{ $p->quantity }}</span>@else<span class="muted">—</span>@endif</td>
                            <td class="num">{{ money($p->avg_cost_fils) }}</td>
                            @foreach ($branches as $b)
                                <td class="num">{{ money((int) $p->{'price_'.$b->id}) }}</td>
                            @endforeach
                            <td>@if ($p->show_on_website)<span class="bd tg-pkg">نعم</span>@else<span class="muted">لا</span>@endif</td>
                            <td>@if ($p->is_active)<span class="bd st-ok">نشط</span>@else<span class="bd st-draft">معطّل</span>@endif</td>
                            <td class="acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $p, 'purchase' => $purchase($p)])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $p)
                <article @class(['card bcard clk', 'dim' => ! $p->is_active]) data-card="{{ $p->id }}" wire:key="c{{ $p->id }}" x-data x-on:click="location.href = @js(route('inv04', $p->id))">
                    <div class="row" style="padding-inline-end:40px;gap:10px">
                        @include('livewire.catalogue.partials.thumb', ['row' => $p, 'big' => true])
                        <span class="grow"><b>{{ $p->name }}</b>@if ($p->is_demo)<x-demo-tag />@endif<br>
                            <span class="small muted">{{ $p->location?->name }} · {{ $p->isReady() ? 'جاهز · الكمية '.$p->quantity : 'حسب الطلب' }}</span><br>
                            <span class="small num">{{ $branches->map(fn ($b) => str_replace('فرع ', '', $b->name).' '.money((int) $p->{'price_'.$b->id}))->implode(' · ') }}</span></span>
                        @unless ($p->is_active)<span class="bd st-draft">معطّل</span>@endunless
                    </div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $p, 'purchase' => $purchase($p)])</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
