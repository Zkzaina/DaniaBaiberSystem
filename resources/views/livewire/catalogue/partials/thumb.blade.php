{{-- A catalogue row's thumbnail (its first photo), or the rose when it has none, as the prototype. --}}
@php($url = $row->thumb_id ? route('media.show', $row->thumb_id) : null)
<span @class(['thumb', 'pic' => $url, 'big' => $big ?? false]) @if ($url) style="background-image:url('{{ $url }}')" @endif aria-hidden="true"></span>
