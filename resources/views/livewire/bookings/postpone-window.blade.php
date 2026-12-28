{{-- BKG-13 «تأجيل الحجز» / «تحديد الموعد» (US-040): a window over BKG-07. «تأجيل» checks the fields and asks C-106;
     the answer («تأكيد») calls confirmAnswer(). A postponed booking only sets its date. --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-postpone.window="Dania.confirm({ code: 'C-106', vars: { 'الموعد_الجديد': $event.detail.text }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="postpone-title" data-postpone-window>
            <div class="mdl-h">
                <h2 id="postpone-title">{{ $confirmed ? 'تأجيل الحجز' : 'تحديد الموعد' }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" id="postpone-form" wire:submit.prevent="save" data-postpone-form>
                @if ($confirmed)
                    <div class="f" data-pp-mode>
                        <div class="lbl req">الخيار</div>
                        <div class="segw" role="radiogroup" aria-label="الخيار">
                            <label><input type="radio" name="pp-mode" value="new" wire:model.live="mode"><span>موعد جديد</span></label>
                            <label><input type="radio" name="pp-mode" value="none" wire:model.live="mode"><span>بدون موعد حالياً</span></label>
                        </div>
                    </div>
                @endif

                @if ($mode === 'new')
                    @if ($rental)
                        <div class="g2" data-rental-times>
                            <x-date name="date" label="موعد الاستلام: التاريخ" required wire:model="date" />
                            <x-time name="start" label="موعد الاستلام: الوقت" required wire:model="start" />
                            <x-date name="returnDate" label="موعد الإرجاع: التاريخ" required wire:model="returnDate" />
                            <x-time name="returnTime" label="موعد الإرجاع: الوقت" required wire:model="returnTime" />
                        </div>
                    @else
                        <div class="g2" data-event-times>
                            <x-date name="date" label="التاريخ الجديد" required wire:model="date" />
                            <x-time name="start" label="وقت البداية" required wire:model="start" />
                            <x-time name="end" label="وقت النهاية" required wire:model="end" />
                        </div>
                    @endif
                @endif

                <x-field name="reason" label="السبب" hint="يظهر في السجل والملخص، ولا يُرسل في الرسائل.">
                    <input id="reason" class="in" wire:model="reason" maxlength="255" autocomplete="off" data-reason>
                </x-field>

                <div class="infobox" data-recipients>
                    <x-icon name="msg" />
                    <span>ستصل رسائل إلى: {{ implode('، ', $recipients) ?: 'لا أحد' }}</span>
                </div>

                @foreach ($warnings as $warning)
                    <div class="warnbox" role="alert" data-clash><x-icon name="alert" /><span>{{ $warning }}</span></div>
                @endforeach
            </form>

            <div class="mdl-f">
                <button type="submit" form="postpone-form" class="btn" data-ok data-save>{{ $confirmed ? 'تأجيل' : 'تحديد الموعد' }}</button>
                <button type="button" class="btn o" wire:click="close" data-x>إلغاء</button>
            </div>
        </div>
    </div>
</div>
