{{-- BKG-15 «تأكيد انتهاء الحجز» (US-042): a window over BKG-07. The checks show ✓ or ✗; «إنهاء الحجز» is disabled while a
     blocking check fails. The answer («إنهاء») to C-108 calls confirmAnswer(). --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-complete.window="Dania.confirm({ code: 'C-108', vars: { 'الرقم': $event.detail.number }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="complete-title" data-complete-window>
            <div class="mdl-h">
                <h2 id="complete-title">تأكيد انتهاء الحجز {{ $booking?->number }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <div class="mdl-b">
                {{-- one box per check: ✓, ✗ in red when it blocks, ✗ in amber when it only warns --}}
                <div class="chk" data-checks>
                    @foreach ($checks as $c)
                        <div data-check="{{ $c['key'] }}">
                            <span @class(['ok' => $c['ok'], 'no' => ! $c['ok'] && $c['block'], 'wn' => ! $c['ok'] && ! $c['block']])>{{ $c['ok'] ? '✓' : '✗' }}</span>
                            <span>{{ $c['text'] }}@unless ($c['ok'])<small @if ($c['key'] === 'returns') data-w102 @endif style="color:var({{ $c['block'] ? '--err' : '--warn' }})">{{ $c['message'] }}</small>@endunless</span>
                        </div>
                    @endforeach
                </div>

                @if ($phone && $autoLink)
                    <p style="margin-top:12px" data-review-link>سيُرسل رابط التقييم إلى <bdi dir="ltr" class="num">{{ \App\Support\Phone::format($phone) }}</bdi>.</p>
                @elseif (! $phone)
                    <p style="margin-top:12px" data-review-link>لا يوجد رقم للعميل، فلن يُرسل رابط تقييم.</p>
                @endif
            </div>

            <div class="mdl-f">
                <button type="button" class="btn" data-ok data-save wire:click="save" @disabled($status['blocked'] !== null)>إنهاء الحجز</button>
                <button type="button" class="btn o" wire:click="close" data-x>تراجع</button>
            </div>
        </div>
    </div>
</div>
