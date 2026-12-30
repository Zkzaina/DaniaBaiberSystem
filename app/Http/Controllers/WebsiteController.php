<?php

namespace App\Http\Controllers;

use App\Models\Kosha;
use App\Models\Media;
use App\Models\Package;
use App\Support\WebsiteCatalogue;
use App\Support\WebsiteContent;
use App\Support\WebsiteLanding;
use App\Support\WebsitePage;
use App\Support\WebsitePhotos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public website (US-071), drawn on the server for everyone, with no session: WEB-01 الرئيسية, the four lists WEB-02 to
 * WEB-05, an item's page WEB-06 (US-072), WEB-07 المعرض (US-073) and WEB-08 الفروع وتواصل معنا (US-074). WEB-01 has two
 * fronts: the classic one of the FSD, and the landing page while SET-12 «صفحة الهبوط» has it switched on (30-12-2026).
 */
class WebsiteController extends Controller
{
    /** Cards per section on WEB-01 (AC-1); packages are three, as the prototype. */
    private const HOME_CARDS = ['service' => 4, 'package' => 3, 'kosha' => 4, 'product' => 4];

    private const HOME_GALLERY = 6;

    /** «عرض المزيد» adds this many (A-95). */
    public const MORE = 24;

    /** «عناصر مشابهة» of WEB-06. */
    private const SIMILAR = 4;

    /** WEB-01 · الرئيسية */
    public function home(string $lang): View
    {
        $page = new WebsitePage('WEB-01', $lang);

        return WebsiteLanding::isOn($page) ? $this->landingPage($page) : $this->homePage($page);
    }

    /** WEB-01 with the landing front (WebsiteLanding). */
    private function landingPage(WebsitePage $page): View
    {
        return view('site.landing', WebsiteLanding::for($page));
    }

    private function homePage(WebsitePage $page): View
    {
        $home = $page->content('home');

        return view('site.home', [
            'page' => $page,
            'home' => $home,
            'hero' => WebsiteContent::photos('home', $page->preview),
            'featured' => WebsiteCatalogue::rows((array) ($home['featured'] ?? []))->take(WebsiteContent::FEATURED_MAX),
            // a section with nothing to show is not drawn at all (AC-2)
            'sections' => collect(WebsitePage::KINDS)->intersectByKeys(WebsiteCatalogue::$sources)
                ->map(fn (array $k, string $kind) => WebsiteCatalogue::query($kind)->limit(self::HOME_CARDS[$kind])->get())
                ->filter->isNotEmpty(),
            'gallery' => WebsiteContent::gallery($page->preview)->take(self::HOME_GALLERY),
            'about' => $page->text($page->content('about')['text'] ?? null),
            'aboutPhoto' => WebsiteContent::photos('about', $page->preview)[0] ?? null,
        ]);
    }

    /** WEB-02 · الخدمات، WEB-03 · الباقات، WEB-04 · الكوشات والديكور، WEB-05 · المنتجات */
    public function items(Request $request, string $lang, string $section): View
    {
        $kind = WebsitePage::kindOf($section);

        return $this->itemsPage(new WebsitePage(WebsitePage::KINDS[$kind][0], $lang, $kind, query: $this->shown($request)));
    }

    private function itemsPage(WebsitePage $page): View
    {
        $shown = $page->query['show'] ?? self::MORE;
        $items = WebsiteCatalogue::query($page->kind)->limit($shown + 1)->get();

        return view('site.items', [
            'page' => $page,
            'kind' => $page->kind,
            'items' => $items->take($shown),
            'more' => $items->count() > $shown ? $shown + self::MORE : null,
            'featured' => (array) ($page->content('home')['featured'] ?? []),
        ]);
    }

    /** What «عرض المزيد» asks for (?show=48), always in whole groups of 24. */
    private function shown(Request $request): array
    {
        $groups = min(100, (int) ceil((int) $request->query('show') / self::MORE));

        return $groups > 1 ? ['show' => $groups * self::MORE] : [];
    }

    /** WEB-06 · صفحة العنصر (US-072). Only for an item that shows on the website; any other is WEB-10 (US-075, errors/404). */
    public function item(string $lang, string $section, int $item): View
    {
        $kind = WebsitePage::kindOf($section);
        $row = WebsiteCatalogue::query($kind)->find($item);
        abort_unless($row !== null, 404);

        return view('site.item', [
            'page' => new WebsitePage('WEB-06', $lang, $kind, $row),
            'photos' => WebsitePhotos::of($row),
            'contents' => $row instanceof Package ? WebsiteCatalogue::contents($row)[$row->id] : [],
            'options' => $row instanceof Kosha ? array_filter($row->optionLists()) : [],
            'similar' => WebsiteCatalogue::query($kind)->whereKeyNot($row->getKey())->limit(self::SIMILAR)->get(),
        ]);
    }

