{{--
    «واتساب غير مربوط»: one line on top of every inner screen while no provider is connected (Zeina, 31-12-2026). The system
    still writes each message in the log and shows it «أُرسلت», but nothing reaches anyone, so the staff must know.
    It goes by itself once WHATSAPP_DRIVER is «meta».
--}}
@if (\App\Messaging\MetaTemplates::notice())
    <div class="wabar" role="note" data-wa-bar>واتساب غير مربوط: الرسائل لا تُرسل.</div>
@endif
