{{-- WH-06 · أغراض المستودع (US-058), as the prototype: a table on a computer, cards on a phone, with the photo, the name,
     the type and the quantity only; no prices (BR-004). The thumbnail opens the photo large; there is no other action. --}}
@php($list = $this->listView())
<div>
    <div class="ph">
        <h2>أغراض المستودع</h2>
    </div>

    <x-list :list="$list" placeholder="اسم الغرض" empty-title="لا توجد أغراض في المستودع.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="type" label="النوع" />
                        <x-list.th :list="$list" key="quantity" label="الكمية" sortable />
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $r)
                        <tr data-row="{{ $r->row_key }}" wire:key="r{{ $r->row_key }}">
                            <td>@include('livewire.warehouse.partials.thumb', ['row' => $r])</td>
                            <td><b>{{ $r->name }}</b></td>
                            <td>{{ $r->typeLabel() }}</td>
                            <td class="num">@if ($r->quantity === null)<span class="muted">—</span>@else{{ $r->quantity }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $r)
                <article class="card bcard" data-card="{{ $r->row_key }}" wire:key="c{{ $r->row_key }}">
                    <div class="row" style="gap:10px">
                        @include('livewire.warehouse.partials.thumb', ['row' => $r, 'big' => true])
                        <span class="grow"><b>{{ $r->name }}</b><br><span class="small muted">{{ $r->typeLabel() }}</span></span>
                        <b class="num">@if ($r->quantity === null)—@else{{ $r->quantity }}@endif</b>
                    </div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
