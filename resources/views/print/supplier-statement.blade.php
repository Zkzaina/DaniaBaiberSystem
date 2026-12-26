{{--
    SUP-03 · «طباعة الكشف» (US-032, CMP-12): the lines of the period of a supplier's statement, with its three figures.
    It holds the supplier's name and the bookings' and orders' numbers only; nothing about a customer.
--}}
@php
    use App\Livewire\Suppliers\SupplierStatementPage;
@endphp
<p style="font-size:12px"><b>{{ $supplier->name }}</b> · المستحق {{ money($figures['due']) }} · المدفوع {{ money($figures['paid']) }} · المتبقي {{ money($figures['remaining']) }}</p>
<table style="font-size:12px" data-statement>
    <thead>
        <tr><th>التاريخ</th><th>البيان</th><th>المستحق</th><th>المدفوع</th><th>الرصيد بعد الحركة</th></tr>
    </thead>
    <tbody>
        @foreach ($lines as $r)
            <tr>
                <td>{{ SupplierStatementPage::day($r['day']) }}</td>
                <td>{{ $r['text'] }}@if ($r['method']) · {{ $r['method'] }}@endif</td>
                <td>{{ $r['due'] !== null ? money($r['due']) : '' }}</td>
                <td>{{ $r['paid'] !== null ? money($r['paid']) : '' }}</td>
                <td>{{ money($r['balance']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