    /** WEB-08 · الفروع وتواصل معنا (US-074). The page itself reads its branches (SET-03) and its social accounts (SET-12). */
    public function branches(string $lang): View
    {
        return view('site.branches', ['page' => new WebsitePage('WEB-08', $lang)]);
    }

    /** WEB-07 · المعرض (US-073). */
    public function gallery(Request $request, string $lang): View
    {
        return $this->galleryPage(new WebsitePage('WEB-07', $lang, query: $this->category($request) + $this->shown($request)));
    }

    private function galleryPage(WebsitePage $page): View
    {
        $photos = WebsiteContent::gallery($page->preview);
        $tabs = array_intersect_key(WebsiteContent::GALLERY_CATEGORIES, $photos->keyBy('cat')->all());   // none for a category with no photo (AC-2)
        $chosen = $page->query['cat'] ?? 'all';
        if (isset($tabs[$chosen])) {
            $photos = $photos->where('cat', $chosen);
        } else {
            $chosen = 'all';   // also for an old link to a category that is empty now
        }
        $shown = $page->query['show'] ?? self::MORE;

        return view('site.gallery', [
            'page' => $page,
            'tabs' => ['all' => $page->t('all')] + array_map(fn (array $name) => $page->text(['ar' => $name[0], 'en' => $name[1]]), $tabs),
            'chosen' => $chosen,
            // every photo of the tab with its caption, for the enlarged view; the first $shown of them stand in the grid
            'photos' => $photos->map(fn (array $photo) => [$photo['url'], $page->text($photo['cap'])])->values()->all(),
            'shown' => $shown,
            'more' => $photos->count() > $shown ? $shown + self::MORE : null,
        ]);
    }

    /** The tab that the address of WEB-07 asks for (?cat=kosha). */
    private function category(Request $request): array
    {
        $category = $request->query('cat');

        return is_string($category) && isset(WebsiteContent::GALLERY_CATEGORIES[$category]) ? ['cat' => $category] : [];
    }

    /**
     * SET-12 «معاينة الموقع»: the pages with its unsaved content, for SA and AD (US-018 AC-3); an item's page is the public one.
     * WEB-01 shows its landing front when that is switched on, or when one of its own tabs asked for the preview.
     */
    public function preview(Request $request, string $token): View
    {
        $content = WebsiteContent::preview($token);
        abort_unless($content !== null, 404);
        $screen = in_array($request->query('page'), array_keys(WebsitePage::MENU), true) ? $request->query('page') : 'WEB-01';
        $kind = collect(WebsitePage::KINDS)->search(fn (array $k) => $k[0] === $screen) ?: null;
        $page = new WebsitePage($screen, $request->query('lang') === 'en' ? 'en' : 'ar', $kind,
            indexed: false, query: ($screen === 'WEB-07' ? $this->category($request) : []) + $this->shown($request), preview: $content, token: $token);

        return match ($screen) {
            'WEB-01' => WebsiteLanding::isOn($page) || WebsiteLanding::previews($content) ? $this->landingPage($page) : $this->homePage($page),
            'WEB-07' => $this->galleryPage($page),
            'WEB-08' => view('site.branches', ['page' => $page]),
            default => $this->itemsPage($page),
        };
    }

    /** A photo open to everyone (FSD §7.2), at one of the widths the pages ask for. */
    public function photo(int $media, ?int $width = null): Response
    {
        $photo = Media::find($media);
        abort_unless($photo && WebsitePhotos::isOpen($photo) && Storage::disk($photo->disk())->exists($photo->path), 404);

        return Storage::disk($photo->disk())->response(WebsitePhotos::path($photo, $width), null, [
            'Cache-Control' => 'public, max-age=604800', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** sitemap.xml (NFR-17): every page and every visible item, each in both languages. */
    public function sitemap(): Response
    {
        $entries = [];
        foreach (WebsitePage::LANGUAGES as $lang) {
            foreach (array_keys(WebsitePage::MENU) as $screen) {
                $entries[] = [new WebsitePage($screen, $lang), null];
            }
        }
        foreach (array_keys(WebsitePage::KINDS) as $kind) {
            foreach (WebsiteCatalogue::query($kind)->get() as $item) {
                foreach (WebsitePage::LANGUAGES as $lang) {
                    $entries[] = [new WebsitePage('WEB-06', $lang, $kind, $item), $item->updated_at];
                }
            }
        }

        return response()->view('site.sitemap', ['entries' => $entries], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
