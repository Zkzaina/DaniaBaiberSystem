{{--
    FRL-03 · «طباعة الكشف» (US-022, CMP-12), as the prototype: the filtered lines of a freelancer's statement. The paper may
    be given to him, so it holds nothing about the customer (A-63): only the booking's number, its day and its event type.
--}}
@php
    use App\Livewire\Freelancers\FreelancerPage;
@endphp
<table style="font-size:12px" data-statement>
    <thead>
        <tr><th>تاريخ المناسبة</th><th>رقم الحجز</th><th>نوع المناسبة</th><th>الدور</th><th>المبلغ</th><th>الحالة</th><th>الدفع</th></tr>
    </thead>
    <tbody>
        @foreach ($lines as $p)
            <tr>
                <td>{{ FreelancerPage::day($p) ?? '—' }}</td>
                <td><span dir="ltr">{{ $p->booking?->number ?? '—' }}</span></td>
                <td>{{ $p->booking?->eventType?->name ?? '—' }}</td>
                <td>{{ $p->assignment?->role?->name ?? '—' }}</td>
                <td>{{ money((int) $p->amount_fils) }}</td>
                <td>{{ __('statuses.payable.'.$p->status->value) }}</td>
                <td>{{ FreelancerPage::paidText($p) ?? '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
