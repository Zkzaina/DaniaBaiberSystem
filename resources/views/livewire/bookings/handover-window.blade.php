{{-- BKG-07 #14 «تسليم الأغراض» and #15 «استلام الأغراض من العميل» (US-046): a window over the booking page. The answer to C-115 (deliver)
     or C-116 (collect) calls confirmAnswer(). --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-handover.window="Dania.confirm({ code: $event.detail.mode === 'deliver' ? 'C-115' : 'C-116', vars: { 'الرقم': $event.detail.number }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="handover-title" data-handover-window data-mode="{{ $mode }}">
            <div class="mdl-h">
                <h2 id="handover-title">{{ $mode === 'deliver' ? 'تسليم الأغراض' : 'استلام الأغراض من العميل' }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <div class="mdl-b">
                @if ($booking)
                    <p class="infobox">
                        {{ $mode === 'deliver'
                            ? 'يسجل التسليم الآن باسمك ووقتك، وتصبح حالة الحجز «مُسلَّم».'
                            : 'يسجل الاستلام الآن باسمك ووقتك، وتصبح حالة الحجز «مُرجَع».' }}
                    </p>
                @endif

                <div class="row" style="gap:6px">
                    <button type="button" class="btn" data-ok data-save wire:click="save">{{ $mode === 'deliver' ? 'تسليم' : 'استلام' }}</button>
                    <button type="button" class="btn o" wire:click="close" data-x>تراجع</button>
                </div>
            </div>
        </div>
    </div>
</div>
