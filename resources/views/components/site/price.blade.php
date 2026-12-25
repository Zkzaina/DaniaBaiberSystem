{{-- «350 د.أ», «ابتداءً من 350 د.أ», or for «إخفاء» the question «اسألنا عن السعر» on WhatsApp (BR-171, 6.16). --}}
@props(['page', 'item'])
@if ($price = $page->price($item))
    <span class="wprice" data-price>{{ $price }}</span>
@elseif ($href = $page->whatsapp())
    <a class="wprice ask" href="{{ $href }}" target="_blank" rel="noopener">{{ $page->t('ask_price') }}</a>
@else
    <span class="wprice">{{ $page->t('ask_price') }}</span>
@endif
