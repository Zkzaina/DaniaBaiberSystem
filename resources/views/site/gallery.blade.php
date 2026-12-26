{{-- WEB-07 · المعرض (US-073), as the prototype: the photos of SET-12 in their order, two in a row on a phone and four on a
     computer, under «الكل» and a tab for every category that has a photo. The tabs and «عرض المزيد» open the same page again,
     as in the lists. A tap opens the photo enlarged with its caption; the arrows there go through all the photos of the tab,
     those that «عرض المزيد» has not added yet too. --}}
<x-layouts.site :page="$page">
    <section class="wsec">
        <x-site.heading level="1">{{ $page->t('pages.WEB-07') }}</x-site.heading>

        @if ($photos === [])
            <x-site.empty :page="$page" />
        @else
            @php($address = fn (string $tab, array $query = []) => $page->url('WEB-07', ($tab === 'all' ? [] : ['cat' => $tab]) + $query))
            <nav class="wtabs" aria-label="{{ $page->t('pages.WEB-07') }}">
                @foreach ($tabs as $tab => $name)
                    <a href="{{ $address($tab) }}" @class(['chip2', 'on' => $tab === $chosen]) data-cat="{{ $tab }}" @if ($tab === $chosen) aria-current="page" @endif>{{ $name }}</a>
                @endforeach
            </nav>
            <div class="ggrid" x-data>
                @foreach (array_slice($photos, 0, $shown) as [$url, $caption])
                    <button type="button" class="arch" data-zoom="{{ $loop->index }}" aria-label="{{ $caption !== '' ? $caption : $page->t('photo', ['number' => $loop->iteration]) }}"
                        @if ($loop->index > 0 && $loop->index % \App\Http\Controllers\WebsiteController::MORE === 0) id="item-{{ $loop->iteration }}" @endif
                        x-on:click="$dispatch('enlarge', {{ $loop->index }})"><x-site.photo :url="$url" :alt="$caption" sizes="(max-width: 900px) calc(45vw - 7px), 290px" /></button>
                @endforeach
            </div>
            @if ($more)
                <div class="center"><a href="{{ $address($chosen, ['show' => $more]) }}#item-{{ $shown + 1 }}" class="wbtn o" data-more rel="nofollow">{{ $page->t('more') }}</a></div>
            @endif
        @endif
    </section>

    @if ($photos !== [])
        <x-site.enlarged :page="$page" :photos="$photos" />
    @endif
</x-layouts.site>
