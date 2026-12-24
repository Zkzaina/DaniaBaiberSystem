{{-- A WH-06 row's thumbnail (US-058): its first photo, which opens large on a tap («معاينة الصورة» with «×», as the
     prototype's zoom), or the rose when it has none. --}}
@php($url = $row->thumbUrl())
@if ($url)
    <button type="button" class="zoomb" x-data x-on:click="Dania.zoomPhoto(@js($url))" aria-label="صورة {{ $row->name }}" data-zoom-photo="{{ $row->row_key }}">
        <span @class(['thumb', 'pic', 'big' => $big ?? false]) style="background-image:url('{{ $url }}')" aria-hidden="true"></span>
    </button>
@else
    <span @class(['thumb', 'big' => $big ?? false]) aria-hidden="true"></span>
@endif
