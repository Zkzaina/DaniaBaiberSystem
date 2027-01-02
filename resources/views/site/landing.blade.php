{{--
    WEB-01 with its landing front («صفحة الهبوط», 30-12-2026): Zeina's «Cinematic» landing page in place of the classic front, while
    SET-12 «صفحة الهبوط» has it switched on. Its data comes from App\Support\WebsiteLanding::for(). A page of its own, outside
    <x-layouts.site>: its styles are css/dania-landing.css and its script js/dania-landing.js, with no Alpine and no Livewire.
    In the design's order: the front with the film, «مشاهد الحكاية», «خدماتنا», «أفكار الديكور», the henna studio, the
    packages with their details, the request, the branches. A part that is switched off or has nothing to show is not drawn.
    The menu holds the parts of this page, then the website's other pages that no part stands for (WebsiteLanding::menuPages());
    the foot links every other page of the website (WEB-02 to WEB-08).
    The request sends nothing to the system (A-95): the script writes a WhatsApp message for the chosen branch (BR-172).
--}}
@php
    use App\Support\WebsitePhotos;
    use Illuminate\Support\HtmlString;

    $ar = $page->lang === 'ar';
    $arrow = $ar ? '←' : '→';
    $text = fn (string $path) => $page->text(data_get($landing, $path));
    // the line drawings of the design; «flip» turns one that points forward in Arabic
    $drawings = [
        'hand' => '<path d="M14 36v-5L5 20q-2-4 2-4l5 5V8q0-5 4-2v10V5q1-5 5-2v13V6q1-4 5-1v12V10q3-4 4 0v12q0 5-3 10v4ZM21 19l4 4-4 4-4-4zM18 32h5M34 15l1 3 3 1-3 1-1 3-1-3-3-1 3-1z"/>',
        'crown' => '<path d="M7 12l7 8 6-13 6 13 7-8-4 17H11zM11 33h18M20 19l3 4-3 3-3-3z"/><circle cx="6" cy="9" r="2"/><circle cx="34" cy="9" r="2"/><circle cx="20" cy="5" r="2"/>',
        'ring' => '<path d="M14 13a12 12 0 1 0 12 0M15 16a9 9 0 1 0 10 0M12 7l3-4h10l3 4-8 9zM12 7h16M18 3l-2 4 4 9 4-9-2-4M6 6v6m-3-3h6M34 10v6m-3-3h6"/>',
        'cake' => '<path d="M3 35h34M7 34V22h26v12M11 22v-7h18v7M18 15V9h4v6M20 2q-5 6 0 6 4 0 0-6M7 26q4 6 9 0 4 6 8 0 5 6 9 0M6 7v5m-2-2h4M34 11v5m-2-2h4"/>',
        'menu' => '<path d="M5 10h30M5 20h30M5 30h30"/>',
        'down' => '<path d="M9 15l11 11 11-11"/>',
        'forward' => '<path d="M34 20H6l10-10M6 20l10 10"/>',
        'calendar' => '<path d="M5 9h30v26H5zM5 16h30M12 5v8m16-8v8M15 25l4 4 7-8"/>',
    ];
    $icon = fn (string $name, string $class = '') => new HtmlString('<svg'.($class ? ' class="'.$class.'"' : '').' viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.55" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">'.$drawings[$name].'</svg>');
    $price = fn ($package) => $page->price($package) ?? $page->t('ask_price');
    $asIs = $page->t('landing.tone_as_is');
    $chosenShot = $packages->isNotEmpty() ? ($shots[$packages[$chosen]->id][0] ?? null) : null;
    // a tile opens the part a visitor asks from: the packages, else the request, else the branches
    $ask = $packages->isNotEmpty() ? 'packages' : ($booking ? 'booking' : 'contact');
