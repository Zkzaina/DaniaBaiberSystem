{{-- BKG-07 «الرسائل» (US-048b), as the prototype's PANE.msg: the booking's messages from the log (FSD 6.11), newest
     first: the recipient and their type, the template, the time, the status and the failure reason; «عرض النص» shows
     the text. «إعادة الإرسال» of a failed message (US-037-b) shows for a message with a number. --}}
@php
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
@endphp
<div data-messages x-data="{ text: null }">
    @if ($messages->isEmpty())
        <p class="muted" data-empty>لم تُرسل رسائل لهذا الحجز بعد.</p>
    @else
        <div class="scroll">
            <table class="tbl">
                <thead><tr><th>المستلم</th><th>القالب</th><th>الوقت</th><th>الحالة</th><th></th></tr></thead>
                <tbody>
                    @foreach ($messages as $m)
                        @php
                            [$label, $class] = BookingPage::MESSAGE_STATUS[$m->status] ?? [$m->status, 'st-draft'];
                            $name = $names[$m->recipient_type.':'.$m->recipient_id] ?? ($m->phone ? \App\Support\Phone::format($m->phone) : '—');
                            $when = $m->sent_at ?? $m->created_at;
                        @endphp
                        <tr data-message="{{ $m->id }}" data-template="{{ $m->template_code }}" data-to="{{ $name }}" data-at="{{ $at($when?->setTimezone(AmmanTime::ZONE)) }}">
                            <td>{{ $name }}<div class="small muted">{{ BookingPage::RECIPIENT_TYPES[$m->recipient_type] ?? $m->recipient_type }}</div></td>
                            <td dir="ltr" class="num">{{ $m->template_code }}</td>
                            <td class="num">{{ $at($when?->setTimezone(AmmanTime::ZONE)) }}</td>
                            <td><span class="bd {{ $class }}" data-message-status="{{ $m->status }}">{{ $label }}</span>
                                @if ($m->status === 'failed' && $m->failure_reason)<div class="small err-t">{{ $m->failure_reason }}</div>@endif</td>
                            <td style="white-space:nowrap">
                                <button type="button" class="btn sm o" data-message-text="{{ $m->id }}"
                                        x-on:click="const r = $el.closest('tr'); text = { title: r.dataset.template, to: r.dataset.to, at: r.dataset.at, body: r.querySelector('[data-message-body]').textContent }">عرض النص</button>
                                <div hidden data-message-body>{{ $m->body }}</div>
                                @if ($m->status === 'failed' && $m->phone && \App\Livewire\Bookings\BookingPage::can($b, 'team'))
                                    <button type="button" class="btn sm o" data-message-resend="{{ $m->id }}" wire:click="resendMessage({{ $m->id }})">إعادة الإرسال</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="ov" x-show="text" x-cloak x-on:keydown.escape.window="text = null" x-on:click.self="text = null" data-message-view>
        <div class="mdl" role="dialog" aria-modal="true" aria-label="نص الرسالة">
            <div class="mdl-h"><h2>نص الرسالة — <span dir="ltr" x-text="text?.title"></span></h2><button type="button" class="ib" aria-label="إغلاق" x-on:click="text = null"><x-icon name="close" /></button></div>
            <div class="mdl-b">
                <p class="small muted"><span>إلى </span><span x-text="text?.to"></span> · <span x-text="text?.at"></span></p>
                <div class="card" style="padding:12px;background:#f4fbf2;white-space:pre-wrap;line-height:1.9" x-text="text?.body"></div>
            </div>
            <div class="mdl-f"><button type="button" class="btn o" x-on:click="text = null">إغلاق</button></div>
        </div>
    </div>
</div>
