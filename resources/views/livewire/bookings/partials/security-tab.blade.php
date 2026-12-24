{{-- BKG-07 «التأمين والغرامات» (US-048b), as the prototype's PANE.sec. The security card comes with US-038 (BKG-11)
     and the fines list with US-039 (BKG-12): until then the FSD empty texts, with «تسجيل تأمين» and «+ غرامة» opening
     their «قيد البناء» windows when the status allows them (FSD 6.1.1). --}}
@php
    use App\Livewire\Bookings\BookingPage;
@endphp
<div data-security>
    <h4>التأمين</h4>
    <p class="muted" data-empty="security">لا يوجد تأمين.</p>
    @if (BookingPage::can($b, 'security'))
        <a class="btn sm" data-act="secadd" href="{{ route('bkg11', $b->id) }}"><x-icon name="plus" /> تسجيل تأمين</a>
    @endif

    <h4>الغرامات</h4>
    @if (BookingPage::can($b, 'fine'))
        <div class="row" style="justify-content:flex-end;margin-bottom:6px">
            <a class="btn sm" data-act="fine" href="{{ route('bkg12', $b->id) }}"><x-icon name="plus" /> غرامة</a>
        </div>
    @endif
    <p class="muted" data-empty="fines">لا توجد غرامات.</p>
</div>
