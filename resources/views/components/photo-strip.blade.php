{{-- Saved photos to look at only (prototype IX.photoStrip): small squares, and a tap opens the photo large («معاينة الصورة»).
     HEIC cannot be shown in most browsers, so its square says «HEIC», as in the upload field.
     Usage: <x-photo-strip :photos="$task->photos" /> with App\Models\Media rows. --}}
@props(['photos'])
<div {{ $attributes->class(['ph6', 'ro']) }} data-photo-strip>
    @foreach ($photos as $i => $photo)
        @php($type = strtoupper(pathinfo($photo->path, PATHINFO_EXTENSION)))
        <button type="button" class="t" x-data x-on:click="Dania.zoomPhoto(@js($photo->url()))" aria-label="تكبير صورة {{ $i + 1 }}" data-strip-photo="{{ $photo->id }}">
            @if (in_array($type, ['HEIC', 'HEIF'], true))
                <span class="noprev">{{ $type }}</span>
            @else
                <img src="{{ $photo->url() }}" alt="" loading="lazy">
            @endif
        </button>
    @endforeach
</div>
