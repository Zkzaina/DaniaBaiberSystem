{{-- Photo upload field (FSD CMP-06), styled as the prototype: «الكاميرا» and «المعرض», thumbnails with
     an upload progress bar, a tap opens the photo large, «×» deletes it after C-003.
     For a Livewire component that uses App\Livewire\Concerns\WithPhotos:
     <x-photos field="photos" label="الصور" :items="$this->photoItems('photos')" />
     live: each photo is saved as soon as it is uploaded (US-056), so adding and deleting stop with no connection; heading: the label is the title of its section.
     max: up to 10 photos per field (a screen may allow more, see WithPhotos::photoLimit). taken: photos of the field shown elsewhere, as SET-12's gallery list. HEIC cannot be shown in most browsers, so its thumbnail shows «HEIC». --}}
@props(['field', 'label', 'items' => [], 'max' => \App\Support\Photos::MAX_PER_FIELD, 'required' => false, 'taken' => 0, 'hint' => null, 'live' => false, 'heading' => false])
<div {{ $attributes->class(['f']) }} data-photos="{{ $field }}" data-max="{{ $max }}" @if ($taken) data-taken="{{ $taken }}" @endif>
    @if ($heading)
        <h3 id="{{ $field }}-label">{{ $label }}@if ($hint) <span class="small muted">{{ $hint }}</span>@endif</h3>
    @else
        <div @class(['lbl', 'req' => $required]) id="{{ $field }}-label">{{ $label }}@if ($hint) <span class="small muted">{{ $hint }}</span>@endif</div>
    @endif
    <div class="ph6" role="group" aria-labelledby="{{ $field }}-label">
        @foreach ($items as $i => $item)
            <div class="t" data-photo wire:key="{{ $field }}-{{ $i }}-{{ md5((string) $item['url'].$item['label']) }}">
                @if ($item['url'])
                    <img src="{{ $item['url'] }}" alt="صورة {{ $i + 1 }}" data-zoom loading="lazy">
                @else
                    <div class="noprev">{{ $item['label'] }}</div>
                @endif
                <button type="button" class="x" data-del="{{ $i }}" aria-label="حذف" @if ($live) data-save @endif>×</button>
            </div>
        @endforeach
        <div class="ph-pending" wire:ignore></div>
        @if (count($items) + $taken < $max)
            <label class="add" for="{{ $field }}-camera"><x-icon name="camera" />الكاميرا</label>
            <label class="add" for="{{ $field }}-gallery"><x-icon name="image" />المعرض</label>
        @endif
    </div>
    <input id="{{ $field }}-camera" type="file" accept="image/*" capture="environment" hidden data-photo-input @if ($live) data-save @endif>
    <input id="{{ $field }}-gallery" type="file" accept="image/jpeg,image/png,image/heic,image/heif,image/webp,.heic,.heif" multiple hidden data-photo-input @if ($live) data-save @endif>
    <div class="ferr" id="{{ $field }}-error" role="alert">{{ $errors->first($field) }}</div>
</div>
