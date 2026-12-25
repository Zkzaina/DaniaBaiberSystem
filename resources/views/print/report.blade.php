{{--
    RPT-04 · تقرير الإيرادات والمدفوعات (US-079), on A4 landscape pages: the same six parts as the screen, dealt out by
    the page engine (x-print-pages), so the preview, the paper and the PDF have the same pages.
    The numbers come from App\Support\Reports\RevenueReport and nowhere else.
--}}
@php
    use App\Support\AmmanTime;
    use App\Support\Money;
@endphp
<x-print-pages :watermark="null">
    <x-slot:head>
        <div class="ph1">
            <img src="{{ $logo }}" alt="">
            <div class="grow">
                <div class="bn">دانيا بيبرس</div>
                <div class="sm" data-branch>{{ $branchName }}</div>
            </div>
            <div class="tt">
                تقرير الإيرادات والمدفوعات<br>
                <span class="sm">من <span class="num" data-from>{{ AmmanTime::date($from) }}</span> إلى <span class="num" data-to>{{ AmmanTime::date($to) }}</span></span>
                <br><span class="sm">{{ $report['withPending'] ?? false ? 'يشمل بانتظار التأكيد' : 'مؤكد فقط' }}</span>
            </div>
        </div>
    </x-slot:head>

    <section data-part="cards">
        <h5>الملخص</h5>
        <table class="tbl" border="1" cellpadding="4" style="width:100%;border-collapse:collapse">
            <tbody>
                <tr><td>المقبوض المؤكد</td><td class="num">{{ Money::format($report['cards']['received']) }}</td><td>بانتظار التأكيد</td><td class="num">{{ Money::format($report['cards']['pending']) }}</td></tr>
                <tr><td>المدفوع</td><td class="num">{{ Money::format($report['cards']['paid']) }}</td><td>صافي الحركة النقدية</td><td class="num">{{ Money::format($report['cards']['net']) }}</td></tr>
                <tr><td>ربح الحجوزات للفترة</td><td class="num">{{ Money::format($report['cards']['profit']) }}</td><td>المستحقات المفتوحة</td><td class="num">{{ Money::format($report['cards']['openPayables']) }}</td></tr>
            </tbody>
        </table>
    </section>

    @foreach ([
        ['key' => 'revenue', 'title' => 'المقبوض حسب النوع'],
        ['key' => 'payables', 'title' => 'المدفوع حسب النوع'],
    ] as $part)
        @php($section = $report['sections'][$part['key']])
        <section data-split="rows" data-part="{{ $part['key'] }}">
            <h5>{{ $part['title'] }}</h5>
            <table class="tbl" border="1" cellpadding="3" style="width:100%;border-collapse:collapse">
                <thead>
                    <tr><th>النوع</th>@foreach ($section['branches'] as $name)<th>{{ $name }}</th>@endforeach<th>الإجمالي</th></tr>
                </thead>
                <tbody>
                    @foreach ($section['groups'] as $g)
                        <tr>
                            <td>{{ $g['label'] }}</td>
                            @foreach ($g['cells'] as $cell)<td class="num">{{ money($cell['fils']) }}</td>@endforeach
                            <td class="num"><b>{{ money($g['total']) }}</b></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endforeach

    <section data-split="rows" data-part="methods">
        <h5>حسب طريقة الدفع</h5>
        <table class="tbl" border="1" cellpadding="3" style="width:100%;border-collapse:collapse">
            <thead><tr><th>الطريقة والفرع</th><th>المقبوض</th><th>المدفوع</th><th>الصافي</th></tr></thead>
            <tbody>
                @forelse ($report['sections']['methods']['rows'] as $r)
                    <tr>
                        <td>{{ $r['label'] }}</td>
                        <td class="num">{{ money($r['received']['fils']) }}</td>
                        <td class="num">{{ money($r['paid']['fils']) }}</td>
                        <td class="num">{{ money($r['net']['fils']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">لا توجد حركات في هذه الفترة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section data-part="cancelled">
        <h5>الحركات الملغاة (للعلم، لا تدخل الأرقام)</h5>
        <p>عدد الحركات الملغاة: <span class="num">{{ $report['sections']['cancelled']['count'] }}</span> · مجموعها: <span class="num">{{ money($report['sections']['cancelled']['fils']) }}</span></p>
    </section>

    <section data-split="rows" data-part="profit">
        <h5>ربح الحجوزات</h5>
        <table class="tbl" border="1" cellpadding="3" style="width:100%;border-collapse:collapse">
            <thead>
                <tr>
                    <th>رقم الحجز</th><th>التاريخ</th><th>النوع</th><th>السعر النهائي</th><th>الغرامات</th>
                    <th>فري لانسرز</th><th>مدفوعات خارجية</th><th>مخزون خارجي</th><th>منتجات</th><th>خصم النقاط</th><th>الربح</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['sections']['profit']['rows'] as $r)
                    <tr>
                        <td class="num">{{ $r['number'] }}</td>
                        <td class="num">{{ $r['date'] }}</td>
                        <td>{{ $r['type'] }}</td>
                        <td class="num">{{ money($r['price']) }}</td>
                        <td class="num">{{ money($r['fines']) }}</td>
                        <td class="num">{{ money($r['team']) }}</td>
                        <td class="num">{{ money($r['extpay']) }}</td>
                        <td class="num">{{ money($r['ext']) }}</td>
                        <td class="num">{{ money($r['prod']) }}</td>
                        <td class="num">{{ money($r['points']) }}</td>
                        <td class="num"><b>{{ money($r['profit']) }}</b></td>
                    </tr>
                @endforeach
                @if ($report['sections']['profit']['rows'] !== [])
                    <tr><td colspan="10"><b>الإجمالي</b></td><td class="num"><b>{{ money($report['sections']['profit']['total']) }}</b></td></tr>
                @endif
            </tbody>
        </table>
    </section>
</x-print-pages>
