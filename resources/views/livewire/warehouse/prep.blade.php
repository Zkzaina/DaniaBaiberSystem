{{-- WH-02 · تنفيذ التجهيز (US-056), as the prototype's taskPage('prep'): the day and time, the state, what was changed, the
     items to tick, then the photos, the note and «تأكيد الجاهزية». No customer, booking, venue or price (BR-004, A-75). --}}
@php
    use App\Enums\WarehouseTaskStatus;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    use App\Support\WarehouseTasks;
    $live = WarehouseTasks::isOpen($task);
@endphp
<div data-task="{{ $task->id }}">
    <div class="fhd">
        <a class="ib" href="{{ route('wh01') }}" aria-label="رجوع" data-tasks><x-icon name="back" /></a>
        <h2>{{ WarehouseTasks::title($task) }}</h2>
    </div>

    <div class="row" style="gap:6px;flex-wrap:wrap;margin-bottom:10px">
        <span class="bd {{ BookingPage::TASK_BADGE[$task->status->value] }}" data-task-status="{{ $task->status->value }}">{{ $task->status->label() }}</span>
        @foreach (WarehouseTasks::tags($task) as $tag)<x-badge group="tag" :status="$tag" />@endforeach
        <span class="grow"></span>
        <span class="small muted"><bdi class="num">{{ $task->number }}</bdi> · {{ $task->items->count() }} أغراض</span>
    </div>

    @if ($task->status === WarehouseTaskStatus::Cancelled)
        <div class="banner e" data-state><x-icon name="alert" /><span>أُلغيت هذه المهمة.</span></div>
    @elseif ($task->status === WarehouseTaskStatus::Suspended)
        <div class="banner w" data-state><x-icon name="clock" /><span>المهمة معلّقة حتى يتحدد موعد جديد.</span></div>
    @elseif (! $live)
        <div class="banner info" data-state><x-icon name="check" /><span>جاهزة — أكّدها {{ $task->confirmer?->name ?? '—' }} في <span class="num">{{ $task->confirmed_at ? AmmanTime::dateTime($task->confirmed_at) : '—' }}</span>.</span></div>
    @endif
    @if ($live && $task->is_modified && $task->change_summary)
        <div class="banner w" data-change><x-icon name="alert" /><span><b>تعديل على المهمة:</b> {{ $task->change_summary }}</span></div>
    @endif

    <section class="card fsec">
        <h3>الأغراض</h3>
        <div class="wlist" data-items>
            @forelse ($task->items as $item)
                <div class="row" wire:key="item-{{ $item->id }}">
                    <span @class(['thumb', 'big', 'pic' => $item->thumb_id]) @if ($item->thumb_id) style="background-image:url('{{ route('media.show', $item->thumb_id) }}')" @endif aria-hidden="true"></span>
                    <span class="grow"><b>{{ $item->item?->name ?? '—' }}</b><br><span class="small muted">الكمية</span> <b class="num">{{ $item->qty }}</b></span>
                    <label class="check"><input type="checkbox" data-tick="{{ $item->id }}" data-save aria-label="جُهّز: {{ $item->item?->name ?? '—' }}" @checked($item->checked) @disabled(! $live) wire:change="tick({{ $item->id }}, $event.target.checked)"> جُهّز</label>
                </div>
            @empty
                <p class="muted">—</p>
            @endforelse
        </div>
    </section>

    @include('livewire.warehouse.partials.proof', [
        'live' => $live,
        'photosTitle' => 'صور التجهيز',
        'saved' => $task->photos,
        'savedNote' => $task->note,
        'noteHint' => 'تظهر للموظفة في الحجز وفي إشعار الجاهزية.',
        'bar' => $live || $task->status === WarehouseTaskStatus::Suspended,
        'ok' => 'تأكيد الجاهزية',
        'ask' => 'C-501',
    ])
</div>
