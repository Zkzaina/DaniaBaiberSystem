{{-- COM-02 · كشف الراتب الشهري (US-082), as the prototype: the statement of one staff member and month: the base salary,
     the commissions (link to COM-01), the henna shares, the adjustments and the total. SA and AD edit and mark it; EM reads
     and prints her own. A paid statement is read-only everywhere (E-780 on the server). «تأشير مصروف» waits for «حفظ». --}}
<div x-data="{ dirty: false }" x-on:input="dirty = true" x-on:dania-saved.window="dirty = false">
    <div class="fhd">
        <a class="ib" href="{{ route('com01', ['month' => $month]) }}" data-back aria-label="رجوع"><x-icon name="back" /></a>
        <h2 data-title>كشف راتب {{ $staff->name }}</h2>
        @if ($paid)<span class="bd st-ok" data-state>مصروف</span>@else<span class="bd st-pending" data-state>مفتوح</span>@endif
    </div>
    <div class="row" style="gap:8px;margin-bottom:10px;flex-wrap:wrap">
        <b data-month>{{ $monthTitle }}</b>
        <span class="grow"></span>
        <button type="button" class="btn sm o" wire:click="openPrint" data-print><x-icon name="print" /> طباعة</button>
        <button type="button" class="btn sm o" wire:click="printPdf" wire:loading.attr="disabled" wire:target="printPdf" data-pdf-file><x-icon name="dl" /> تنزيل PDF</button>
    </div>

    @if ($paid)
        <div class="banner info" role="status" data-paid>
            <x-icon name="check" /><span>صُرف بتاريخ {{ \App\Support\AmmanTime::date($sheet->paid_on) }} من {{ $sheet->paidBy?->name ?? '—' }}.</span>
        </div>
    @endif

    <form class="card" style="padding:14px 16px" wire:submit="save" data-dirty-guard>
        <div class="scroll">
            <table class="tbl sal-t" data-statement>
                <tbody>
                    <tr>
                        <th scope="row" style="width:45%">الراتب الأساسي</th>
                        <td>
                            @if ($editable)
                                <div class="row" style="max-width:220px">
                                    <input type="text" inputmode="decimal" dir="ltr" class="in num" wire:model="base" aria-label="الراتب الأساسي للشهر" data-base>
                                    <span class="muted">{{ \App\Support\Money::UNIT }}</span>
                                </div>
                                @error('base')<div class="ferr" role="alert" data-base-error>{{ $message }}</div>@enderror
                            @else
                                <b class="num">{{ money($figures['base']) }}</b>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">عمولات المناسبات</th>
                        <td class="num">
                            <span data-commission>{{ money($figures['commission']) }}</span>
                            <a href="{{ route('com01', ['month' => $month]) }}" style="color:var(--info);font-size:12.5px" data-details>التفاصيل</a>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">نسب الحنة</th>
                        <td class="num" data-henna>{{ money($figures['henna']) }}</td>
                    </tr>
                    <tr>
                        <th scope="row">التسويات</th>
                        <td data-rows>
                            @foreach ($auto as $line)
                                <div class="row small" data-auto>
                                    <span class="grow">{{ $line->booking ? 'تسوية حجز '.$line->booking->number : 'تسوية' }} <span class="bd tg-mut">تلقائية</span></span>
                                    <b class="num">{{ money($line->amount_fils) }}</b>
                                </div>
                            @endforeach
                            @if ($editable)
                                @foreach ($rows as $i => $row)
                                    <div class="sal-row" data-row>
                                        <div class="a">
                                            <input type="text" class="in" maxlength="200" wire:model="rows.{{ $i }}.label" placeholder="البيان (مثل: سلفة، مكافأة)" aria-label="بيان التسوية" data-label>
                                            @error("rows.$i.label")<div class="ferr" role="alert">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="b">
                                            <input type="text" inputmode="text" dir="ltr" class="in num" wire:model="rows.{{ $i }}.amount" placeholder="-20 أو 15" aria-label="مبلغ التسوية، السالب خصم" data-amount-row>
                                            @error("rows.$i.amount")<div class="ferr" role="alert">{{ $message }}</div>@enderror
                                        </div>
                                        <button type="button" class="ib" wire:click="removeRow({{ $i }})" x-on:click="dirty = true" aria-label="حذف التسوية" data-remove><x-icon name="close" /></button>
                                    </div>
                                @endforeach
                                <button type="button" class="btn sm o" style="margin-top:4px" wire:click="addRow" x-on:click="dirty = true" data-add-row><x-icon name="plus" /> تسوية</button>
                            @else
                                @foreach ($manual as $adj)
                                    <div class="row small" data-row>
                                        <span class="grow">{{ $adj->label }}</span>
                                        <b class="num">{{ money($adj->amount_fils) }}</b>
                                    </div>
                                @endforeach
                                @if ($manual->isEmpty() && $auto->isEmpty())
                                    <span class="muted">—</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                    <tr class="tot">
                        <th scope="row">الإجمالي</th>
                        <td class="num"><b data-total>{{ money($figures['total']) }}</b></td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if ($editable)
            <div class="row" style="gap:8px;margin-top:12px;flex-wrap:wrap">
                <button type="submit" class="btn" data-save>حفظ</button>
                <button type="button" class="btn o" wire:click="openPaid" x-bind:disabled="dirty" data-mark-paid>تأشير مصروف</button>
            </div>
        @elseif ($paid && $canWrite)
            <div class="row" style="gap:8px;margin-top:12px">
                <button type="button" class="btn o" wire:click="openUnmark" data-unmark>إلغاء التأشير</button>
            </div>
        @endif
    </form>

    @if ($editable && $paying)
        <div class="ov" x-on:keydown.escape.window="$wire.set('paying', false)" x-on:click.self="$wire.set('paying', false)" data-paid-window>
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="paid-title">
                <div class="mdl-h">
                    <h2 id="paid-title">تأشير مصروف</h2>
                    <button type="button" class="ib" aria-label="إغلاق" wire:click="$set('paying', false)"><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    <p style="line-height:1.9;margin-bottom:10px">{{ msg('C-780', ['الاسم' => $staff->name, 'الشهر' => $monthTitle, 'المبلغ' => \App\Support\Money::number($figures['total'])]) }}</p>
                    <x-date name="paidOn" label="تاريخ الصرف" required wire:model="paidOn" data-paid-on />
                </div>
                <div class="mdl-f">
                    <button type="button" class="btn" wire:click="markPaid" data-confirm-paid>تأشير</button>
                    <button type="button" class="btn o" wire:click="$set('paying', false)">تراجع</button>
                </div>
            </div>
        </div>
    @elseif ($paid && $canWrite && $cancelling)
        <div class="ov" x-on:keydown.escape.window="$wire.set('cancelling', false)" x-on:click.self="$wire.set('cancelling', false)" data-unmark-window>
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="unmark-title">
                <div class="mdl-h">
                    <h2 id="unmark-title">إلغاء التأشير</h2>
                    <button type="button" class="ib" aria-label="إغلاق" wire:click="$set('cancelling', false)"><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    <p style="line-height:1.9;margin-bottom:10px">{{ msg('C-781', ['الاسم' => $staff->name]) }}</p>
                    <x-field name="reason" label="السبب" required>
                        <textarea id="reason" class="in" rows="3" maxlength="255" wire:model="reason" data-reason></textarea>
                    </x-field>
                </div>
                <div class="mdl-f">
                    <button type="button" class="btn d" wire:click="unmark" data-confirm-unmark>إلغاء التأشير</button>
                    <button type="button" class="btn o" wire:click="$set('cancelling', false)">تراجع</button>
                </div>
            </div>
        </div>
    @endif

    <x-print-preview />
</div>
