<table>
    <thead><tr><th>#</th><th>الاسم</th><th>الرقم</th><th>المبلغ</th></tr></thead>
    <tbody>
        @for ($i = 1; $i <= $rows; $i++)
            <tr><td class="num">{{ $i }}</td><td>فاطمة الخطيب</td><td class="num">079 123 4567</td><td class="num">{{ money(1500500) }}</td></tr>
        @endfor
    </tbody>
</table>