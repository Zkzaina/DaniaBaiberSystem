{{-- «350 د.أ», «ابتداءً من 350 د.أ», or for «إخفاء» the question «اسألنا عن السعر» on WhatsApp (BR-171, 6.16).
     order: on the item's own page (WEB-06 #5) the question names the item and goes to the chosen branch. --}}
@props(['page', 'item', 'order' => false])
@if ($price = $page->price($item))
    <span {{ $attributes->class(['wprice']) }} data-price>{{ $price }}</span>
@elseif ($href = $order ? $page->order() : $page->whatsapp())
    <a {{ $attributes->class(['wprice', 'ask']) }} href="{{ $href }}" target="_blank" rel="noopener" @if ($order) data-order @endif>{{ $page->t('ask_price') }}</a>
@else
    <span {{ $attributes->class(['wprice']) }}>{{ $page->t('ask_price') }}</span>
@endif
