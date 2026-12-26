{{-- COM-02 · كشف الراتب الشهري (US-082), as the prototype: the statement of one staff member and month: the base salary,
     the commissions (link to COM-01), the henna shares, the adjustments and the total. SA and AD edit and mark it; EM reads
     and prints her own. A paid statement is read-only everywhere (E-780 on the server). --}}
<div class="sal-page">
    <div class="bar">
        <a class="btn o" href="{{ route('com01', ['month' => $month]) }}" data-back>رجوع</a>
        <button type="button" class="btn o" wire:click="openPrint" data-print>طباعة</button>
    </div>

    <div class="card">
        <h2 class="h" data-title>كشف راتب {{ $staff->name }}</h2>
        <p class="muted" data-month>{{ $monthTitle }}</p>

        @if ($paid)
            <div class="banner info" role="status" data-paid>
                صُرف بتاريخ {{ \App\Support\AmmanTime::date($sheet->paid_on) }} من {{ $sheet->paidBy?->name ?? '—' }}.
            </div>
        @endif
    </div>

    <form class="card" wire:submit="save" data-dirty-guard>
        <div class="scroll">
            <table class="tbl" data-statement>
                <tbody>
                    <tr>
                        <th scope="row">الراتب الأساسي للشهر</th>
                        <td class="num">
                            @if ($editable)
                                <input type="text" inputmode="decimal" class="in num" wire:model="base" aria-label="الراتب الأساسي للشهر" data-base>
                                @error('base')<div class="ferr" role="alert" data-base-error>{{ $message }}</div>@enderror
                            @else
                                {{ money($figures['base']) }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">عمولات المناسبات</th>
                        <td class="num">
                            <span data-commission>{{ money($figures['commission']) }}</span>
                            <a class="small" href="{{ route('com01', ['month' => $month]) }}" data-details>التفاصيل</a>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">نسب الحنة</th>
                        <td class="num" data-henna>{{ money($figures['henna']) }}</td>
                    </tr>
                    <tr>
                        <th scope="row">التسويات</th>
                        <td class="num" data-adjustments>{{ money($figures['adjustments']) }}</td>
                    </tr>
                    <tr>
                        <th scope="row"><b>الإجمالي</b></th>
                        <td class="num"><b data-total>{{ money($figures['total']) }}</b></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h3 class="h small" style="margin-top:14px">التسويات</h3>

        @if ($editable)
            <div class="stack" data-rows>
                @foreach ($rows as $i => $row)
                    <div class="sal-row" data-row>
                        <div>
                            <input type="text" class="in" maxlength="200" wire:model="rows.{{ $i }}.label" placeholder="البيان، مثل سلفة أو مكافأة" aria-label="بيان التسوية" data-label>
                            @error("rows.$i.label")<div class="ferr" role="alert">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <input type="text" inputmode="decimal" class="in num" wire:model="rows.{{ $i }}.amount" placeholder="0" aria-label="مبلغ التسوية، السالب خصم" data-amount>
                            @error("rows.$i.amount")<div class="ferr" role="alert">{{ $message }}</div>@enderror
                        </div>
                        <button type="button" class="ib" wire:click="removeRow({{ $i }})" aria-label="حذف التسوية" data-remove>×</button>
                    </div>
                @endforeach
                @foreach ($auto as $line)
                    <div class="sal-row sal-auto" data-auto>
                        <div>{{ $line->booking ? 'تسوية حجز '.$line->booking->number : 'تسوية' }} <span class="bd">تلقائية</span></div>
                        <div class="num">{{ money($line->amount_fils) }}</div>
                    </div>
                @endforeach
                <button type="button" class="btn o" wire:click="addRow" data-add-row>+ تسوية</button>
            </div>
        @else
            <div class="stack" data-rows>
                @foreach ($manual as $adj)
                    <div class="sal-row" data-row>
                        <div>{{ $adj->label }}</div>
                        <div class="num">{{ money($adj->amount_fils) }}</div>
                    </div>
                @endforeach
                @foreach ($auto as $line)
                    <div class="sal-row sal-auto" data-auto>
                        <div>{{ $line->booking ? 'تسوية حجز '.$line->booking->number : 'تسوية' }} <span class="bd">تلقائية</span></div>
                        <div class="num">{{ money($line->amount_fils) }}</div>
                    </div>
                @endforeach
                @if ($manual->isEmpty() && $auto->isEmpty())
                    <p class="muted">لا توجد تسويات.</p>
                @endif
            </div>
        @endif

        @if ($editable)
            <div class="bar" style="margin-top:14px">
                <button type="submit" class="btn" data-save>حفظ</button>
                <button type="button" class="btn o" wire:click="openPaid" x-bind:disabled="$el.form.dataset.dirty === '1'" data-mark-paid>تأشير مصروف</button>
            </div>

            @if ($paying)
                <div class="card" role="dialog" aria-label="تأشير مصروف" data-paid-window>
                    <p>{{ msg('C-780', ['الاسم' => $staff->name, 'الشهر' => $monthTitle, 'المبلغ' => \App\Support\Money::number($figures['total'])]) }}</p>
                    <label class="small" for="paid-on">تاريخ الصرف</label>
                    <input id="paid-on" type="date" class="in" wire:model="paidOn" data-paid-on>
                    @error('paidOn')<div class="ferr" role="alert" data-paid-on-error>{{ $message }}</div>@enderror
                    <div class="bar" style="margin-top:10px">
                        <button type="button" class="btn" wire:click="markPaid" data-confirm-paid>تأشير</button>
                        <button type="button" class="btn o" wire:click="$set('paying', false)">تراجع</button>
                    </div>
                </div>
            @endif
        @elseif ($paid && $canWrite)
            <div class="bar" style="margin-top:14px">
                <button type="button" class="btn o" wire:click="openUnmark" data-unmark>إلغاء التأشير</button>
            </div>

            @if ($cancelling)
                <div class="card" role="dialog" aria-label="إلغاء التأشير" data-unmark-window>
                    <p>{{ msg('C-781', ['الاسم' => $staff->name]) }}</p>
                    <label class="small" for="unmark-reason">السبب</label>
                    <textarea id="unmark-reason" class="in" rows="3" maxlength="255" wire:model="reason" data-reason></textarea>
                    @error('reason')<div class="ferr" role="alert" data-reason-error>{{ $message }}</div>@enderror
                    <div class="bar" style="margin-top:10px">
                        <button type="button" class="btn" wire:click="unmark" data-confirm-unmark>إلغاء التأشير</button>
                        <button type="button" class="btn o" wire:click="$set('cancelling', false)">تراجع</button>
                    </div>
                </div>
            @endif
        @endif
    </form>

    <x-print-preview />
</div>
