{{-- INV-05 · المخزون الخارجي (US-028), as the prototype: «تصدير», then the supplier items of the bookings (a table on a computer,
     cards on a phone), each with the buttons its state allows. The supplier opens SUP-03 and the number opens BKG-07. --}}
@php
    use App\Livewire\Bookings\BookingPage;
    use App\Livewire\Suppliers\ExternalStockPage;
    use App\Support\AmmanTime;
    use App\Support\SupplierItems;
    $list = $this->listView();
@endphp
<div>
    <div class="ph">
        <h2>المخزون الخارجي</h2>
        <div class="bar"><x-list.export /></div>
    </div>

    <x-list :list="$list" placeholder="الغرض أو المورد أو رقم الحجز" empty-text="لا توجد أغراض من موردين.">
        {{-- «relative»: the hidden title of the last column stays in this box, instead of widening the page --}}
        <div class="card scroll only-desk" style="position:relative">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="supplier" label="المورد" sortable />
                        <x-list.th :list="$list" key="item" label="الغرض" />
                        <x-list.th :list="$list" key="qty" label="الكمية" />
                        <x-list.th :list="$list" key="booking" label="الحجز" sortable />
                        <x-list.th :list="$list" key="cost" label="التكلفة" sortable />
                        <x-list.th :list="$list" key="price" label="السعر على الزبون" sortable />
                        <x-list.th :list="$list" key="pickup" label="موعد الاستلام" sortable />
                        <x-list.th :list="$list" key="back" label="موعد الإرجاع" sortable />
                        <x-list.th :list="$list" key="status" label="الحالة" />
                        <x-list.th :list="$list" key="confirmed" label="تأكيد المورد" />
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $i)
                        <tr data-row="{{ $i->id }}" wire:key="r{{ $i->id }}">
                            <td>@if ($i->supplier)<a class="lnk" href="{{ route('sup03', $i->supplier_id) }}">{{ $i->supplier->name }}</a>@else — @endif</td>
                            <td><b>{{ $i->name_snapshot }}</b>@if (SupplierItems::isLate($i)) <span class="bd tg-late">متأخر</span>@endif</td>
                            <td class="num">{{ $i->qty }}</td>
                            <td><a class="lnk num" dir="ltr" href="{{ route('bkg07', $i->booking_id) }}">{{ $i->booking->number }}</a>
                                <div class="small muted">{{ $i->booking->list_at ? AmmanTime::date($i->booking->list_at) : 'بلا موعد' }}</div></td>
                            <td class="num">{{ money((int) $i->cost_total) }}</td>
                            <td class="num">{{ money((int) $i->total_fils) }}</td>
                            <td class="num">{{ ExternalStockPage::moment($i->supplier_receive_at) }}</td>
                            <td class="num">{{ ExternalStockPage::moment($i->supplier_return_at) }}</td>
                            <td><span class="bd {{ ExternalStockPage::BADGE[SupplierItems::status($i)] }}" data-status>{{ BookingPage::EXTERNAL_STATUS[SupplierItems::status($i)] }}</span></td>
                            <td data-confirmed>@if ($i->supplier_confirmed_at)<span class="bd st-ok">مؤكد</span>@else<x-badge group="tag" status="unconf" />@endif</td>
                            <td><div class="row" style="gap:4px;flex-wrap:nowrap">@include('livewire.suppliers.partials.external-acts')</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="only-mob">
            @foreach ($this->listCards as $i)
                <article class="card bcard" data-card="{{ $i->id }}" wire:key="c{{ $i->id }}">
                    <div class="row">
                        <b>{{ $i->name_snapshot }} × {{ $i->qty }}</b><span class="grow"></span>
                        <span class="bd {{ ExternalStockPage::BADGE[SupplierItems::status($i)] }}" data-status>{{ BookingPage::EXTERNAL_STATUS[SupplierItems::status($i)] }}</span>
                    </div>
                    <div class="small">{{ $i->supplier?->name ?? '—' }} · <span class="num" dir="ltr">{{ $i->booking->number }}</span>
                        @unless ($i->supplier_confirmed_at)<x-badge group="tag" status="unconf" />@endunless
                        @if (SupplierItems::isLate($i))<span class="bd tg-late">متأخر</span>@endif</div>
                    <div class="small muted num">استلام {{ ExternalStockPage::moment($i->supplier_receive_at) }} · إرجاع {{ ExternalStockPage::moment($i->supplier_return_at) }}</div>
                    <div class="row" style="gap:6px;flex-wrap:wrap;margin-top:4px">@include('livewire.suppliers.partials.external-acts')</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
