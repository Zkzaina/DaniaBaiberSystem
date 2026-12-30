{{-- SUP-01 · الموردون (US-031), as the prototype: a table on a computer, cards on a phone. --}}
@php
    use App\Support\Phone;
    $list = $this->listView();
    $remaining = fn ($s) => (int) $s->remaining_fils;
@endphp
<div>
    <div class="ph">
        <h2>الموردون</h2>
        <div class="bar">
            <button type="button" class="btn" x-data x-on:click="Livewire.dispatch('open-supplier-form', {})" data-new><x-icon name="plus" /> مورد</button>
            <x-list.export />
            <x-list.import kind="suppliers" />
        </div>
    </div>

    <x-list :list="$list" placeholder="الاسم أو الرقم أو ما يورّده" empty-title="لا يوجد موردون بعد.">
        <x-slot:empty>
            <button type="button" class="btn" x-data x-on:click="Livewire.dispatch('open-supplier-form', {})"><x-icon name="plus" /> مورد</button>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="supplies" label="ما يورّده" />
                        <x-list.th :list="$list" key="phone" label="الرقم" />
                        <x-list.th :list="$list" key="remaining_fils" label="المتبقي المستحق له" sortable />
                        <x-list.th :list="$list" key="is_active" label="الحالة" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $s)
                        <tr data-row="{{ $s->id }}" wire:key="r{{ $s->id }}" @class(['clk', 'dim' => ! $s->is_active]) x-data x-on:click="location.href = @js(route('sup03', $s->id))">
                            <td><b>{{ $s->name }}</b>@if ($s->is_demo)<x-demo-tag />@endif</td>
                            <td>{{ $s->supplies ?: '—' }}</td>
                            <td class="num">@if ($s->phone)<span dir="ltr">{{ Phone::format($s->phone) }}</span>@else<span class="muted">—</span>@endif</td>
                            <td class="num">@if ($remaining($s) > 0)<b class="warn-t">{{ money($remaining($s)) }}</b>@else<span class="muted">{{ money(0) }}</span>@endif</td>
                            <td>@if ($s->is_active)<span class="bd st-ok">نشط</span>@else<span class="bd st-draft">معطّل</span>@endif</td>
                            <td class="acts" x-on:click.stop>@include('livewire.suppliers.suppliers-menu', ['s' => $s])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $s)
                <article @class(['card', 'bcard', 'clk', 'dim' => ! $s->is_active]) data-card="{{ $s->id }}" wire:key="c{{ $s->id }}" x-data x-on:click="location.href = @js(route('sup03', $s->id))">
                    <div class="row" style="padding-inline-end:40px"><b>{{ $s->name }}</b>@if ($s->is_demo)<x-demo-tag />@endif<span class="grow"></span>@unless ($s->is_active)<span class="bd st-draft">معطّل</span>@endunless</div>
                    <div class="small muted">{{ $s->supplies ?: '—' }}</div>
                    <div class="small"><span class="num" dir="ltr">{{ $s->phone ? Phone::format($s->phone) : 'بدون رقم' }}</span> · المتبقي <b class="num">{{ money($remaining($s)) }}</b></div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.suppliers.suppliers-menu', ['s' => $s])</div>
                </article>
            @endforeach
        </div>
    </x-list>

    <livewire:suppliers.supplier-form />
</div>
