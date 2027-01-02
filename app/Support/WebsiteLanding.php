<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Media;
use App\Models\Package;
use Illuminate\Support\Collection;

/**
 * The landing front of WEB-01 («صفحة الهبوط», asked by Zeina on 30-12-2026): her «Cinematic» landing page, drawn by the system in
 * place of the classic front while SET-12 «صفحة الهبوط» has it switched on. It starts off, so the classic front stays the
 * default. for() gives the view site.landing everything it draws:
 * - the texts of SET-12 («الرئيسية»: the title and its sentence; «صفحة الهبوط»: the rest), in the page's language (A-94);
 * - the photos of «مشاهد الحكاية» and «أفكار الديكور» (WebsiteContent::items());
 * - the packages that show on the website with their photos and what they hold, and the visible services as «إضافات»;
 * - the branches of SET-03, each with the WhatsApp number its request opens (BR-172; nothing is sent to the system, A-95);
 * - the game (a page of its own under public/game), shown inside the page only while that page is there.
 * A part that is switched off or has nothing to show is left out, and so is its entry in the menu. The film of the front has
 * a switch of its own («إظهار الفيديو», asked by Zeina on 02-01-2027): off, the front stands without it. After its own parts the
 * menu holds the website's other pages that no drawn part stands for (menuPages(); asked by Zeina on 01-01-2027).
 */
final class WebsiteLanding
{
    /** Its two lists of photos, each a section of SET-12 with a tab of its own: «مشاهد الحكاية» and «أفكار الديكور». */
    public const LISTS = ['story', 'ideas'];

    /** The tabs of SET-12 that belong to this front: «معاينة الموقع» from one of them draws it, also while it is switched off. */
    public const TABS = ['landing', ...self::LISTS];

    /** The parts «صفحة الهبوط» can switch off (landing.show), in the page's order. */
    public const PARTS = ['story', 'services', 'ideas', 'studio', 'packages', 'booking'];

    /** «لون الديكور»: the tones a visitor tries on the photos of a package, as lang website.landing.tones names them. The first is the photos' own. */
    public const TONES = ['#851934', '#19654a', '#df90ac', '#c39446', '#fff9ef', '#244dbd'];

    /** The pictures of the four «خدماتنا» tiles, in their order. */
    public const TILES = ['hand', 'crown', 'ring', 'cake'];

    /**
     * The pages of the website a part of this front stands for. While that part is drawn, the menu's entry of that name
     * goes to the part, and the page itself is linked from the foot; otherwise the menu links the page (menuPages()).
     */
    public const PART_OF = ['WEB-01' => 'home', 'WEB-02' => 'services', 'WEB-03' => 'packages', 'WEB-08' => 'contact'];

    /** The film at the top and its first picture, delivered with the page (they are not changed from SET-12). */
    public const FILM = 'landing/film.mp4';

    public const FILM_POSTER = 'landing/film-poster.jpg';

    /**
     * The game of the landing page: its page, and the picture shown while it is on its way when there is one. The page is
     * Zeina's own henna studio file (Dania-Henna-Studio-Olive.html), kept byte for byte as she handed it over: it is not
     * edited here, only replaced by a file she hands over.
     */
    public const STUDIO = 'game/index.html';

    public const STUDIO_POSTER = 'game/poster.webp';

    /** The most packages drawn; with more, «عرض الكل» opens WEB-03. */
    private const PACKAGES = 6;

    /** The most services offered as «إضافات» in the request. */
    private const EXTRAS = 12;

    /** The width of a package photo in the page: wide enough for the large one, and light to recolour. */
    private const SHOT_WIDTH = 960;

    /** Tests point this at a file of their own; null is the game's page under public/. */
    public static ?string $studioFile = null;

    /** Switched on in SET-12 (in «معاينة الموقع»: in the unsaved tab). */
    public static function isOn(WebsitePage $page): bool
    {
        return (bool) ($page->content('landing')['enabled'] ?? false);
    }

    /** «معاينة الموقع» was asked from one of this front's tabs. */
    public static function previews(?array $preview): bool
    {
        return array_intersect(array_keys((array) $preview), self::TABS) !== [];
    }

