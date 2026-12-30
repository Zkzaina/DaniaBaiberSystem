{{-- CAT-03 · الكوشات (US-024), as the prototype's shared catalogue list: a table on a computer, cards on a phone. --}}
@php
    $list = $this->listView();
    $branches = $this->priceBranches();
    $warning = $this->priceWarning();
@endphp
<div>
    <div class="ph">
        <h2>الكوشات</h2>
        <div class="bar">
            <a class="btn" href="{{ route('cat04.new') }}" data-new><x-icon name="plus" /> كوشة</a>
            <x-list.export />
            <x-list.import kind="koshas" />
        </div>
    </div>

    @if ($warning)
        <div class="banner w" role="status" data-w802><x-icon name="alert" /><span>{{ $warning }}</span></div>
    @endif

    <x-list :list="$list" placeholder="الاسم بالعربية أو الإنجليزية" empty-title="لا توجد كوشات بعد.">
        <x-slot:empty>
            <a class="btn" href="{{ route('cat04.new') }}"><x-icon name="plus" /> كوشة</a>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="location" label="الموقع" />
                        <x-list.th :list="$list" key="groups_count" label="مجموعات الخيارات" sortable />
                        @foreach ($branches as $b)
                            <x-list.th :list="$list" :key="'price_'.$b->id" :label="'سعر '.$b->name" sortable />
                        @endforeach
                        <x-list.th :list="$list" key="show_on_website" label="على الموقع" />
                        <x-list.th :list="$list" key="is_active" label="الحالة" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $k)
                        <tr data-row="{{ $k->id }}" wire:key="r{{ $k->id }}" @class(['clk', 'dim' => ! $k->is_active]) x-data x-on:click="location.href = @js(route('cat04', $k->id))">
                            <td>@include('livewire.catalogue.partials.thumb', ['row' => $k])</td>
                            <td><b>{{ $k->name }}</b>@if ($k->is_demo)<x-demo-tag />@endif@if ($k->name_en)<div class="small muted" dir="ltr" style="text-align:right">{{ $k->name_en }}</div>@endif</td>
                            <td>{{ $k->location?->name }}</td>
                            <td class="num" data-groups-count>{{ $k->groups_count }}</td>
                            @foreach ($branches as $b)
                                <td class="num">{{ money((int) $k->{'price_'.$b->id}) }}</td>
                            @endforeach
                            <td>@if ($k->show_on_website)<span class="bd tg-pkg">نعم</span>@else<span class="muted">لا</span>@endif</td>
                            <td>@if ($k->is_active)<span class="bd st-ok">نشط</span>@else<span class="bd st-draft">معطّل</span>@endif</td>
                            <td class="acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $k, 'edit' => route('cat04', $k->id), 'copy' => route('cat04.new', ['copy' => $k->id])])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $k)
                <article @class(['card bcard clk', 'dim' => ! $k->is_active]) data-card="{{ $k->id }}" wire:key="c{{ $k->id }}" x-data x-on:click="location.href = @js(route('cat04', $k->id))">
                    <div class="row" style="padding-inline-end:40px;gap:10px">
                        @include('livewire.catalogue.partials.thumb', ['row' => $k, 'big' => true])
                        <span class="grow"><b>{{ $k->name }}</b>@if ($k->is_demo)<x-demo-tag />@endif<br>
                            <span class="small muted">{{ $k->location?->name }}</span><br>
                            <span class="small num">{{ $branches->map(fn ($b) => str_replace('فرع ', '', $b->name).' '.money((int) $k->{'price_'.$b->id}))->implode(' · ') }}</span></span>
                        @if (! $k->is_active)<span class="bd st-draft">معطّل</span>@elseif ($k->show_on_website)<span class="bd tg-pkg">على الموقع</span>@endif
                    </div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $k, 'edit' => route('cat04', $k->id), 'copy' => route('cat04.new', ['copy' => $k->id])])</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
