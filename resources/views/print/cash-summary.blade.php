{{-- FIN-04 «طباعة الملخص» (US-068, CMP-12): the box summary of one branch on one day, per method, then the day's movements.
     The letterhead (logo, branch, page number and time) comes from the print layout. --}}
@php
    use App\Enums\TransactionDirection;
    use App\Support\AmmanTime;
    use App\Support\CashBox;
    use App\Support\Money;
    use App\Support\RevenueEntries;
@endphp
<h2 style="margin:0 0 6px">ملخص الصندوق: {{ $branch->name }}</h2>
<p style="margin:0 0 12px">التاريخ: <span class="num">{{ AmmanTime::date($day) }}</span> ·
    @if ($closed)
        مسكّر بواسطة {{ $closed->reclosed_at ? $closed->reclosedBy?->name : $closed->closer?->name }}
    @else
        مفتوح
    @endif
</p>

<table style="width:100%;border-collapse:collapse" border="1" cellpadding="4">
    <thead>
        <tr>
            <th>الطريقة</th>
            <th>المقبوض المؤكد</th>
            <th>بانتظار التأكيد</th>
            <th>المدفوع</th>
            <th>الصافي</th>
        </tr>
    </thead>
    <tbody>
        @foreach (CashBox::methods() as $m)
            @php($r = $summary['rows'][$m->value])
            <tr>
                <td>{{ $m->label() }}</td>
                <td class="num">{{ money($r['in']) }}</td>
                <td class="num">{{ money($r['pending']) }}</td>
                <td class="num">{{ money($r['out']) }}</td>
                <td class="num">{{ money($r['net']) }}</td>
            </tr>
        @endforeach
        <tr>
            <td><b>المجموع</b></td>
            <td class="num"><b>{{ money($summary['total']['in']) }}</b></td>
            <td class="num"><b>{{ money($summary['total']['pending']) }}</b></td>
            <td class="num"><b>{{ money($summary['total']['out']) }}</b></td>
            <td class="num"><b>{{ money($summary['total']['net']) }}</b></td>
        </tr>
    </tbody>
</table>

<h3 style="margin:14px 0 6px">حركات اليوم</h3>
@if ($movements->isEmpty())
    <p>لا توجد حركات لهذا الصندوق في هذا اليوم.</p>
@else
    <table style="width:100%;border-collapse:collapse" border="1" cellpadding="3">
        <thead>
            <tr>
                <th>الوقت</th>
                <th>داخل أو خارج</th>
                <th>النوع</th>
                <th>المبلغ</th>
                <th>الطريقة</th>
                <th>الحجز أو البيان</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movements as $t)
                @php($in = $t->direction === TransactionDirection::In)
                <tr>
                    <td class="num">{{ AmmanTime::time($t->tx_at->format('H:i')) }}</td>
                    <td>{{ $in ? 'داخل' : 'خارج' }}</td>
                    <td>{{ $in ? RevenueEntries::kindLabel($t->kind) : 'دفعة مستحق' }}</td>
                    <td class="num">{{ money((int) $t->amount_fils) }}</td>
                    <td>{{ $t->method->label() }}</td>
                    <td>{{ $t->booking?->number ?? $t->payable?->description ?? $t->description ?? '—' }}</td>
                    <td>{{ RevenueEntries::label($t->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
