{{-- BKG-16 «نقل المتابعة» (US-043): a window over BKG-07. «نقل» asks C-112 and the answer calls confirmAnswer(). --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-followup.window="Dania.confirm({ code: 'C-112', vars: { 'الرقم': $event.detail.number, 'الاسم': $event.detail.name }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="transfer-title" data-transfer-window>
            <div class="mdl-h">
                <h2 id="transfer-title">نقل المتابعة</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" wire:submit.prevent="save" data-transfer-form>
                <x-field name="new_responsible_id" label="المسؤولة الجديدة" required>
                    <select id="new_responsible_id" class="in" wire:model.live="new_responsible_id" data-new-responsible>
                        <option value="">اختاري</option>
                        @foreach ($candidates as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="note" label="ملاحظة">
                    <input id="note" class="in" maxlength="255" wire:model="note" autocomplete="off" data-note>
                </x-field>

                <div class="row" style="gap:6px">
                    <button type="submit" class="btn" data-ok data-save @disabled(! $canSubmit)>نقل</button>
                    <button type="button" class="btn o" wire:click="close" data-x>إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>
