{{-- BKG-07 #41 «إلغاء الغرامة» (US-039): a reason is required; C-111 asks in the browser, and the answer calls confirmAnswer(). --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-fine-cancel.window="Dania.confirm({ code: 'C-111', danger: true, vars: { 'النوع': $event.detail.type, 'المبلغ': $event.detail.amount }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="fine-cancel-title" data-fine-cancel-window>
            <div class="mdl-h">
                <h2 id="fine-cancel-title">إلغاء الغرامة</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" wire:submit.prevent="ask" data-fine-cancel-form>
                @if ($fine)
                    <dl class="sum" style="margin-bottom:12px">
                        <dt>النوع</dt><dd data-fine-type>{{ $fine->violationType?->name }}</dd>
                        <dt>المبلغ</dt><dd class="num" data-fine-amount>{{ \App\Support\Money::format($fine->amount_fils) }}</dd>
                    </dl>
                @endif
                <x-field name="reason" label="سبب الإلغاء" required>
                    <input id="reason" class="in" wire:model="reason" maxlength="255" autocomplete="off" data-reason>
                </x-field>
                <div class="row" style="gap:6px">
                    <button type="submit" class="btn d" data-ok data-save>إلغاء الغرامة</button>
                    <button type="button" class="btn o" wire:click="close" data-x>تراجع</button>
                </div>
            </form>
        </div>
    </div>
</div>
