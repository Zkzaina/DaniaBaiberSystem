{{-- BKG-07 «الفريق» (US-048b, US-037-a), as the prototype's PANE.team: each assignment with name (a freelancer opens FRL-03),
     role, amount, costume colour, message state and confirmation (BR-055); the counter; «المواصلات» (US-037-c);
     «الموردون» of the external stock lines. «+ تعيين شخص» and «تعديل» open BKG-09 over the page (US-037-a);
     «إلغاء التعيين» asks C-105 and removes the assignment (BKG-07 #29). --}}
@php
    use App\Enums\ConfirmationStatus;
    use App\Enums\PersonType;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\Money;
    use App\Support\SupplierItems;
    $live = BookingPage::can($b, 'team');
@endphp
<div data-team>
    <div class="row" style="flex-wrap:wrap;margin-bottom:6px">
        <b class="grow" style="min-width:150px" data-team-count>{{ $team->count() }} معيّن، {{ $unconfirmed }} غير مؤكد</b>
        @if ($live)
            <button type="button" class="btn sm" data-act="assign" wire:click="assign"><x-icon name="plus" /> تعيين شخص</button>
            @if (($team->count() ?? 0) >= 2)<button type="button" class="btn sm o" data-act="group-colour" wire:click="openColour">لون اللباس للمجموعة</button>@endif
        @endif
    </div>

    @if ($team->isEmpty())
        <div class="state" style="padding:20px" data-empty>
            <p class="muted">لم يُعيَّن أحد بعد.</p>
            @if ($live)
                <button type="button" class="btn" data-act="assign-empty" wire:click="assign"><x-icon name="plus" /> تعيين شخص</button>
            @endif
        </div>
    @else
        @foreach ($team as $a)
            @php
                $isFreelancer = $a->person_type === PersonType::Freelancer;
                $person = $isFreelancer ? $a->freelancer : $a->user;
                $phone = $isFreelancer ? $person?->whatsapp : $person?->phone;
                [$msgLabel, $msgClass] = BookingPage::messageState($messageOf[$a->id] ?? null);
                $confirmed = $a->confirmation_status === ConfirmationStatus::Confirmed;
            @endphp
            <div class="trow" data-assignment="{{ $a->id }}">
                <div>
                    <b>
                        @if ($isFreelancer && $person)
                            <a href="{{ route('frl03', $person->id) }}" class="lnk" data-freelancer-link>{{ $person->name }}</a>
                        @else
                            {{ $person?->name ?? '—' }}
                        @endif
                    </b>
                    <span class="muted">· {{ $a->role?->name ?? '—' }}@if (! $isFreelancer) · مستخدمة @endif</span>
                    <div class="small">
                        <span class="num">{{ money((int) $a->amount_fils) }}</span>
                        @if ($a->costumeColor) · <span class="sw" style="background:{{ $a->costumeColor->color }}"></span> {{ $a->costumeColor->name }} @else · بدون لون @endif
                        · الرسالة: <b @class([$msgClass === 'st-void' ? 'err-t' : ''])>{{ $msgLabel }}</b>
                        · <span data-confirmation="{{ $a->confirmation_status->value }}" style="color:var(--{{ $confirmed ? 'ok' : 'warn' }})">{{ $confirmed ? 'مؤكد' : 'غير مؤكد' }}</span>
                        @if ($confirmed && $a->confirmer && $a->confirmed_at)<span class="small muted" data-confirmed-by>بواسطة {{ $a->confirmer->name }} في {{ \App\Support\AmmanTime::dateTime($a->confirmed_at) }}</span>@endif
                    </div>
                    @if ($phone)
                        <div class="row" style="gap:4px;flex-wrap:wrap;margin-top:4px"><x-phone-links :number="$phone" /></div>
                    @endif
                    @if ($live)
                        <div class="row" style="gap:6px;flex-wrap:wrap;margin-top:6px" x-data>
                            @unless ($confirmed)<button type="button" class="btn sm o" data-act="confirm-assign" wire:click="confirmAssignment({{ $a->id }})">تأشير كمؤكد</button>@endunless
                            @php $failedMsg = $messageOf[$a->id] ?? null; @endphp
                            @if ($failedMsg && $failedMsg->status === \App\Models\Message::FAILED && $failedMsg->phone)<button type="button" class="btn sm o" data-act="resend-message" wire:click="resendMessage({{ $failedMsg->id }})">إعادة الإرسال</button>@endif
                            <button type="button" class="btn sm o" data-act="edit-assign" wire:click="assign({{ $a->id }})">تعديل</button>
                            <button type="button" class="btn sm o" data-act="remove-assign" style="color:var(--err)"
                                    x-on:click="Dania.confirm({ code: 'C-105', title: 'إلغاء التعيين', danger: true, vars: { 'الاسم': @js($person?->name ?? ''), 'الدور': @js($a->role?->name ?? '') }, then: () => $wire.removeRow({{ $a->id }}) })">إلغاء التعيين</button>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    @endif

    <h4>المواصلات</h4>
    <div class="row" style="flex-wrap:wrap;gap:6px">
        <span class="grow" data-transport>{{ $transport }}</span>
        @if ($live)<button type="button" class="btn sm o" data-act="edit-transport" wire:click="openTransport">تعديل المواصلات</button>@endif
    </div>

    <h4>الموردون</h4>
    @if ($suppliers->isEmpty())
        <p class="muted small" data-no-suppliers>لا يوجد مخزون خارجي.</p>
    @else
        @foreach ($suppliers as $l)
            <div class="trow" data-supplier-line="{{ $l->id }}">
                <div>
                    <b>{{ $l->supplier?->name ?? '—' }}</b> <span class="muted">· {{ $l->name_snapshot }} × {{ $l->qty }}</span>
                    <div class="small">{{ BookingPage::EXTERNAL_STATUS[$l->supplier_return_status] ?? BookingPage::EXTERNAL_STATUS['ordered'] }} ·
                        <span style="color:var(--{{ $l->supplier_confirmed_at ? 'ok' : 'warn' }})">{{ $l->supplier_confirmed_at ? 'مؤكد' : 'غير مؤكد' }}</span></div>
                </div>
                {{-- BKG-07 #26 (US-028): the supplier, for all he brings to this booking --}}
                @if (SupplierItems::canConfirm($b, $l))
                    <div class="ln-acts"><button type="button" class="btn sm o" data-save data-act="confirm-supplier" wire:click="confirmSupplier({{ $l->id }})" wire:loading.attr="disabled" wire:target="confirmSupplier">تأشير كمؤكد</button></div>
                @endif
            </div>
        @endforeach
    @endif
</div>