    /** Everything the view site.landing draws. */
    public static function for(WebsitePage $page): array
    {
        $landing = array_replace_recursive(WebsiteDefaults::sections()['landing'], $page->content('landing'));
        $shown = fn (string $part) => (bool) ($landing['show'][$part] ?? false);
        $home = $page->content('home');

        $story = $shown('story') ? self::photos($page, 'story') : collect();
        $ideas = $shown('ideas') ? self::photos($page, 'ideas') : collect();
        $tiles = $shown('services') ? self::tiles($page, $landing) : [];
        $studio = $shown('studio') ? self::studio($page) : null;
        $found = $shown('packages') ? WebsiteCatalogue::query('package')->limit(self::PACKAGES + 1)->get() : collect();
        // the packages of «عناصر مميزة» (SET-12 «الرئيسية»), in the manager's order
        $featured = array_values(array_filter(array_map(
            fn ($key) => is_string($key) && str_starts_with($key, 'package:') ? (int) substr($key, 8) : null,
            (array) ($home['featured'] ?? []),
        )));
        $packages = self::packages($found, $featured);
        $shots = self::shots($packages);
        $booking = $shown('booking');
        $tones = ($landing['tones'] ?? false) && $packages->isNotEmpty()
            ? array_map(fn (string $name, string $colour) => ['name' => $name, 'color' => $colour], (array) trans('website.landing.tones', [], $page->lang), self::TONES)
            : [];
        // the package the page opens on: the first of «عناصر مميزة» that is drawn, else the first
        $chosen = 0;
        foreach ($featured as $id) {
            if (($at = $packages->search(fn (Package $package) => $package->id === $id)) !== false) {
                $chosen = (int) $at;
                break;
            }
        }
        // a branch with no number of its own sends its requests to the public WhatsApp branch (SET-12 «التواصل»)
        $chat = ($default = $page->chatBranch()) ? Phone::whatsappHref($default->whatsapp) : null;
        // the menu, in the design's order: only the parts that are drawn
        $nav = array_keys(array_filter([
            'home' => true, 'services' => $tiles !== [], 'packages' => $packages->isNotEmpty(), 'works' => $ideas->isNotEmpty(),
            'studio' => $studio !== null, 'contact' => true,
        ]));

        return [
            'page' => $page,
            'landing' => $landing,
            'title' => self::titleLines($page->text($home['title'] ?? null)),
            'sub' => $page->text($home['sub'] ?? null),
            'film' => ($landing['film'] ?? true) ? self::film($page) : null,   // «إظهار الفيديو» off: the front stands without its frame
            'story' => $story,
            'tiles' => $tiles,
            'ideas' => $ideas,
            'studio' => $studio,
            'packages' => $packages,
            'shots' => $shots,
            'contents' => $packages->isEmpty() ? [] : WebsiteCatalogue::contents(...$packages->all()),
            'chosen' => $chosen,
            'more' => $found->count() > self::PACKAGES,
            'tones' => $tones,
            'booking' => $booking,
            'extras' => $booking ? WebsiteCatalogue::query('service')->limit(self::EXTRAS)->get()->map(fn ($service) => $page->name($service))->all() : [],
            'nav' => $nav,
            // after them, before «الفروع والتواصل»: the website's other pages that no drawn part stands for
            'pages' => self::menuPages($nav),
            // what js/dania-landing.js needs, as JSON in the page
            'data' => [
                'lang' => $page->lang,
                'brand' => $page->brand(),
                'chosen' => $chosen,
                'packages' => $packages->map(fn (Package $package) => [
                    'name' => $page->name($package),
                    'price' => $page->price($package),   // null: «اسألنا عن السعر»
                    'shots' => array_map(fn (string $url) => ['src' => WebsitePhotos::sized($url, self::SHOT_WIDTH), 'full' => $url], $shots[$package->id] ?? []),
                ])->all(),
                'tones' => $tones,
                'branches' => $booking ? $page->branches()->map(fn (Branch $branch) => [
                    'id' => $branch->id,
                    'name' => $page->branch($branch, 'name'),
                    'chat' => $branch->whatsapp ? Phone::whatsappHref($branch->whatsapp) : $chat,
                ])->values()->all() : [],
                'chat' => $chat,
                't' => (array) trans('website.landing.js', [], $page->lang),
            ],
        ];
    }

