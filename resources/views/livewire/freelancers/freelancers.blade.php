{{-- FRL-01 · الفري لانسرز (US-021), as the prototype: a table on a computer, cards on a phone. --}}
@php
    use App\Support\Phone;
    $list = $this->listView();
    $chips = fn ($f) => $f->roles->map(fn ($r) => '<span class="bd tg-mut">'.e($r->name).'</span>')->implode(' ');
@endphp
<div>
    <div class="ph">
        <h2>الفري لانسرز</h2>
        <div class="bar">
            <button type="button" class="btn" x-data x-on:click="Livewire.dispatch('open-freelancer-form', {})" data-new><x-icon name="plus" /> فري لانسر</button>
            <x-list.export />
            <x-list.import kind="freelancers" />
        </div>
    </div>

    <x-list :list="$list" placeholder="الاسم أو الرقم" empty-title="لا يوجد فري لانسرز بعد.">
        <x-slot:empty>
            <button type="button" class="btn" x-data x-on:click="Livewire.dispatch('open-freelancer-form', {})"><x-icon name="plus" /> فري لانسر</button>
        </x-slot:empty>
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="whatsapp" label="رقم واتساب" />
                        <x-list.th :list="$list" key="roles" label="الأدوار" />
                        <x-list.th :list="$list" key="is_active" label="الحالة" />
                        <x-list.th :list="$list" key="month_count" label="تعيينات هذا الشهر" sortable />
                        <x-list.th :list="$list" key="unpaid_fils" label="المستحق غير المدفوع" sortable />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $f)
                        <tr data-row="{{ $f->id }}" wire:key="r{{ $f->id }}" class="clk" x-data x-on:click="location.href = @js(route('frl03', $f->id))">
                            <td><b>{{ $f->name }}</b>@if ($f->is_demo)<x-demo-tag />@endif</td>
                            <td class="num"><span dir="ltr">{{ Phone::format($f->whatsapp) }}</span></td>
                            <td class="wrap">{!! $chips($f) !!}</td>
                            <td>@if ($f->is_active)<span class="bd st-ok">نشط</span>@else<span class="bd st-draft">غير نشط</span>@endif</td>
                            <td class="num">{{ $f->monthCount() }}</td>
                            <td class="num">@if ($f->unpaid_fils > 0)<b>{{ money((int) $f->unpaid_fils) }}</b>@else<span class="muted">{{ money(0) }}</span>@endif</td>
                            <td class="acts" x-on:click.stop>@include('livewire.freelancers.freelancers-menu', ['f' => $f])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $f)
                <article class="card bcard clk" data-card="{{ $f->id }}" wire:key="c{{ $f->id }}" x-data x-on:click="location.href = @js(route('frl03', $f->id))">
                    <div class="row" style="padding-inline-end:40px"><b>{{ $f->name }}</b>@if ($f->is_demo)<x-demo-tag />@endif@unless ($f->is_active) <span class="bd st-draft">غير نشط</span>@endunless</div>
                    <div class="small"><span class="num" dir="ltr">{{ Phone::format($f->whatsapp) }}</span></div>
                    <div>{!! $chips($f) !!}</div>
                    <div class="small">هذا الشهر {{ $f->monthCount() }} تعيينات · مستحق <b class="num">{{ money((int) $f->unpaid_fils) }}</b></div>
                    <div class="card-acts" x-on:click.stop>@include('livewire.freelancers.freelancers-menu', ['f' => $f])</div>
                </article>
            @endforeach
        </div>
    </x-list>

    <livewire:freelancers.freelancer-form />
</div>
