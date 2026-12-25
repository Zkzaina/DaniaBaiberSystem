{{-- A WH-01 card (US-055), as the prototype's .wcard: the whole card opens WH-02 for a prep task and WH-03 for a return.
     Task number, type, date and time, number of items, status and tags: nothing else is read for it (A-75, BR-004).
     The date and the time are two pieces, so on a narrow phone the time goes to the next line and never under the status. --}}
@php
    use App\Enums\WarehouseTaskType;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    use App\Support\WarehouseTasks;
@endphp
<a class="wcard {{ $t->type->value }}" href="{{ route($t->type === WarehouseTaskType::Prep ? 'wh02' : 'wh03', $t->id) }}" data-task="{{ $t->id }}" wire:key="{{ $key }}">
    <span class="wt {{ $t->type->value }}">{{ $t->type->short() }}</span>
    <span class="grow">
        <b class="num" dir="ltr">{{ $t->number }}</b>
        <span class="small">@if ($t->due_at)<span class="num">{{ AmmanTime::dayLabel($t->due_at) }} ·</span> <span class="num">{{ AmmanTime::time($t->due_at->format('H:i')) }}</span>@else{{ WarehouseTasks::due($t) }}@endif</span><br>
        <span class="small muted">{{ $t->items_count }} أغراض</span>
    </span>
    <span class="col">
        <span class="bd {{ BookingPage::TASK_BADGE[$t->status->value] }}" data-task-status="{{ $t->status->value }}">{{ $t->status->label() }}</span>
        @foreach (WarehouseTasks::tags($t) as $tag)
            <x-badge group="tag" :status="$tag" />
        @endforeach
    </span>
</a>
