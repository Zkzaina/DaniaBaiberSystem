{{-- MSG-01 · سجل الرسائل (US-060), as the prototype: the WhatsApp log with search, filters, sort and pages (CMP-02, CMP-03),
     a table on a computer and cards on a phone. A row opens its exact text, its attempts and its failure reason on a side
     panel. SA and AD export; EM reads; WH has no access. --}}
@php
    use App\Enums\Role;
    use App\Livewire\Bookings\BookingPage;
    use App\Models\Message;
    use App\Support\AmmanTime;
    use App\Support\MessageLog;
    use App\Support\Phone;
    $label = fn ($status) => BookingPage::MESSAGE_STATUS[$status] ?? [$status, 'st-draft'];
    // Only a «فشلت» line with a number can be ticked (no checkbox on the others).
    $selectable = fn ($m) => $m->status === Message::FAILED && $m->phone;
@endphp
<div
    x-on:confirm-resend.window="(d => Dania.confirm({ code: 'C-721', vars: { 'الاسم': d.name }, then: () => $wire.resendOne(d.id) }))($event.detail)"
    x-on:confirm-resend-many.window="(d => Dania.confirm({ code: 'C-722', vars: { 'العدد': d.count }, then: () => $wire.resendSelected() }))($event.detail)">
    <div class="ph">
        <h2>سجل الرسائل</h2>
        <div class="bar">
            @if ($canExport)
                <x-list.export />
            @endif
        </div>
    </div>

    @if (count($selected) > 0)
        <div class="card" style="padding:10px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap" data-selection-bar>
            <span class="small">تم تحديد <span class="num" data-selected-count>{{ count($selected) }}</span></span>
            <button type="button" class="btn" wire:click="askResendSelected" data-resend-selected>إعادة إرسال المحدد</button>
        </div>
    @endif

    <x-list :list="$list" placeholder="اسم المستلم، رقمه أو رقم الحجز" empty-title="لا توجد رسائل في هذه الفترة.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th aria-label="تحديد">@if ($this->failedOnPage())<input type="checkbox" wire:key="all-{{ $this->allTicked() ? 'on' : 'off' }}" wire:click="togglePage" @checked($this->allTicked()) aria-label="تحديد الكل" data-pick-all>@endif</th>
                        <x-list.th :list="$list" key="created_at" label="الوقت" sortable />
                        <th>المستلم</th>
                        <th>نوع المستلم</th>
                        <th>الرقم</th>
                        <th>نوع الرسالة</th>
                        <th>رقم الحجز</th>
                        <x-list.th :list="$list" key="status" label="الحالة" sortable />
                        <th>سبب الفشل</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($list['rows'] as $m)
                        @php [$text, $class] = $label($m->status); @endphp
                        <tr data-row="{{ $m->id }}" wire:key="r{{ $m->id }}" class="clk" wire:click="open({{ $m->id }})">
                            <td @click.stop>
                                @if ($selectable($m))
                                    <input type="checkbox" wire:model.live="selected" value="{{ $m->id }}" data-select="{{ $m->id }}" aria-label="تحديد الرسالة">
                                @endif
                            </td>
                            <td class="num">{{ AmmanTime::dateTime($m->created_at) }}</td>
                            <td>{{ $m->recipient_name ?: ($m->phone ? Phone::format($m->phone) : '—') }}</td>
                            <td>{{ MessageLog::RECIPIENT_TYPES[$m->recipient_type] ?? $m->recipient_type }}</td>
                            <td class="num" dir="ltr" style="text-align:right">{{ $m->phone ? Phone::format($m->phone) : '—' }}</td>
                            <td>{{ $names[$m->template_code] ?? $m->template_code }}</td>
                            <td class="num">{{ $m->booking_number ?? '—' }}</td>
                            <td><span class="bd {{ $class }}" data-status="{{ $m->status }}">{{ $text }}</span></td>
                            <td class="small">{{ $m->failure_reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="only-mob">
            @foreach ($this->listCards as $m)
                @php [$text, $class] = $label($m->status); @endphp
                <div class="card clk" wire:key="c{{ $m->id }}" wire:click="open({{ $m->id }})" data-card="{{ $m->id }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        @if ($selectable($m))
                            <input type="checkbox" wire:model.live="selected" value="{{ $m->id }}" data-select="{{ $m->id }}" aria-label="تحديد الرسالة" @click.stop>
                        @endif
                        <div style="flex:1;min-width:0"><b>{{ $m->recipient_name ?: ($m->phone ? Phone::format($m->phone) : '—') }}</b>
                            <span class="bd {{ $class }}">{{ $text }}</span></div>
                    </div>
                    <div class="small muted">{{ $names[$m->template_code] ?? $m->template_code }} · <span class="num">{{ AmmanTime::dateTime($m->created_at) }}</span></div>
                </div>
            @endforeach
        </div>
    </x-list>

    @if ($open)
        <div class="ov" x-data x-on:keydown.escape.window="$wire.closePanel()" x-on:click.self="$wire.closePanel()" data-message-panel>
            <div class="mdl" role="dialog" aria-modal="true" aria-label="نص الرسالة">
                <div class="mdl-h">
                    <h2>نص الرسالة — <span dir="ltr">{{ $names[$open->template_code] ?? $open->template_code }}</span></h2>
                    <button type="button" class="ib" aria-label="إغلاق" wire:click="closePanel"><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    @php
                        $shownName = MessageLog::recipientName($open);
                        $shownPhone = $open->phone ? Phone::format($open->phone) : null;
                    @endphp
                    <p class="small muted">
                        <span>إلى </span><span>{{ $shownName }}</span>
                        {{-- no name on file: the name is the number already, so it is not shown twice --}}
                        @if ($shownPhone && $shownPhone !== $shownName)
                            · <span class="num">{{ $shownPhone }}</span>
                        @endif
                        · <span class="num">{{ AmmanTime::dateTime($open->sent_at ?? $open->created_at) }}</span>
                    </p>
                    <p>
                        الحالة: <span data-panel-status>{{ $label($open->status)[0] }}</span>
                        · المحاولات: <span class="num" data-attempts>{{ $open->attempts }}</span>
                    </p>
                    @if ($open->failure_reason)
                        <p class="err-t" data-panel-reason>{{ $open->failure_reason }}</p>
                    @endif
                    @if ($open->booking_id)
                        <p class="small">الحجز: <a href="{{ route('bkg07', $open->booking_id) }}" class="num" data-panel-booking>{{ $open->booking?->number ?? '—' }}</a></p>
                    @endif
                    <div class="card" style="padding:12px;background:#f4fbf2;white-space:pre-wrap;line-height:1.9" data-panel-body>{{ $open->body }}</div>
                </div>
                <div class="mdl-f">
                    @if ($selectable($open))
                        <button type="button" class="btn" wire:click="askResend({{ $open->id }})" data-resend>إعادة الإرسال</button>
                    @endif
                    <button type="button" class="btn o" wire:click="closePanel">إغلاق</button>
                </div>
            </div>
        </div>
    @endif
</div>
