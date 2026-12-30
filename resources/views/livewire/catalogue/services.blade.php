{{-- CAT-01 · الخدمات (US-023), as the prototype's shared catalogue list: a table on a computer, cards on a phone. --}}
@php
    $list = $this->listView();
    $branches = $this->priceBranches();
    $warning = $this->priceWarning();
@endphp
<div>
    <div class="ph">
        <h2>الخدمات</h2>
        <div class="bar">
            <a class="btn" href="{{ route('cat02.new') }}" data-new><x-icon name="plus" /> خدمة</a>
            <x-list.export />
            <x-list.import kind="services" />
        </div>
    </div>

    @if ($warning)
        <div class="banner w" role="status" data-w802><x-icon name="alert" /><span>{{ $warning }}</span></div>
    @endif

    <x-list :list="$list" placeholder="الاسم بالعربية أو الإنجليزية" empty-title="لا توجد خدمات بعد.">
        <x-slot:empty>
            <a class="btn" href="{{ route('cat02.new') }}"><x-icon name="plus" /> خدمة</a>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <x-list.th :list="$list" key="name" label="الاسم بالعربية" sortable />
                        @foreach ($branches as $b)
                            <x-list.th :list="$list" :key="'price_'.$b->id" :label="'سعر '.$b->name" sortable />
                        @endforeach
                        <x-list.th :list="$list" key="show_on_website" label="على الموقع" />
                        <x-list.th :list="$list" key="is_active" label="الحالة" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $s)
                        <tr data-row="{{ $s->id }}" wire:key="r{{ $s->id }}" @class(['clk', 'dim' => ! $s->is_active]) x-data x-on:click="location.href = @js(route('cat02', $s->id))">
                            <td>@include('livewire.catalogue.partials.thumb', ['row' => $s])</td>
                            <td><b>{{ $s->name }}</b>@if ($s->is_demo)<x-demo-tag />@endif@if ($s->name_en)<div class="small muted" dir="ltr" style="text-align:right">{{ $s->name_en }}</div>@endif</td>
                            @foreach ($branches as $b)
                                <td class="num">{{ money((int) $s->{'price_'.$b->id}) }}</td>
                            @endforeach
                            <td>@if ($s->show_on_website)<span class="bd tg-pkg">نعم</span>@else<span class="muted">لا</span>@endif</td>
                            <td>@if ($s->is_active)<span class="bd st-ok">نشط</span>@else<span class="bd st-draft">معطّل</span>@endif</td>
                            <td class="acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $s, 'edit' => route('cat02', $s->id), 'copy' => route('cat02.new', ['copy' => $s->id])])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $s)
                <article @class(['card bcard clk', 'dim' => ! $s->is_active]) data-card="{{ $s->id }}" wire:key="c{{ $s->id }}" x-data x-on:click="location.href = @js(route('cat02', $s->id))">
                    <div class="row" style="padding-inline-end:40px;gap:10px">
                        @include('livewire.catalogue.partials.thumb', ['row' => $s, 'big' => true])
                        <span class="grow"><b>{{ $s->name }}</b>@if ($s->is_demo)<x-demo-tag />@endif<br>
                            <span class="small num">{{ $branches->map(fn ($b) => str_replace('فرع ', '', $b->name).' '.money((int) $s->{'price_'.$b->id}))->implode(' · ') }}</span></span>
                        @if (! $s->is_active)<span class="bd st-draft">معطّل</span>@elseif ($s->show_on_website)<span class="bd tg-pkg">على الموقع</span>@endif
                    </div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.catalogue.partials.row-menu', ['row' => $s, 'edit' => route('cat02', $s->id), 'copy' => route('cat02.new', ['copy' => $s->id])])</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
