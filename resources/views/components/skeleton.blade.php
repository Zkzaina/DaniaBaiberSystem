{{-- Loading state (FSD §6.0 CMP-04): grey blocks in the shape of the content.
     Usage: <x-skeleton rows="4" height="70" wire:loading /> --}}
@props(['rows' => 4, 'height' => 70])
<div {{ $attributes }} data-state="loading" aria-busy="true" aria-label="جارٍ التحميل">
    @for ($i = 0; $i < (int) $rows; $i++)
        <div class="skel" style="height: {{ (int) $height }}px"></div>
    @endfor
</div>
