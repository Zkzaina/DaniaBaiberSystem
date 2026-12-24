{{-- SET-09 · سلة المحذوفات (US-016), as in the prototype: the list (table on a computer, cards on a phone) with
     «استعادة» on each row, asked with C-808. No permanent delete, no bulk action, no export. --}}
@php
    use App\Support\AmmanTime;
    $list = $this->listView();
@endphp
<div>
    <div class="ph"><h2>سلة المحذوفات</h2></div>

    <x-list :list="$list" placeholder="الاسم أو الرقم" empty-title="سلة المحذوفات فارغة.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="kind" label="النوع" />
                        <x-list.th :list="$list" key="label" label="الاسم أو الرقم" />
                        <x-list.th :list="$list" key="by" label="حذفه" />
                        <x-list.th :list="$list" key="at" label="وقت الحذف" sortable />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $e)
                        <tr data-row="{{ $e->entry_key }}" wire:key="r{{ $e->entry_key }}">
                            <td>{{ $e->kindLabel() }}</td>
                            <td><b><bdi>{{ $e->displayName() }}</bdi></b></td>
                            <td>{{ $e->deleter?->name ?? '—' }}</td>
                            <td class="num">{{ AmmanTime::dateTime($e->deleted_at) }}</td>
                            <td class="acts">@include('livewire.settings.recycle-bin-restore', ['e' => $e])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $e)
                <article class="card bcard" data-card="{{ $e->entry_key }}" wire:key="c{{ $e->entry_key }}">
                    <div class="row"><b><bdi>{{ $e->displayName() }}</bdi></b><span class="grow"></span><span class="small muted">{{ $e->kindLabel() }}</span></div>
                    <div class="small muted">{{ $e->deleter?->name ?? '—' }} · <span class="num">{{ AmmanTime::dateTime($e->deleted_at) }}</span></div>
                    <div class="row" style="margin-top:6px"><span class="grow"></span>@include('livewire.settings.recycle-bin-restore', ['e' => $e])</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
