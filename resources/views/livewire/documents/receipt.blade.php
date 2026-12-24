{{-- DOC-02 · إيصال قبض (US-053), as the prototype: the half-page receipt on its A4 sheet, under «طباعة» and «تنزيل PDF».
     E-904 when the payment does not exist or has no receipt. --}}
<div>
    @if ($sheet === null)
        <x-state kind="notfound" />
    @else
        <x-doc-page :sheet="$sheet" note="نصف A4 أفقي على ورقة A4" />
    @endif
</div>
