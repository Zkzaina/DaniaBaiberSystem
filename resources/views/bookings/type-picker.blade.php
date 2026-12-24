{{-- BKG-02 · حجز جديد: اختيار النوع (US-030), a window from the bottom on a phone, as the prototype. A date passed from
     a calendar day (?date=yyyy-mm-dd, CAL-02) and a customer from CUS-01/CUS-03 (?customer=id) go on to the form. «×» or a tap outside closes it without creating anything. --}}
@php
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('date')) ? request('date') : null;
    $customer = ctype_digit((string) request('customer')) ? (int) request('customer') : null;
    $pass = array_filter(['date' => $date, 'customer' => $customer]);
    $back = url()->previous() !== url()->current() && str_starts_with(url()->previous(), url('/')) ? url()->previous() : url('/');
    $cards = [
        ['event', route('bkg03.new', $pass), 'مناسبة', 'عرس، حنة، خطوبة… مع البنود والفريق والتنظيمات', 'drum'],
        ['henna', route('bkg04.new', $pass), 'رسم حنة', 'تسجيل سريع لرسم حنة في الفرع أو خارجه', 'hand'],
        ['rental', route('bkg05.new', $pass), 'تأجير أغراض', 'أغراض من المخزون أو من مورد مع موعد استلام وإرجاع', 'box'],
        ['sale', route('bkg06.new', $pass), 'بيع منتجات', 'منتجات جاهزة أو حسب الطلب', 'gift'],
    ];
@endphp
<x-layouts.app title="حجز جديد" screen="BKG-02">
    <div class="ov sheet" data-type-window x-data x-on:click.self="location.href = @js($back)" x-on:keydown.escape.window="location.href = @js($back)">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="bkg02-title">
            <div class="mdl-h">
                <h2 id="bkg02-title">نوع الحجز</h2>
                <a class="ib" href="{{ $back }}" data-close aria-label="إغلاق"><x-icon name="close" /></a>
            </div>
            <div class="mdl-b">
                <div style="display:grid;gap:10px">
                    @foreach ($cards as [$type, $url, $label, $desc, $icon])
                        <a class="card tcard t-{{ $type }}" href="{{ $url }}" data-type="{{ $type }}">
                            <x-icon :name="$icon" />
                            <span class="grow"><b>{{ $label }}</b><br><span class="small muted">{{ $desc }}</span></span>
                            <x-icon name="back" />
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>