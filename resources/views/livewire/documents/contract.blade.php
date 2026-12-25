{{-- DOC-01 · معاينة العقد وطباعته (US-052), as the prototype: the contract on its A4 pages, under «طباعة» and «تنزيل PDF».
     W-701 above it while there are no terms to print. E-904 when the booking does not exist or was deleted. --}}
<div>
    @if ($sheet === null)
        <x-state kind="notfound" />
    @else
        <x-doc-page :sheet="$sheet" note="A4 عمودي" :warn="$warn" />
    @endif
</div>
