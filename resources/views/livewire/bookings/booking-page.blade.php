{{-- BKG-07 · تفاصيل الحجز (US-048), as the prototype: header card, financial strip (opens «الدفعات»), action bar with
     «المزيد», tabs by type and role (US-048a), the eight tabs and BKG-10 «تسجيل دفعة» as a window over the page (US-048b). --}}
@php
    use App\Enums\BookingStatus;
    use App\Enums\BookingType;
    use App\Livewire\Bookings\BookingPage;
    use App\Livewire\Bookings\BookingsPage;
    use App\Support\AmmanTime;
    use App\Support\BookingBalance;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
@endphp
<div>
    @if (! $b)
        <x-state kind="notfound" />
    @else
        @php
            $isEvent = $b->type === BookingType::Event;
            $edit = BookingsPage::editUrl($b);
            $more = BookingPage::moreItems($b);
        @endphp

        <section class="card hc" data-head>
            <div class="tl">
                @include('livewire.bookings.partials.type-tag', ['b' => $b])
                @if ($b->eventType)<b data-event-type>{{ $b->eventType->name }}</b>@endif
                <span class="grow"></span>
                <x-badge :status="$b->status->value" />
                @foreach (BookingsPage::tags($b) as $t)<x-badge group="tag" :status="$t" /> @endforeach
            </div>
            <div class="when num" data-when>{{ BookingsPage::when($b) }}</div>
            <dl class="kv">
                <dt>الفرع</dt><dd data-branch>{{ $b->branch?->name ?? '—' }}</dd>
                @if ($b->venue)
                    <dt>المكان</dt>
                    <dd>{{ $b->venue }}
                        @if ($b->map_url)
                            <a class="btn sm o" data-map href="{{ $b->map_url }}" target="_blank" rel="noopener"><x-icon name="share" /> الخريطة</a>
                        @endif
                    </dd>
                @endif
                <dt>العميل</dt>
                <dd data-customer>
                    @if ($b->customer)
                        <a href="{{ route('cus03', $b->customer->id) }}" class="lnk" data-customer-link>{{ $b->customer->displayName() }}</a>
                        @if ($b->customer->phone)
                            <div><x-phone-links :number="$b->customer->phone" /></div>
                        @else
                            <span class="small muted">بدون رقم</span>
                        @endif
                    @else
                        بدون عميل
                    @endif
                </dd>
                <dt>المسؤولة</dt><dd data-responsible>{{ $b->responsible?->name ?? '—' }}</dd>
                <dt>مثبّتة الحجز</dt><dd data-creator>{{ $b->creator?->name ?? '—' }}</dd>
            </dl>
        </section>

        {{-- BKG-07 #5: total due (final price + active fines), paid, remaining; the security is in none of them.
             A cancelled booking owes nothing, so its remaining is «—» (BookingBalance::remainingText) --}}
        <button type="button" class="mbar" data-money wire:click="show('payments')" aria-label="الدفعات">
            <span><small>الإجمالي المستحق</small><b data-fig="due">{{ money($due) }}</b></span>
            <span><small>المدفوع</small><b data-fig="paid">{{ money($paid) }}</b></span>
            <span><small>المتبقي</small><b data-fig="remaining" @class(['err-t' => $remaining > 0 && BookingBalance::showsRemaining($b)])>{{ BookingBalance::remainingText($b, $remaining) }}</b></span>
        </button>

        <div class="abar" data-actions>
            @if ($edit)
                <a class="btn o" data-act="edit" href="{{ $edit }}"><x-icon name="doc" /> تعديل</a>
            @endif
            @if (BookingPage::showsComplete($b))
                <a class="btn" data-act="complete" href="{{ route('bkg15', $b->id) }}"><x-icon name="check" /> تأكيد الانتهاء</a>
            @elseif (BookingPage::can($b, 'payments'))
                <button type="button" class="btn" data-act="pay" wire:click="pay"><x-icon name="money" /> تسجيل دفعة</button>
            @endif
            @if ($isEvent)
                <a class="btn o" data-act="org" href="{{ route('org01', $b->id) }}"><x-icon name="list" /> التنظيمات</a>
            @else
                <a class="btn o" data-act="contract" href="{{ route('doc01', $b->id) }}"><x-icon name="doc" /> طباعة العقد</a>
            @endif
            @if ($reviewLink)
                {{-- Not in the prototype (Zeina, 31-12-2026): the customer's review link, for the staff to send themselves.
                     It says «تم النسخ» only when it was really copied; a browser that refuses gets the link as text, under
                     the bar. The wrapper takes no place of its own in the bar. --}}
                <div style="display:contents" x-data="{ copied: false, refused: false }">
                    <button type="button" class="btn o" data-act="review-link"
                            x-on:click="Dania.copy(@js($reviewLink)).then(done => { copied = done; refused = ! done; if (done) setTimeout(() => { copied = false }, 2000); })">
                        <x-icon name="copy" /> <span x-text="copied ? 'تم النسخ' : 'نسخ رابط التقييم'">نسخ رابط التقييم</span>
                    </button>
                    {{-- The link is one long word: it breaks anywhere, so it never widens a phone's screen (.num alone never wraps). --}}
                    <p class="small" style="order:1;flex-basis:100%;min-width:0;margin:0" role="status" data-review-link-text x-show="refused" x-cloak>
                        تعذّر النسخ. رابط التقييم: <span class="num" dir="ltr" style="user-select:all;white-space:normal;word-break:break-all">{{ $reviewLink }}</span>
                    </p>
                </div>
            @endif
            <div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
                    toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
                 x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
                <button type="button" class="btn o" data-act="more" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()"><x-icon name="more" /> المزيد</button>
                <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`" data-more>
                    @foreach ($more as $item)
                        <a role="menuitem" data-more-item="{{ $item['key'] }}" href="{{ $item['url'] }}" @class(['err-t' => $item['danger'] ?? false])><x-icon :name="$item['icon']" /> {{ $item['label'] }}</a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="tabs" role="tablist" data-tabs>
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="show('{{ $key }}')" data-tab="{{ $key }}">{{ $label }}</button>
            @endforeach
        </div>

        <section class="card tpane" role="tabpanel" data-pane="{{ $tab }}" wire:loading.class="busy" wire:target="show">
            @if ($tab === 'log')
                {{-- CMP-15: SA and AD only; the component reads nothing for anyone else --}}
                <x-history :for="$b" />
            @else
                @include('livewire.bookings.partials.'.$tab.'-tab')
            @endif
        </section>

        {{-- BKG-10 «تسجيل دفعة» (US-035) as a window over the page; it says «payment-closed» when it closes --}}
        @if ($paying)
            <livewire:bookings.payment-form :booking="$b" :embedded="true" :key="'pay-'.$b->id" />
        @endif
        @if ($assigning)
            <livewire:bookings.team-assignment :booking-id="$b->id" :assignment-id="$assignmentId" :driver-key="$driverKey" :key="'team-'.($assignmentId ?? ($driverKey ?? 'new'))" />
        @endif
        {{-- US-037-c: «لون اللباس للمجموعة» (#33) and «تعديل المواصلات» (#34), windows over the page --}}
        @if ($colouring)
            <livewire:bookings.group-colour :members="$colourMembers" :key="'colour-'.$b->id" />
        @endif
        @if ($transporting)
            <livewire:bookings.transport-window :booking-id="$b->id" :key="'transport-'.$b->id" />
        @endif
        {{-- US-040: BKG-13 «تأجيل الحجز» / «تحديد الموعد», a window over the page --}}
        @if ($postponing)
            <livewire:bookings.postpone-window :booking-id="$b->id" :version="$b->version" :key="'postpone-'.$b->id" />
        @endif
        {{-- US-041: BKG-14 «إلغاء الحجز», a window over the page --}}
        @if ($cancelling)
            <livewire:bookings.cancel-window :booking-id="$b->id" :version="$b->version" :key="'cancel-'.$b->id" />
        @endif
        {{-- US-038: BKG-11 «التأمين وإرجاعه», a window over the page (add, edit or refund) --}}
        @if ($securityMode)
            <livewire:bookings.security-window :booking-id="$b->id" :version="$b->version" :mode="$securityMode" :key="'security-'.$securityMode.'-'.$b->id.'-'.$b->version" />
        @endif
        {{-- US-039: BKG-12 «إضافة غرامة» and the C-111 cancel window, windows over the page --}}
        @if ($deleting)
            <livewire:bookings.delete-draft-window :booking-id="$b->id" :version="$b->version" :key="'delete-'.$b->id" />
        @endif
        @if ($fining)
            <livewire:bookings.fine-window :booking-id="$b->id" :version="$b->version" :key="'fine-'.$b->id.'-'.$b->version" />
        @endif
        @if ($cancellingFine)
            <livewire:bookings.fine-cancel-window :fine-id="$cancellingFine" :key="'fine-cancel-'.$cancellingFine" />
        @endif
        {{-- US-043: BKG-16 «نقل المتابعة», a window over the page --}}
        @if ($transferring)
            <livewire:bookings.follow-up-window :booking-id="$b->id" :version="$b->version" :key="'transfer-'.$b->id" />
        @endif
        {{-- US-042: BKG-15 «تأكيد انتهاء الحجز», a window over the page --}}
        @if ($completing)
            <livewire:bookings.completion-window :booking-id="$b->id" :version="$b->version" :key="'complete-'.$b->id" />
        @endif
        {{-- US-046: BKG-07 #14 «تسليم الأغراض» and #15 «استلام الأغراض من العميل», a window over the page --}}
        @if ($handover)
            <livewire:bookings.handover-window :booking-id="$b->id" :version="$b->version" :mode="$handoverMode" :key="'handover-'.$b->id.'-'.$handoverMode" />
        @endif
    @endif
</div>
