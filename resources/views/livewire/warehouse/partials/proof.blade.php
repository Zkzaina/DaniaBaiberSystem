{{-- The photos, the note and the confirm bar of a warehouse job, for a component with ConfirmsWithPhotos: WH-02 (US-056) and
     WH-03 (US-057), then WH-05 (US-059). As the prototype's taskPage.
     live: he can still work on it, otherwise the photos and the note are there to look at. photosTitle; photosHint: a line under
     the photos; saved and savedNote: the photos and the note of the row. noteHint. bar: whether the confirm bar shows. ok: the
     button; ask: the question it asks first; wait: why it cannot be confirmed yet, although he can already add photos. --}}
<section class="card fsec proof">
    @if ($live)
        <x-photos field="photos" :label="$photosTitle" hint="صورة واحدة على الأقل، حتى 10" heading live :items="$this->photoItems('photos')" />
    @else
        <h3>{{ $photosTitle }} <span class="small muted">صورة واحدة على الأقل، حتى 10</span></h3>
        @if ($saved->isNotEmpty())
            <x-photo-strip :photos="$saved" />
        @else
            <p class="muted small" data-no-photos>لا توجد صور.</p>
        @endif
    @endif
    @isset($photosHint)<p class="hint" data-photos-hint>{{ $photosHint }}</p>@endisset
</section>

<section class="card fsec">
    <h3 id="note-label">ملاحظة</h3>
    @if ($live)
        <div @class(['f', 'bad' => $errors->has('note')]) style="margin-bottom:0">
            <textarea id="note" class="in" rows="2" maxlength="255" wire:model.live.blur="note" aria-labelledby="note-label" aria-describedby="note-hint note-error"></textarea>
            <p class="hint" id="note-hint">{{ $noteHint }}</p>
            <div class="ferr" id="note-error" role="alert">{{ $errors->first('note') }}</div>
        </div>
    @else
        <p data-note>{{ $savedNote ?: '—' }}</p>
    @endif
</section>

@if ($bar)
    <div class="fbar">
        <span class="grow small muted" data-hint>{{ $wait ?? ($live && $saved->isEmpty() ? msg('E-502') : '') }}</span>
        <div class="btns">
            {{-- not while a photo is still on its way: it would arrive after the confirmation --}}
            <button type="button" class="btn" data-confirm-job data-save @disabled(! $live || $saved->isEmpty() || isset($wait))
                    x-on:click="document.querySelector('[data-uploading]') || Dania.confirm({ code: @js($ask), title: @js($ok), then: () => $wire.confirm() })">{{ $ok }}</button>
        </div>
    </div>
@endif
