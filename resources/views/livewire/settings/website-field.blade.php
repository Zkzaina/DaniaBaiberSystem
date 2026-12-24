{{-- SET-12: one text field in Arabic and English (form.{path}.ar / .en); only the language chosen in «عربي» /
     «English» shows (x-show on the page's `lang`). An empty English field shows its Arabic text on the site (A-94). --}}
@foreach (['ar' => 'عربي', 'en' => 'English'] as $code => $langName)
    @php($key = "form.$path.$code")
    <div x-show="lang === '{{ $code }}'" @if ($code === 'en') x-cloak @endif>
        <x-field :name="$key" :required="$required && $code === 'ar'" :label="$label.' ('.$langName.')'">
            @if ($rows)
                <textarea id="{{ $key }}" class="in" rows="{{ $rows }}" maxlength="{{ $max }}" @if ($code === 'en') dir="ltr" @endif
                          wire:model.live.debounce.400ms="{{ $key }}" aria-describedby="{{ $key }}-error"></textarea>
            @else
                <input id="{{ $key }}" class="in" maxlength="{{ $max }}" @if ($code === 'en') dir="ltr" @endif
                       wire:model.live.debounce.400ms="{{ $key }}" aria-describedby="{{ $key }}-error">
            @endif
        </x-field>
    </div>
@endforeach
