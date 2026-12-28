{{-- BKG-14 «إلغاء الحجز» (US-041): a window over BKG-07. «إلغاء الحجز» is disabled until a reason is typed; it asks C-107
     and the answer («إلغاء الحجز») calls confirmAnswer(). --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-cancel.window="Dania.confirm({ code: 'C-107', danger: true, vars: { 'الرقم': $event.detail.number }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="cancel-title" data-cancel-window data-cancel-form>
            <div class="mdl-h">
                <h2 id="cancel-title">إلغاء الحجز {{ $booking?->number }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" id="cancel-form" wire:submit.prevent="save">
                <x-field name="reason" label="سبب الإلغاء" required>
                    <textarea id="reason" class="in" rows="3" wire:model.live.debounce.250ms="reason" maxlength="255" data-reason></textarea>
                    <div class="chips" style="margin-top:6px" data-reason-chips>
                        @foreach ($reasons as $chip)
                            <button type="button" class="chip" wire:click="pick(@js($chip))" data-reason-chip>{{ $chip }}</button>
                        @endforeach
                    </div>
                </x-field>

                <div class="infobox" data-money>
                    <x-icon name="alert" />
                    <span>
                        @if ($customerName)
                            المدفوع {{ $paidText }} د.أ سيتحوّل رصيداً للعميل {{ $customerName }}.
                        @else
                            لا يوجد عميل على الحجز؛ المدفوع يبقى إيراداً غير مسترد.
                        @endif
                    </span>
                </div>

                @if ($securityWarning)
                    <div class="warnbox" data-security-warning>
                        <x-icon name="alert" />
                        <span>{{ $securityWarning }}</span>
                    </div>
                @endif

                @if (count($recipients))
                    <div class="infobox" data-recipients>
                        <x-icon name="alert" />
                        <span>ستصل رسائل إلغاء إلى: {{ implode('، ', $recipients) }}</span>
                    </div>
                @endif

                <div class="infobox" data-unpaid>
                    <x-icon name="alert" />
                    <span>ستُلغى مستحقات غير مدفوعة بقيمة {{ $unpaidText }} د.أ ومهام المستودع.</span>
                </div>
            </form>

            <div class="mdl-f">
                <button type="submit" form="cancel-form" class="btn d" data-ok data-save @disabled(! $canSubmit)>إلغاء الحجز</button>
                <button type="button" class="btn o" wire:click="close" data-x>تراجع</button>
            </div>
        </div>
    </div>
</div>