@endphp
<!DOCTYPE html>
<html lang="{{ $page->lang }}" dir="{{ $page->direction() }}">
<head>
    @include('site.head')
    <meta name="theme-color" content="#771d36">
    <link rel="stylesheet" href="{{ asset('css/dania-landing.css') }}?v={{ filemtime(public_path('css/dania-landing.css')) }}">
    @if ($film && $film['video'] && $film['poster'])
        {{-- the film's first picture is the largest thing of the first view, so it is asked for at once; the film itself is not (see the script) --}}
        <link rel="preload" as="image" href="{{ $film['poster'] }}" fetchpriority="high">
    @endif
</head>
<body data-screen="{{ $page->screen }}" data-front="landing">
    @include('site.preview-bar')

    <header>
        <a class="brand" href="#home"><img src="{{ WebsitePhotos::logo() }}" alt="" width="58" height="58">{{ $page->brand() }}</a>
        <button type="button" id="menu" class="outline" aria-controls="nav" aria-expanded="false">{{ $icon('menu') }}{{ $page->t('menu') }}</button>
        <nav id="nav" aria-label="{{ $page->t('menu') }}">
            @foreach ($nav as $part)
                @if ($part === 'contact' && $pages)
                    {{-- before the way to ask: the website's other pages that no part of this page stands for (Zeina, 01-01-2027).
                         Under «القائمة» they are entries like the others; in the row they open under «المزيد», which the row has
                         room for in both languages. Inside «معاينة الموقع» they stay in it. --}}
                    <div class="others">
                        <button type="button" id="more" aria-controls="morePages" aria-expanded="false">{{ $page->t('landing.more') }}{{ $icon('down') }}</button>
                        <div id="morePages">
                            @foreach ($pages as $screen)
                                <a href="{{ $page->url($screen) }}" data-go="{{ $screen }}">{{ $page->t('pages.'.$screen) }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
                <a href="#{{ $part }}" @class(['hot' => $part === 'studio', 'pill' => $part === 'contact'])>@if ($part === 'studio'){{ $icon('hand') }}@endif{{ $page->t('landing.nav.'.$part) }}</a>
            @endforeach
            <a href="{{ $page->inOtherLanguage() }}" class="lang" data-language hreflang="{{ $ar ? 'en' : 'ar' }}" lang="{{ $ar ? 'en' : 'ar' }}">{{ $page->t('other_language') }}</a>
        </nav>
    </header>

    <main>
        {{-- the front: SET-12 «الرئيسية» gives the title (on two lines, the second in wine) and its sentence --}}
        <section @class(['landing', 'solo' => ! $film]) id="home" data-section="home">
            <div class="intro">
                <div class="orn" aria-hidden="true"></div>
                @if ($eyebrow = $text('eyebrow'))
                    <p class="eyebrow" dir="auto">{{ $eyebrow }}</p>
                @endif
                <h1 dir="auto">{{ $title[0] }}@if ($title[1] !== '')<br><span>{{ $title[1] }}</span>@endif</h1>
                @if ($sub !== '')
                    <p class="sub" dir="auto">{{ $sub }}</p>
                @endif
                <div class="actions">
                    @if ($ideas->isNotEmpty())
                        <a class="btn" href="#works">{{ $page->t('landing.see_ideas') }}{{ $icon('forward', 'flip') }}</a>
                    @endif
                    @if ($booking)
                        <a class="btn outline" href="#booking">{{ $icon('calendar') }}{{ $page->t('landing.book') }}</a>
                    @else
                        {{-- with the request switched off, the way to ask is the WhatsApp button of the classic front --}}
                        <x-site.whatsapp class="btn outline" data-order :href="$page->whatsapp()">{{ $page->text($page->content('home')['cta'] ?? null) ?: $page->t('order') }}</x-site.whatsapp>
                    @endif
                </div>
                @if ($studio)
                    <a class="try" href="#studio">{{ $icon('hand') }}<span>{{ $page->t('landing.try_studio') }}</span></a>
                @endif
            </div>
            @if ($film)
                <figure class="dania-film">
                    <div class="frame">
                        @if ($film['video'])
                            {{-- the film is not loaded with the page (preload="none"): its first picture shows at once, and the script
                                 starts it when the page is all there and plays it only while it is on the screen (data-autoplay) --}}
                            <video @if ($film['poster']) poster="{{ $film['poster'] }}" @endif controls muted loop playsinline preload="none" data-autoplay aria-label="{{ $page->t('landing.film', ['brand' => $page->brand()]) }}" src="{{ $film['video'] }}"></video>
                        @else
                            <x-site.photo :url="$film['photo']" alt="" sizes="(max-width: 780px) 62vw, 352px" first />
                        @endif
                    </div>
                    @if ($caption = $text('film_caption'))
                        <figcaption dir="auto">{{ $caption }}</figcaption>
                    @endif
                </figure>
            @endif
        </section>
        <div class="cinema-progress" aria-hidden="true"></div>

        @if ($story->isNotEmpty())
            <section class="cinema-story" id="story" data-section="story">
                <div class="cinema-reveal">
                    @if ($eyebrow = $text('story.eyebrow'))
                        {{-- «latin» spaces its letters out, which would cut Arabic words apart --}}
                        <div @class(['eyebrow', 'latin' => ! preg_match('/\p{Arabic}/u', $eyebrow)]) dir="auto">{{ $eyebrow }}</div>
                    @endif
                    <h2 dir="auto">{{ $text('story.heading') }}</h2>
                    @if ($lead = $text('story.text'))
                        <p dir="auto">{{ $lead }}</p>
                    @endif
                </div>
                <div class="cinema-grid">
                    @foreach ($story as $shot)
                        @php
                            $caption = $page->text($shot['cap']);
                        @endphp
                        <div class="cinema-shot cinema-reveal" data-shot>
                            <x-site.photo :url="$shot['url']" :srcset="$shot['srcset'] ?? null" :alt="$caption" sizes="(max-width: 700px) 45vw, 290px" />
                            @if ($caption !== '')
                                <span><i>{{ sprintf('%02d', $loop->iteration) }}</i> / <bdi>{{ $caption }}</bdi></span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($tiles)
            <section id="services" data-section="services">
                <h2 class="heading" dir="auto">{{ $text('services_heading') }}</h2>
                <div @class(['servicegrid', 'one' => count($tiles) === 1]) style="--tiles:{{ count($tiles) }}">
                    @foreach ($tiles as [$drawing, $label])
                        <a href="#{{ $ask }}" data-tile>{{ $icon($drawing) }}<bdi>{{ $label }}</bdi></a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($ideas->isNotEmpty())
            {{-- the first two photos stand large side by side, each as wide as its shape asks; the others are a strip --}}
            @php
                $pair = $ideas->take(2);
                $strip = $ideas->slice(2)->values();
                $split = $pair->map(fn (array $idea) => ($idea['w'] && $idea['h'] ? round($idea['w'] / $idea['h'], 4) : 1).'fr')->implode(' ');
            @endphp
            <section id="works" data-section="ideas">
                <h2 class="heading" dir="auto">{{ $text('ideas.heading') }}</h2>
                @if ($lead = $text('ideas.lead'))
                    <p class="lead" dir="auto">{{ $lead }}</p>
                @endif
                @if ($note = $text('ideas.note'))
                    <p class="note" dir="auto">{{ $note }}</p>
                @endif
                <div @class(['pair', 'solo' => $pair->count() === 1]) style="--split:{{ $split }}">
                    @foreach ($pair as $idea)
                        @include('site.landing-idea', ['idea' => $idea, 'number' => $loop->iteration, 'sizes' => '(max-width: 680px) 90vw, 700px'])
                    @endforeach
                </div>
                @if ($strip->isNotEmpty())
                    <div class="stripbar">
                        <h3 dir="auto">{{ $text('ideas.strip') }}</h3>
                        <div><button type="button" id="sPrev" aria-controls="strip">{{ $page->t('previous') }}</button> <button type="button" id="sNext" aria-controls="strip">{{ $page->t('next') }}</button></div>
                    </div>
                    <div id="strip" class="strip">
                        @foreach ($strip as $idea)
                            @include('site.landing-idea', ['idea' => $idea, 'number' => $loop->iteration + 2, 'sizes' => '(max-width: 680px) 88vw, (max-width: 880px) 45vw, 360px'])
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($studio)
            {{-- the game is a page of its own (public/game), shown inside this one in a frame: the visitor plays it here,
                 without leaving the page. It is heavy, so the script loads it only when the visitor presses the button in its
                 box, and closes it when she has left it; without the script, the link opens the game in a tab of its own --}}
            <section class="workshop" id="studio" data-section="studio">
                <h2 class="heading" dir="auto">{{ $text('studio.heading') }}</h2>
                @if ($body = $text('studio.text'))
                    <p class="studio-text" dir="auto">{{ $body }}</p>
                @endif
                <div class="studio-stage">
                    @if ($studio['poster'])
                        <img class="studio-poster" src="{{ $studio['poster'] }}" alt="" loading="lazy" decoding="async">
                    @endif
                    <iframe id="studioFrame" title="{{ $page->t('landing.studio') }}" data-src="{{ $studio['url'] }}" allow="fullscreen"></iframe>
                    {{-- the game's box offers it: the script shows this button, takes it away while the game is open, and shows it again when the game is closed --}}
                    <button type="button" id="studioStart" hidden>{{ $icon('hand') }}{{ $page->t('landing.open_studio') }}</button>
                </div>
                <noscript><p class="studio-text"><a class="btn" id="studioOpen" href="{{ $studio['url'] }}" target="_blank" rel="noopener">{{ $page->t('landing.open_studio') }}</a></p></noscript>
            </section>
        @endif

        @if ($packages->isNotEmpty())
            {{-- the packages are the catalogue's (those that show on the website): name, price by «طريقة عرض السعر», photos, contents --}}
            <section id="packages" data-section="packages">
                <h2 class="heading" dir="auto">{{ $text('packages.heading') }}</h2>
                @if ($lead = $text('packages.lead'))
                    <p dir="auto">{{ $lead }}</p>
                @endif
                @if ($tones)
                    @include('site.landing-palette')
                    <button type="button" id="defaultTones" aria-pressed="true">{{ $asIs }}</button>
                @endif
                {{-- the packages by name, above their cards and not above the details (asked by Zeina on 02-01-2027): a press
                     chooses one and goes to its details, as the button of its card does --}}
                @if ($packages->count() > 1)
                    <div class="tabs" role="group" aria-label="{{ $page->t('landing.choose_package') }}">
                        @foreach ($packages as $i => $package)
                            <button type="button" data-plan="{{ $i }}" aria-pressed="{{ $i === $chosen ? 'true' : 'false' }}"><bdi>{{ $page->name($package) }}</bdi></button>
                        @endforeach
                    </div>
                @endif
                <div class="plan-row">
                    @foreach ($packages as $i => $package)
                        @php
                            $name = $page->name($package);
                            $lines = collect(preg_split('/\R/u', $page->description($package)))->map(fn (string $line) => trim($line))->filter()->take(2);
                        @endphp
                        <article @class(['plan', 'chosen' => $i === $chosen]) data-p="{{ $i }}" data-item="package:{{ $package->id }}">
                            <button type="button" class="cover" data-choose="{{ $i }}" aria-label="{{ $page->t('landing.package_details', ['name' => $name]) }}">
                                <x-site.photo :url="$shots[$package->id][0] ?? null" :alt="$name" :width="960" class="colorpic" data-pack="{{ $i }}" data-shot="0" />
                            </button>
                            <div class="plan-body">
                                <div class="meta"><h3><bdi>{{ $name }}</bdi></h3><b data-price>{{ $price($package) }}</b></div>
                                <p dir="auto">@foreach ($lines as $line){{ $line }}@if (! $loop->last)<br>@endif @endforeach</p>
                                <button type="button" class="more" data-choose="{{ $i }}">{{ $page->t('details') }} <span aria-hidden="true">{{ $arrow }}</span></button>
                            </div>
                        </article>
                    @endforeach
                </div>
                @if ($more)
                    <p class="all"><a class="btn outline" href="{{ $page->url('WEB-03') }}" data-all>{{ $page->t('view_all') }}</a></p>
                @endif
                @if ($note = $text('packages.note'))
                    <p class="note" dir="auto">{{ $note }}</p>
                @endif
            </section>

            {{-- one board for each package; the script shows the chosen one. The choice itself is made above the cards --}}
            <section id="details" data-section="details" aria-label="{{ $page->t('details') }}">
                @foreach ($packages as $i => $package)
                    @php
                        $name = $page->name($package);
                        $photos = $shots[$package->id] ?? [];
                        $description = $page->description($package);
                    @endphp
                    <div class="board" data-board="{{ $i }}" @if ($i !== $chosen) hidden @endif>
                        <div class="stagewrap">
                            <div class="meta"><h3 class="dtitle"><bdi>{{ $name }}</bdi></h3><b data-price>{{ $price($package) }}</b></div>
                            @if ($photos)
                                <button type="button" class="expand" data-expand aria-label="{{ $page->t('landing.enlarge_package') }}" aria-haspopup="dialog">
                                    <x-site.photo :url="$photos[0]" :alt="$page->t('landing.photo_of', ['number' => 1, 'name' => $name])" :width="960" class="colorpic dimg" data-pack="{{ $i }}" data-shot="0" />
                                    <span aria-hidden="true">⛶ &nbsp;{{ $page->t('enlarge') }}</span>
                                </button>
                                @if ($tones)
                                    <div class="toneLabel" aria-live="polite">{{ $page->t('landing.js.tone_note', ['tone' => $asIs]) }}</div>
                                    @include('site.landing-palette')
                                @endif
                            @endif
                            @if (count($photos) > 1)
                                <div class="shots">
                                    @foreach ($photos as $j => $url)
                                        <button type="button" data-shot-pick="{{ $j }}" aria-pressed="{{ $j === 0 ? 'true' : 'false' }}">
                                            <x-site.photo :url="$url" alt="" :width="960" class="colorpic" data-pack="{{ $i }}" data-shot="{{ $j }}" />
                                            <span>{{ $page->t('photo', ['number' => $j + 1]) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="contents">
                            <h3>{{ $page->t('landing.what_included') }}</h3>
                            {{-- as WEB-06: the quantity when there is more than one, and no prices --}}
                            @if ($contents[$package->id] ?? [])
                                <ul data-contents>
                                    @foreach ($contents[$package->id] as [$row, $qty])
                                        <li><bdi>{{ $page->name($row) }}</bdi>@if ($qty > 1)<span class="num"> × {{ $qty }}</span>@endif</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($description !== '')
                                <p class="desc" dir="auto">{{ $description }}</p>
                            @endif
                            <p class="total">{{ ($shown = $page->price($package)) ? $page->t('landing.js.package_price', ['price' => $shown]) : $page->t('ask_price') }}</p>
                            @if ($booking)
                                <a class="btn" href="#booking">{{ $page->t('landing.ask_package') }} {{ $arrow }}</a>
                            @else
                                <x-site.whatsapp class="btn" :href="$page->whatsapp()">{{ $page->t('order') }}</x-site.whatsapp>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($booking)
            {{-- nothing here is sent to the system: the script writes the request as a WhatsApp message for the chosen branch --}}
            <section id="booking" data-section="booking">
                <h2 class="heading" dir="auto">{{ $text('booking_heading') }}</h2>
                <form class="booking" id="request" novalidate>
                    @if ($packages->isNotEmpty())
                        <label>{{ $page->t('landing.chosen_package') }}
                            <select id="bookPackage">
                                @foreach ($packages as $i => $package)
                                    <option value="{{ $i }}" @selected($i === $chosen)>{{ $page->name($package) }} ({{ $price($package) }})</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    @if ($page->branches()->isNotEmpty())
                        <label>{{ $page->t('landing.branch') }}
                            <select id="branch">
                                @foreach ($page->branches() as $branch)
                                    <option value="{{ $branch->id }}" @selected($branch->is($page->chatBranch()))>{{ $page->branch($branch, 'name') }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <label>{{ $page->t('landing.date') }}<input type="date" id="date" min="{{ now()->toDateString() }}"></label>
                    {{-- typed as text: a number field drops Arabic digits --}}
                    <label>{{ $page->t('landing.guests') }}<input id="guests" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="120"></label>
                    @if ($tones)
                        <label class="wide">{{ $page->t('landing.tone') }}
                            <select id="bookColor">
                                <option value="">{{ $asIs }}</option>
                                @foreach ($tones as $k => $tone)
                                    <option value="{{ $k }}">{{ $tone['name'] }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    @if ($extras)
                        <details class="wide" id="extraBox">
                            <summary>{{ $page->t('landing.extras') }}</summary>
                            <p class="note">{{ $page->t('landing.extras_note') }}</p>
                            <div class="options">
                                @foreach ($extras as $extra)
                                    <label><input type="checkbox" value="{{ $extra }}"><bdi>{{ $extra }}</bdi></label>
                                @endforeach
                            </div>
                        </details>
                    @endif
                    <label class="wide">{{ $page->t('landing.notes') }}<textarea id="notes" rows="3" maxlength="500"></textarea></label>
                    @if ($packages->isNotEmpty())
                        <div class="wide bookReview">
                            <img id="recap" class="colorpic" alt="" data-pack="{{ $chosen }}" data-shot="0" loading="lazy" decoding="async" @if ($chosenShot) src="{{ WebsitePhotos::sized($chosenShot, 960) }}" @else hidden @endif>
                            <div><b id="selectedText"></b><p id="bookTotal"></p><a href="#details">{{ $page->t('landing.review') }} {{ $arrow }}</a></div>
                        </div>
                    @endif
                    <button class="wide" type="submit">{{ $page->t($data['chat'] ? 'landing.send' : 'landing.prepare') }}</button>
                    <p class="wide note" id="requestStatus" aria-live="polite">{{ $page->t($data['chat'] ? 'landing.js.status_wa' : 'landing.js.status_copy') }}</p>
                    <textarea class="wide" id="message" readonly hidden rows="7" aria-label="{{ $page->t('landing.request_text') }}"></textarea>
                    <button class="wide outline" type="button" id="copy" hidden>{{ $page->t('landing.copy_request') }}</button>
                </form>
            </section>
        @endif

        {{-- the branches of SET-03 with the same card as WEB-08, and the accounts of SET-12 «التواصل» --}}
        <section class="dark" id="contact" data-section="contact">
            <h2 dir="auto">{{ $text('contact_heading') }}</h2>
            @if ($page->branches()->isNotEmpty())
                <div class="brgrid">
                    @foreach ($page->branches() as $branch)
                        <x-site.branch :page="$page" :branch="$branch" />
                    @endforeach
                </div>
            @endif
            @if ($social = $page->social())
                <div class="soc">
                    @foreach ($social as $key => $address)
                        <a href="{{ $address }}" target="_blank" rel="noopener" data-social="{{ $key }}">{{ $page->t($key) }}</a>
                    @endforeach
                </div>
            @endif
        </section>
    </main>

    <footer>
        {{-- every other page of the website, also those whose name in the menu goes to a part of this page; inside «معاينة الموقع» they stay in it --}}
        <p class="pages">
            @foreach (array_keys(\App\Support\WebsitePage::MENU) as $screen)
                @continue($screen === $page->screen)
                <a href="{{ $page->url($screen) }}" data-go="{{ $screen }}">{{ $page->t('pages.'.$screen) }}</a>
            @endforeach
        </p>
        <p>© {{ $page->brand() }} {{ now()->year }}</p>
    </footer>

    @if ($ideas->isNotEmpty() || $packages->isNotEmpty())
        {{-- the enlarged photo of «أفكار الديكور» and of the chosen package --}}
        <dialog id="viewer" aria-labelledby="vTitle">
            <div class="vbar"><button type="button" id="vClose" autofocus>{{ $page->t('close') }}</button><span id="vTitle" aria-live="polite"></span><button type="button" id="magnify" aria-pressed="false">{{ $page->t('enlarge') }}</button></div>
            <div id="lens"><img id="view" alt=""></div>
            <div class="vbar bottom"><button type="button" id="vPrev">{{ $page->t('previous') }}</button><span id="count"></span><button type="button" id="vNext">{{ $page->t('next') }}</button></div>
        </dialog>
    @endif

    <script type="application/json" id="landing-data">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script src="{{ asset('js/dania-landing.js') }}?v={{ filemtime(public_path('js/dania-landing.js')) }}" defer></script>
</body>
</html>