    /**
     * The title of WEB-01 on two lines, the second in wine as the design draws it: the first half of its words, then the rest.
     *
     * @return array{0: string, 1: string}
     */
    public static function titleLines(string $title): array
    {
        $words = preg_split('/\s+/u', trim($title), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = max(1, intdiv(count($words), 2));

        return [implode(' ', array_slice($words, 0, $first)), implode(' ', array_slice($words, $first))];
    }

    /** The photos of a list that can be drawn: one not saved yet that the browser cannot show (HEIC in «معاينة الموقع») is left out. */
    private static function photos(WebsitePage $page, string $section): Collection
    {
        return WebsiteContent::items($section, $page->preview)->filter(fn (array $item) => filled($item['url'] ?? null))->values();
    }

    /**
     * The website's other pages in the menu of this front, in the website's order: every page but those a part in the menu
     * stands for (PART_OF). So each name is in the menu once: as a part of this page, or else as a page.
     *
     * @param  list<string>  $nav  the parts in the menu
     * @return list<string> their screens
     */
    public static function menuPages(array $nav): array
    {
        return array_values(array_filter(
            array_keys(WebsitePage::MENU),
            fn (string $screen) => ! in_array(self::PART_OF[$screen] ?? null, $nav, true),
        ));
    }

    /** The «خدماتنا» tiles that have a text: [picture, text]. @return list<array{0: string, 1: string}> */
    private static function tiles(WebsitePage $page, array $landing): array
    {
        $tiles = [];
        foreach (self::TILES as $i => $picture) {
            if (($text = trim($page->text($landing['tiles'][$i] ?? null))) !== '') {
                $tiles[] = [$picture, $text];
            }
        }

        return $tiles;
    }

    /** The film, or without its file the first «صور الواجهة» photo in its frame; null leaves the frame out. */
    private static function film(WebsitePage $page): ?array
    {
        if (is_file($video = public_path(self::FILM))) {
            $poster = public_path(self::FILM_POSTER);

            return ['video' => self::versioned(self::FILM, $video), 'poster' => is_file($poster) ? self::versioned(self::FILM_POSTER, $poster) : null, 'photo' => null];
        }
        $photo = WebsiteContent::photos('home', $page->preview)[0] ?? null;

        return $photo ? ['video' => null, 'poster' => null, 'photo' => $photo] : null;
    }

    /**
     * The packages the page draws: the first six in the catalogue's order. A featured package these would leave out is
     * drawn all the same: the last of the six that are not featured give it their place. They are drawn from the lightest
     * shown price to the heaviest, as Zeina's page shows them («الفضي», «الذهبي», «الماسي»; asked by her on 02-01-2027):
     * byPrice().
     *
     * @param  Collection<int, Package>  $found  the first seven of the catalogue
     * @param  list<int>  $featured
     * @return Collection<int, Package>
     */
    private static function packages(Collection $found, array $featured): Collection
    {
        $six = $found->take(self::PACKAGES)->values();
        if ($found->count() <= self::PACKAGES || $featured === []) {   // the catalogue has no more than these
            return self::byPrice($six);
        }
        $late = WebsiteCatalogue::query('package')->whereKey($featured)->whereKeyNot($six->modelKeys())->limit(self::PACKAGES)->get();
        $leaving = $six->reject(fn (Package $package) => in_array($package->id, $featured, true))->reverse()->take($late->count())->modelKeys();

        return self::byPrice($six->reject(fn (Package $package) => in_array($package->id, $leaving, true))->concat($late)->take(self::PACKAGES));
    }

    /**
     * From the lightest shown price to the heaviest. A package whose price is hidden comes after those that show one, and
     * packages of one price stay as the catalogue orders them (by name).
     *
     * @param  Collection<int, Package>  $packages
     * @return Collection<int, Package>
     */
    private static function byPrice(Collection $packages): Collection
    {
        return $packages->values()->sortBy(fn (Package $package, int $at) => $package->price_display === 'hide' || $package->display_price_fils === null
            ? [1, 0, $at]
            : [0, (int) $package->display_price_fils, $at])->values();
    }

    /**
     * The henna studio while the game's page is there; it gets the page's language. Its address changes with its file, as
     * every delivered file's: the game is heavy, so a browser may keep it for long, and still gets a new one at once.
     */
    private static function studio(WebsitePage $page): ?array
    {
        if (! is_file($game = self::$studioFile ?? public_path(self::STUDIO))) {
            return null;
        }
        $poster = public_path(self::STUDIO_POSTER);

        return ['url' => self::versioned(self::STUDIO, $game).'&lang='.$page->lang, 'poster' => is_file($poster) ? self::versioned(self::STUDIO_POSTER, $poster) : null];
    }

    /** The address of a delivered file; it changes with the file, so a browser never keeps an old one. */
    private static function versioned(string $asset, string $path): string
    {
        return asset($asset).'?v='.filemtime($path);
    }

    /** The photos of each package in their order, read together. @return array<int, list<string>> package id => addresses */
    private static function shots(Collection $packages): array
    {
        if ($packages->isEmpty()) {
            return [];
        }

        return Media::query()->where('owner_type', (new Package)->getMorphClass())->whereIn('owner_id', $packages->modelKeys())
            ->where('collection', Package::PHOTOS)->orderBy('sort')->orderBy('id')->get(['id', 'owner_id'])
            ->groupBy('owner_id')->map(fn (Collection $photos) => $photos->map(fn (Media $media) => WebsitePhotos::url($media->id))->all())->all();
    }
}
