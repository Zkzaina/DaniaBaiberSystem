{{-- BKG-07 «المستودع» (US-048b), as the prototype's PANE.wh: the prep and return tasks of the booking (FSD 6.7) with
     type and number, status (CMP-13), «معدّلة», due date, items and quantities, who confirmed and when, and the
     warehouse note, «متأخرة» and the photos (US-054); read only. For a rental also the actual hand-over and
     collection (written by US-046). --}}
@php
    use App\Enums\BookingType;
    use App\Enums\WarehouseTaskStatus;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    use App\Support\WarehouseTasks;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
@endphp
<div data-warehouse>
    @if ($tasks->isEmpty())
        <p class="muted" data-empty>لا توجد مهام مستودع لهذا الحجز.</p>
    @else
        @foreach ($tasks as $t)
            @php($open = ! in_array($t->status, [WarehouseTaskStatus::Returned, WarehouseTaskStatus::Cancelled], true))
            <div class="trow" style="grid-template-columns:minmax(0,1fr)" data-task="{{ $t->id }}">
                <div>
                    <b>{{ $t->type->label() }} {{ $t->number }}</b>
                    <span class="bd {{ BookingPage::TASK_BADGE[$t->status->value] ?? 'st-draft' }}" data-task-status="{{ $t->status->value }}">{{ $t->status->label() }}</span>
                    @if ($t->is_modified && $open)<x-badge group="tag" status="edit" />@endif
                    @if (WarehouseTasks::isLate($t))<x-badge group="tag" status="late" />@endif
                    <div class="small">الموعد: {{ WarehouseTasks::due($t) }} · {{ $t->items->count() }} أغراض</div>
                    <div class="small muted" data-task-items>{{ $t->items->map(fn ($i) => ($i->item?->name ?? '—').' × '.$i->qty)->implode('، ') }}</div>
                    @if ($t->confirmed_by)<div class="small">أكّدها {{ $t->confirmer?->name ?? '—' }} في {{ $at($t->confirmed_at) }} · {{ $t->photos->count() }} صور</div>@endif
                    @if ($t->is_modified && $t->change_summary && $open)<div class="small" style="color:var(--warn)">{{ $t->change_summary }}</div>@endif
                    @if ($t->note)<div class="small">ملاحظة المستودع: {{ $t->note }}</div>@endif
                    @if ($t->photos->isNotEmpty())<x-photo-strip :photos="$t->photos" />@endif
                </div>
            </div>
        @endforeach
    @endif

    @if ($b->type === BookingType::Rental)
        <h4>التسليم والاستلام</h4>
        <dl class="sum" data-rental-dates>
            <dt>التسليم الفعلي</dt><dd data-delivered>{{ $b->delivered_at ? $at($b->delivered_at).' — '.($b->deliverer?->name ?? '—') : '—' }}</dd>
            <dt>الاستلام الفعلي</dt><dd data-collected>{{ $b->collected_at ? $at($b->collected_at).' — '.($b->collector?->name ?? '—') : '—' }}</dd>
        </dl>
    @endif
</div>
