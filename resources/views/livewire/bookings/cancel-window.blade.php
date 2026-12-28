{{-- BKG-14 «إلغاء الحجز» (US-041): a window over BKG-07. «إلغاء الحجز» is disabled until a reason is typed; it asks C-107
     and the answer («إلغاء الحجز») calls confirmAnswer(). --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-cancel.window="Dania.confirm({ code: 'C-107', danger: true, vars: { 'الرقم': $event.detail.number }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="cancel-title" data-cancel-window>
            <div class="mdl-h">
                <h2 id="cancel-title">إلغاء الحجز</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" wire:submit.prevent="save" data-cancel-form>
                <x-field name="reason" label="سبب الإلغاء" required hint="يظهر في السجل والملخص، ولا يُرسل في الرسائل.">
                    <div class="chips" data-reason-chips>
                        @foreach ($reasons as $chip)
                            <button type="button" class="chip" wire:click="pick(@js($chip))" data-reason-chip>{{ $chip }}</button>
                        @endforeach
                    </div>
                    <input id="reason" class="in" wire:model.live="reason" maxlength="255" autocomplete="off" data-reason>
                </x-field>

                <div class="infobox" data-money>
                    <x-icon name="msg" />
                    <span>
                        @if ($customerName)
                            المدفوع {{ $paidText }} د.أ سيتحوّل رصيداً للعميل {{ $customerName }}.
                        @else
                            لا يوجد عميل على الحجز؛ المدفوع يبقى إيراداً غير مسترد.
                        @endif
                    </span>
                </div>

                @if (count($recipients))
                    <div class="infobox" data-recipients>
                        <x-icon name="msg" />
                        <span>ستصل رسائل إلغاء إلى: {{ implode('، ', $recipients) }}</span>
                    </div>
                @endif

                <div class="infobox" data-unpaid>
                    <x-icon name="msg" />
                    <span>ستُلغى مستحقات غير مدفوعة بقيمة {{ $unpaidText }} د.أ ومهام المستودع.</span>
                </div>
                @if ($securityWarning)
                    <div class="infobox" data-security-warning>
                        <x-icon name="msg" />
                        <span>{{ $securityWarning }}</span>
                    </div>
                @endif

                <div class="row" style="gap:6px">
                    <button type="submit" class="btn d" data-ok data-save @disabled(! $canSubmit)>إلغاء الحجز</button>
                    <button type="button" class="btn o" wire:click="close" data-x>تراجع</button>
                </div>
            </form>
        </div>
    </div>
</div>
