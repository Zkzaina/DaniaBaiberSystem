{{--
    RPT-03 · the days of the period (US-078): one heading per day with its booking count, then one table of its bookings.
    Used on the screen and in the print (the print engine splits a data-split="rows" section between pages).
    Days with no booking are not in $days (BR-144), and nothing here shows a price or a cost (BR-071).
--}}
@php
    use App\Support\AmmanTime;
@endphp
@foreach ($days as $day)
    <section class="rday" data-day="{{ $day['date']->format('Y-m-d') }}" data-split="rows" style="margin-bottom:12px">
        <h5>{{ AmmanTime::dayLabel($day['date']) }} <span class="small muted">· {{ count($day['rows']) }} حجوزات</span></h5>
        <div class="scroll">
            <table class="tbl" border="1" cellpadding="3" style="width:100%;border-collapse:collapse">
                <thead>
                    <tr>
                        <th>الوقت</th><th>رقم الحجز</th><th>النوع</th><th>العميل</th><th>المكان</th>
                        <th>الفرع</th><th>الكوشة أو الباقة</th><th>الفريق (معيّن/غير مؤكد)</th><th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($day['rows'] as $r)
                        <tr data-booking="{{ $r['number'] }}">
                            <td class="num">{{ $r['time'] }}</td>
                            <td class="num" dir="ltr"><a href="{{ route('bkg07', $r['bookingId']) }}">{{ $r['number'] }}</a></td>
                            <td>{{ $r['type'] }}@if ($r['event'] !== '') · {{ $r['event'] }}@endif</td>
                            <td>{{ $r['customer'] }}</td>
                            <td>{{ $r['place'] }}</td>
                            <td>{{ $r['branch'] }}</td>
                            <td>{{ $r['items'] }}</td>
                            <td class="num">{{ $r['team'] }}/{{ $r['unconfirmed'] }}</td>
                            <td>{{ $r['status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endforeach
