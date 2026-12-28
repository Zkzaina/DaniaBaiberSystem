{{-- BKG-15 «تأكيد انتهاء الحجز» (US-042): a window over BKG-07. The checks show ✓ or ✗; «إنهاء الحجز» is disabled while a
     blocking check fails. The answer («إنهاء») to C-108 calls confirmAnswer(). --}}
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-complete.window="Dania.confirm({ code: 'C-108', vars: { 'الرقم': $event.detail.number }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="complete-title" data-complete-window>
            <div class="mdl-h">
                <h2 id="complete-title">تأكيد انتهاء الحجز</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <div class="mdl-b">
                <ul class="checks" data-checks>
                    <li data-check="remaining">
                        <span aria-hidden="true">{{ $status['remaining'] === 0 ? '✓' : '✗' }}</span>
                        <span>المتبقي صفر</span>
                        @if ($status['remaining'] > 0)
                            <span class="err-t">{{ msg('E-107', ['المتبقي' => $remainingText]) }}</span>
                        @endif
                    </li>

                    @if ($status['dayRequired'])
                        <li data-check="day">
                            <span aria-hidden="true">{{ $status['dayOk'] ? '✓' : '✗' }}</span>
                            <span>اليوم هو تاريخ المناسبة أو بعده</span>
                            @if (! $status['dayOk'])
                                <span class="err-t">{{ msg('E-108') }}</span>
                            @endif
                        </li>
                    @endif

                    @if ($booking->type === \App\Enums\BookingType::Sale)
                        <li data-check="products">
                            <span aria-hidden="true">{{ $status['productsOk'] ? '✓' : '✗' }}</span>
                            <span>كل المنتجات حسب الطلب مُسلَّمة</span>
                            @if (! $status['productsOk'])
                                <span class="err-t">{{ msg('E-126') }}</span>
                            @endif
                        </li>
                    @endif
                </ul>

                @foreach ($status['warnings'] as $warning)
                    <div class="warnbox" role="alert" data-w102>{{ $warning }}</div>
                @endforeach

                @if ($phone && $autoLink)
                    <div class="infobox" data-review-link>
                        <x-icon name="msg" />
                        <span>سيُرسل رابط التقييم إلى {{ $phone }}.</span>
                    </div>
                @elseif (! $phone)
                    <div class="infobox" data-review-link>
                        <x-icon name="msg" />
                        <span>لا يوجد رقم للعميل، فلن يُرسل رابط تقييم.</span>
                    </div>
                @endif

                <div class="row" style="gap:6px">
                    <button type="button" class="btn" data-ok data-save wire:click="save" @disabled($status['blocked'] !== null)>إنهاء الحجز</button>
                    <button type="button" class="btn o" wire:click="close" data-x>تراجع</button>
                </div>
            </div>
        </div>
    </div>
</div>
