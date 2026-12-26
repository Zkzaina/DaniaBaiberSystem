{{-- COM-02 «طباعة الكشف» (US-082, CMP-12): the salary statement of one staff member for one month, on A4. The letterhead
     (logo, branch, page number and time) comes from the print layout. The figures come from App\Support\SalaryStatements only. --}}
@php
    use App\Support\AmmanTime;
@endphp
<h2 style="margin:0 0 6px">كشف راتب: {{ $staff->name }}</h2>
<p style="margin:0 0 12px">الشهر: <span class="num">{{ $month }}</span>
    @if ($paid)
        · مصروف بتاريخ <span class="num" data-paid-on>{{ AmmanTime::date($sheet->paid_on) }}</span>
    @else
        · مفتوح
    @endif
</p>

<table style="width:100%;border-collapse:collapse" border="1" cellpadding="6" data-statement>
    <tbody>
        <tr><th style="text-align:right">الراتب الأساسي للشهر</th><td class="num" data-base>{{ money($figures['base']) }}</td></tr>
        <tr><th style="text-align:right">عمولات المناسبات</th><td class="num" data-commission>{{ money($figures['commission']) }}</td></tr>
        <tr><th style="text-align:right">نسب الحنة</th><td class="num" data-henna>{{ money($figures['henna']) }}</td></tr>
        <tr><th style="text-align:right">التسويات</th><td class="num" data-adjustments>{{ money($figures['adjustments']) }}</td></tr>
        <tr><th style="text-align:right"><b>الإجمالي</b></th><td class="num"><b data-total>{{ money($figures['total']) }}</b></td></tr>
    </tbody>
</table>

<h3 style="margin:16px 0 6px">التسويات</h3>
@if ($manual->isEmpty() && $auto->isEmpty())
    <p style="margin:0">لا توجد تسويات.</p>
@else
    <table style="width:100%;border-collapse:collapse" border="1" cellpadding="6">
        <tbody>
            @foreach ($manual as $adj)
                <tr data-manual>
                    <td>{{ $adj->label }}</td>
                    <td class="num">{{ money($adj->amount_fils) }}</td>
                </tr>
            @endforeach
            @foreach ($auto as $line)
                <tr data-auto>
                    <td>{{ $line->booking ? 'تسوية حجز '.$line->booking->number : 'تسوية' }} (تلقائية)</td>
                    <td class="num">{{ money($line->amount_fils) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<div style="margin-top:48px;display:flex;justify-content:space-between;gap:24px">
    <div style="flex:1">توقيع الإدارة: ……………………………</div>
    <div style="flex:1">توقيع الموظف: ……………………………</div>
</div>
