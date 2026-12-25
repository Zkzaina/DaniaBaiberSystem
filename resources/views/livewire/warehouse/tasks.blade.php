{{-- INV-06 · مهام المستودع (US-054), as the prototype: «تصدير», the list (a table on a computer, cards on a phone) and the
     details panel (a side panel on a computer, a sheet on a phone). Read only: no confirm button for any role. --}}
@php
    use App\Livewire\Bookings\BookingPage;
    use App\Livewire\Warehouse\TasksPage;
    use App\Support\AmmanTime;
    use App\Support\WarehouseTasks;
    $list = $this->listView();
@endphp
<div>
    <div class="ph">
        <h2>مهام المستودع</h2>
        <div class="bar"><x-list.export /></div>
    </div>

    <x-list :list="$list" placeholder="رقم المهمة أو رقم الحجز" empty-text="لا توجد مهام مستودع.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th>رقم المهمة</th>
                        <th>النوع</th>
                        <th>الحجز</th>
                        <x-list.th :list="$list" key="due" label="الموعد" sortable />
                        <th>عدد الأغراض</th>
                        <th>الحالة</th>
                        <th>الوسم</th>
                        <th>المؤكِّد والوقت</th>
                        <th>عدد الصور</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $t)
                        <tr class="clk" data-row="{{ $t->id }}" wire:key="r{{ $t->id }}" tabindex="0"
                            wire:click="openTask({{ $t->id }})" x-data x-on:keydown.enter.self="$wire.openTask({{ $t->id }})">
                            <td><b class="num" dir="ltr">{{ $t->number }}</b></td>
                            <td><span class="wt {{ $t->type->value }}">{{ $t->type->short() }}</span></td>
                            <td><span class="num" dir="ltr">{{ $t->booking?->number }}</span><div class="small muted">{{ TasksPage::occasion($t) }} · {{ TasksPage::customer($t) }}</div></td>
                            <td class="num">{{ WarehouseTasks::due($t) }}</td>
                            <td class="num">{{ $t->items_count }}</td>
                            <td><span class="bd {{ BookingPage::TASK_BADGE[$t->status->value] }}" data-task-status="{{ $t->status->value }}">{{ $t->status->label() }}</span></td>
                            <td>@forelse (WarehouseTasks::tags($t) as $tag)<x-badge group="tag" :status="$tag" /> @empty<span class="muted">—</span>@endforelse</td>
                            <td>@if ($t->confirmed_by){{ $t->confirmer?->name ?? '—' }}@if ($t->confirmed_at)<div class="small muted num">{{ AmmanTime::dateTime($t->confirmed_at) }}</div>@endif @else<span class="muted">—</span>@endif</td>
                            <td class="num">{{ $t->photos_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="only-mob">
            @foreach ($this->listCards as $t)
                <article class="card bcard clk" data-card="{{ $t->id }}" wire:key="c{{ $t->id }}" tabindex="0"
                         wire:click="openTask({{ $t->id }})" x-data x-on:keydown.enter.self="$wire.openTask({{ $t->id }})">
                    <div class="row">
                        <span class="wt {{ $t->type->value }}">{{ $t->type->short() }}</span>
                        <b class="num" dir="ltr">{{ $t->number }}</b><span class="grow"></span>
                        <span class="bd {{ BookingPage::TASK_BADGE[$t->status->value] }}" data-task-status="{{ $t->status->value }}">{{ $t->status->label() }}</span>
                    </div>
                    <div class="small"><span class="num" dir="ltr">{{ $t->booking?->number }}</span> · {{ TasksPage::occasion($t) }} · {{ TasksPage::customer($t) }}</div>
                    <div class="small muted"><span class="num">{{ WarehouseTasks::due($t) }}</span> · {{ $t->items_count }} أغراض · {{ $t->photos_count }} صور @foreach (WarehouseTasks::tags($t) as $tag)<x-badge group="tag" :status="$tag" /> @endforeach</div>
                </article>
            @endforeach
        </div>
    </x-list>

    @if ($t = $this->task)
        <div class="ov sheet sidep" data-task-panel="{{ $t->id }}" wire:key="task-{{ $t->id }}"
             x-data="{ from: document.activeElement, destroy() { this.from?.isConnected && this.from.focus() } }"
             x-init="$nextTick(() => $el.querySelector('[data-x]').focus())"
             x-on:keydown.escape.window="$event.defaultPrevented || $wire.closeTask()" x-on:click.self="$wire.closeTask()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="task-title">
                <div class="mdl-h">
                    <h2 id="task-title">{{ $t->type->label() }} <bdi class="num">{{ $t->number }}</bdi></h2>
                    <button type="button" class="ib" aria-label="إغلاق" wire:click="closeTask" data-x><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    <div class="row" style="gap:6px;flex-wrap:wrap;margin-bottom:8px">
                        <span class="bd {{ BookingPage::TASK_BADGE[$t->status->value] }}">{{ $t->status->label() }}</span>
                        @foreach (WarehouseTasks::tags($t) as $tag)<x-badge group="tag" :status="$tag" />@endforeach
                        <span class="grow"></span>
                        <span class="small muted num">{{ $t->due_at ? AmmanTime::dayLabel($t->due_at).' · '.AmmanTime::time($t->due_at->format('H:i')) : WarehouseTasks::due($t) }}</span>
                    </div>
                    @if ($t->is_modified && $t->change_summary && WarehouseTasks::isOpen($t))
                        <div class="banner w" data-change><x-icon name="alert" /><span>{{ $t->change_summary }}</span></div>
                    @endif

                    <h4 class="sh">الأغراض</h4>
                    <div class="wlist" data-items>
                        @forelse ($t->items as $item)
                            <div class="row">
                                <span @class(['thumb', 'pic' => $item->thumb_id]) @if ($item->thumb_id) style="background-image:url('{{ route('media.show', $item->thumb_id) }}')" @endif aria-hidden="true"></span>
                                <span class="grow">{{ $item->item?->name ?? '—' }}</span>
                                <b class="num">× {{ $item->qty }}</b>
                            </div>
                        @empty
                            <p class="muted">—</p>
                        @endforelse
                    </div>

                    <h4 class="sh">الصور</h4>
                    @if ($t->photos->isNotEmpty())
                        <x-photo-strip :photos="$t->photos" />
                    @else
                        <p class="muted small">لا توجد صور بعد.</p>
                    @endif

                    <h4 class="sh">ملاحظة المستودع</h4>
                    <p data-note>{{ $t->note ?: '—' }}</p>
                    @if ($t->confirmed_by)
                        <p class="small muted" data-confirmed>أكّدها {{ $t->confirmer?->name ?? '—' }} في <span class="num">{{ $t->confirmed_at ? AmmanTime::dateTime($t->confirmed_at) : '—' }}</span></p>
                    @endif
                </div>
                <div class="mdl-f">
                    <a class="btn" href="{{ route('bkg07', ['booking' => $t->booking_id, 'tab' => 'warehouse']) }}" data-open-bk>فتح الحجز</a>
                    <button type="button" class="btn o" wire:click="closeTask" data-close>إغلاق</button>
                </div>
            </div>
        </div>
    @endif
</div>
