{{--
    «بيانات تجريبية»: one line on top of every inner screen while demo bookings are in the database (Zeina, 31-12-2026).
    A real server holds none, so it never shows there; if it does, demo data was put on it by mistake.
--}}
@if (\App\Support\DemoData::present())
    <div class="demobar" role="note" data-demo-bar>بيانات تجريبية: الحجوزات والعملاء والحسابات هنا للتجربة فقط.</div>
@endif
