{{-- SET-06 «معاينة العقد» (US-014): a simple contract with sample data and the shared terms block, showing the text as
     typed (not saved). US-052 builds the real DOC-01 around the same <x-contract-terms />. No costs, freelancer
     dues or supplier names (BR-071). --}}
<style>
    .kv2 { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 16px; }
    .kv2 span { color: #777; margin-inline-end: 6px; }
    .doc h4 { text-align: center; font-size: 18px; margin: 0 0 6px; }
    .doc h5 { font-size: 14px; color: #771d36; margin: 14px 0 6px; }
    .sig { display: flex; justify-content: space-between; margin-top: 48px; }
    .sig div { width: 40%; border-top: 1px solid #999; padding-top: 6px; text-align: center; }
</style>
<div class="doc" data-sample>
    <h4>عقد حجز</h4>
    <h5>بيانات العميل</h5>
    <div class="kv2">
        <div><span>الاسم</span><b>اسم العميلة</b></div>
        <div><span>رقم الهاتف</span><b class="num" dir="ltr">079 000 0000</b></div>
    </div>
    <h5>بيانات الحجز</h5>
    <div class="kv2">
        <div><span>نوع الحجز</span><b>مناسبة</b></div>
        <div><span>نوع المناسبة</span><b>{{ $eventType }}</b></div>
        <div><span>التاريخ</span><b class="num">{{ $date }}</b></div>
        <div><span>الوقت</span><b>{{ $time }}</b></div>
    </div>
    <x-contract-terms :terms="$terms" />
    <div class="sig"><div>توقيع العميل</div><div>عن دانيا بيبرس</div></div>
</div>
