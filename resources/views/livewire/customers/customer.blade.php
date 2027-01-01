{{-- CUS-03 · ملف العميل (US-020), as the prototype: header card, figures, tabs. --}}
@php
    use App\Support\BookingBalance;
    use App\Support\Money;
    use App\Support\ReviewIndicators;
    use App\Support\Settings;
    use App\Support\AmmanTime;
    use App\Support\LoyaltyPoints;
    use App\Support\Phone;
@endphp
<div>
    @if (! $customer)
        <x-state kind="notfound" />
    @else
        <section class="card hc" data-customer-head>
            <div class="tl">
                <b>{{ $customer->displayName() }}</b><span class="grow"></span>
                <button type="button" class="btn sm o" data-edit x-data x-on:click="Livewire.dispatch('open-customer-form', { id: {{ $customer->id }} })"><x-icon name="doc" /> تعديل</button>
                <a class="btn sm" data-new-booking href="{{ route('bkg02', ['customer' => $customer->id]) }}"><x-icon name="plus" /> حجز جديد</a>
                @if ($this->canDelete())
                    <button type="button" class="btn sm o err-t" data-delete x-data
                            x-on:click="Dania.confirm({ code: 'C-002', title: 'حذف عميل', danger: true, vars: { 'الاسم': @js($customer->displayName()) }, then: () => $wire.delete() })">
                        <x-icon name="trash" /> حذف</button>
                @endif
            </div>
            <dl class="kv">
                <dt>الرقم</dt><dd>@if ($customer->phone)<x-phone-links :number="$customer->phone" />@else بدون رقم @endif</dd>
                @if ($customer->whatsapp && $customer->whatsapp !== $customer->phone)
                    <dt>واتساب</dt>
                    <dd><span class="num" dir="ltr">{{ Phone::format($customer->whatsapp) }}</span>
                        <a class="btn sm o" href="{{ Phone::whatsappHref($customer->whatsapp) }}" target="_blank" rel="noopener"><x-icon name="wa" /> واتساب</a></dd>
                @endif
                <dt>المنطقة</dt><dd>{{ $customer->area ?: '—' }}</dd>
                <dt>المصدر</dt><dd>{{ $customer->source?->label() ?? '—' }}</dd>
                <dt>الملاحظات</dt><dd>{{ $customer->notes ?: '—' }}</dd>
            </dl>
        </section>

        <div class="mbar" data-figures>
            <span><small>عدد الحجوزات</small><b data-fig="count">{{ $stats['count'] }}</b></span>
            <span><small>مجموعها</small><b data-fig="sum">{{ money($stats['sum']) }}</b></span>
            <span><small>المدفوع</small><b data-fig="paid">{{ money($stats['paid']) }}</b></span>
            <span><small>المتبقي عليه</small><b data-fig="remaining" @class(['err-t' => $stats['remaining'] > 0])>{{ money($stats['remaining']) }}</b></span>
            <span><small>الرصيد الدائن</small><b data-fig="credit" class="ok-t">{{ money($stats['credit']) }}</b></span>
            <span><small>نقاط الولاء</small><b data-fig="points" @class(['err-t' => $stats['points'] < 0])>{{ LoyaltyPoints::figure($stats['points']) }}</b></span>
            <span><small>متوسط تقييمه</small><b data-fig="rating">{{ $stats['rating'] ? number_format($stats['rating'], 1).' ★' : '—' }}</b></span>
        </div>

        <div class="tabs" role="tablist">
            @foreach ($this->tabs() as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="show('{{ $key }}')" data-tab="{{ $key }}">{{ $label }}</button>
            @endforeach
        </div>

        <section class="card tpane" role="tabpanel" data-pane="{{ $tab }}">
            @if ($tab === 'bookings')
                @if ($bookings->isEmpty())
                    <p class="muted">لا توجد حجوزات.</p>
                @else
                    <div class="scroll">
                        <table class="tbl btbl">
                            <thead><tr><th>الرقم</th><th>النوع</th><th>التاريخ</th><th>الحالة</th><th>السعر النهائي</th><th>المتبقي</th></tr></thead>
                            <tbody>
                                @foreach ($bookings as $b)
                                    <tr data-go x-data x-on:click="location.href = @js(route('bkg07', $b->id))" wire:key="b{{ $b->id }}">
                                        <td class="num"><b dir="ltr">{{ $b->number }}</b></td>
                                        <td>{{ $b->type->label() }}{{ $b->eventType ? ' · '.$b->eventType->name : '' }}</td>
                                        <td class="num">{{ $b->list_at ? AmmanTime::date($b->list_at) : 'بلا موعد' }}</td>
                                        <td><x-badge :status="$b->status->value" /></td>
                                        <td class="num">{{ money((int) $b->final_price_fils) }}</td>
                                        <td class="num" data-remaining>{{ BookingBalance::remainingText($b) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @elseif ($tab === 'credit')
                @if (! $credit)
                    <p class="muted">لا توجد حركات على الرصيد.</p>
                @else
                    <div class="scroll">
                        <table class="tbl btbl">
                            <thead><tr><th>التاريخ</th><th>الحركة</th><th>المبلغ</th><th>الرصيد بعدها</th><th>الحجز</th></tr></thead>
                            <tbody>
                                @foreach ($credit as ['entry' => $e, 'balance' => $balance])
                                    @php($signed = $e->signedFils())
                                    <tr data-credit="{{ $e->id }}" wire:key="cr{{ $e->id }}"
                                        @if ($e->booking) data-go x-data x-on:click="location.href = @js(route('bkg07', $e->booking_id))" @endif>
                                        <td class="num">{{ $e->created_at ? AmmanTime::dateTime($e->created_at) : '—' }}</td>
                                        <td>{{ $e->note ?: '—' }}</td>
                                        <td class="num {{ $signed > 0 ? 'ok-t' : 'err-t' }}" data-amount>{{ $signed > 0 ? '+' : '−' }}{{ money(abs($signed)) }}</td>
                                        <td class="num" data-balance><b>{{ money($balance) }}</b></td>
                                        <td class="num" dir="ltr">{{ $e->booking?->number ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @elseif ($tab === 'points')
                @if (! $pointLines)
                    <p class="muted">لا توجد حركات نقاط.</p>
                @else
                    <div class="scroll">
                        <table class="tbl btbl">
                            <thead><tr><th>التاريخ</th><th>الحركة</th><th>النقاط</th><th>الرصيد بعدها</th><th>الحجز</th><th>من نفّذ</th></tr></thead>
                            <tbody>
                                @foreach ($pointLines as ['entry' => $e, 'balance' => $balance])
                                    <tr data-points="{{ $e->id }}" wire:key="pt{{ $e->id }}"
                                        @if ($e->booking) data-go x-data x-on:click="location.href = @js(route('bkg07', $e->booking_id))" @endif>
                                        <td class="num">{{ $e->created_at ? AmmanTime::dateTime($e->created_at) : '—' }}</td>
                                        <td>{{ $e->note ?: $e->kind->label() }}</td>
                                        <td class="num {{ $e->points < 0 ? 'err-t' : 'ok-t' }}" data-amount>{{ $e->points > 0 ? '+' : '' }}{{ LoyaltyPoints::signedNumber($e->points) }}</td>
                                        <td class="num {{ $balance < 0 ? 'err-t' : '' }}" data-balance><b>{{ LoyaltyPoints::signedNumber($balance) }} نقطة</b></td>
                                        <td class="num" dir="ltr">{{ $e->booking?->number ?? '—' }}</td>
                                        <td>{{ $e->creator?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small muted" style="margin-top:8px" data-points-rule>نقطة لكل {{ Money::number(Settings::int('points_earn_amount')) }} د.أ من الدفعات المؤكدة نقداً أو كليك أو تحويلاً · أقل استبدال {{ Settings::int('points_min_redeem') }} نقطة · {{ Settings::int('points_per_jod') }} نقاط = 1 د.أ.</p>
                @endif
            @elseif ($tab === 'reviews')
                @forelse ($reviews as $r)
                    <div class="trow" data-review="{{ $r->id }}" style="cursor:pointer" x-data x-on:click="location.href = @js(route('rev02', $r->id))" wire:key="rv{{ $r->id }}">
                        <div><span class="rvs-stars" aria-label="{{ $r->stars }} من 5">{{ ReviewIndicators::stars($r->stars) }}</span> <span class="small muted num">{{ AmmanTime::dateTime($r->submitted_at) }} · <bdi dir="ltr">{{ $r->booking?->number }}</bdi></span>
                            <div class="small">{{ $r->comment ?: '—' }}</div></div>
                    </div>
                @empty
                    <p class="muted">لا توجد تقييمات.</p>
                @endforelse
            @elseif ($tab === 'log')
                <x-history :for="$customer" />
            @endif
        </section>

        <livewire:customers.customer-form />
    @endif
</div>
