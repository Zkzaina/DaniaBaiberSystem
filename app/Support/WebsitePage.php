<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * One page of the public website (WEB-01 to WEB-08, and WEB-10) in one language, with the rules every page shares (FSD 6.16 ·
 * US-071). The controller makes it and every website view gets it as $page:
 * - addresses: /ar/… and /en/…; url() a page, itemUrl() an item, inOtherLanguage() this page in the other language;
 * - texts: t() a fixed text, text() a SET-12 field, name() and description() of an item, branch() of a branch; an empty
 *   English text gives the Arabic one (A-94);
 * - price() by «طريقة عرض السعر» (BR-171, A-73); null means «اسألنا عن السعر»;
 * - whatsapp(): the wa.me link of a branch with the ready message in the page's language (BR-172); order(): the same from an
 *   item's page, with its name and link (US-072);
 * - title(), metaDescription() and image() for search engines and shared links (NFR-17).
 * «معاينة الموقع» (SET-12) gives it the unsaved content, which it reads in place of the saved one.
 */
final class WebsitePage
{
    public const LANGUAGES = ['ar', 'en'];

    /** The menu in its order: screen => route. An item's page (WEB-06) is not in it. */
    public const MENU = [
        'WEB-01' => 'web01', 'WEB-02' => 'web02', 'WEB-03' => 'web03', 'WEB-04' => 'web04',
        'WEB-05' => 'web05', 'WEB-07' => 'web07', 'WEB-08' => 'web08',
    ];

    /** Kind of the catalogue => [the page that lists it, its word in the address], in the order of WEB-01. */
    public const KINDS = [
        'service' => ['WEB-02', 'services'],
        'package' => ['WEB-03', 'packages'],
        'kosha' => ['WEB-04', 'kosha'],
        'product' => ['WEB-05', 'products'],
    ];

    /** In the order of the prototype. */
    public const SOCIAL = ['instagram', 'facebook', 'tiktok'];

    private ?Collection $branches = null;

    /** chatBranch(); false until it is looked up. */
    private Branch|false|null $ask = false;

    /** @var array<string, array> the SET-12 sections read so far */
    private array $content = [];

    /**
     * @param  ?array  $preview  the unsaved sections of «معاينة الموقع», with their $token
     * @param  array  $query  kept by the language button: «عرض المزيد», and the tab of WEB-07
     * @param  list<string>  $path  WEB-10 only: what the address had after its language
     */
    public function __construct(
        public readonly string $screen,
        public readonly string $lang,
        public readonly ?string $kind = null,
        public readonly ?Model $item = null,
        public readonly bool $indexed = true,
        public readonly array $query = [],
        public readonly ?array $preview = null,
        private readonly ?string $token = null,
        private readonly array $path = [],
    ) {}

    /** The language of a website address, or null for any other address (the error pages ask). «/AR/…» is Arabic too, as the prototype. */
    public static function languageOf(Request $request): ?string
    {
        $first = strtolower((string) $request->segment(1));

        return in_array($first, self::LANGUAGES, true) ? $first : null;
    }

    /** WEB-10 (US-075): the page of a website address that opens nothing. */
    public static function notFound(Request $request): self
    {
        return new self('WEB-10', self::languageOf($request), indexed: false, path: array_slice($request->segments(), 1));
    }

    public static function kindOf(string $section): ?string
    {
        return collect(self::KINDS)->search(fn ($k) => $k[1] === $section) ?: null;
    }

    /* ---------- texts ---------- */

    public function direction(): string
    {
        return $this->lang === 'ar' ? 'rtl' : 'ltr';
    }

    /** A fixed text of the website: lang/{ar,en}/website.php. */
    public function t(string $key, array $vars = []): string
    {
        return __('website.'.$key, $vars, $this->lang);
    }

    /** A message of FSD §13 that has both languages (W-880, S-880, E-900). */
    public function message(string $code): string
    {
        return __('messages.'.$code, [], $this->lang);
    }

    /** A section of SET-12 («home», «about», «contact», «seo»): the unsaved one in the preview. */
    public function content(string $section): array
    {
        return $this->content[$section] ??= WebsiteContent::section($section, $this->preview);
    }

    /** A SET-12 field {ar, en}. */
    public function text(?array $field): string
    {
        return WebsiteContent::text($field, $this->lang);
    }

    public function name(Model $item): string
    {
        return $this->text(['ar' => $item->name, 'en' => $item->name_en]);
    }

    public function description(Model $item): string
    {
        return $this->text(['ar' => $item->description_ar, 'en' => $item->description_en]);
    }

    /** A detail of a branch: «name», «address» or «hours». */
    public function branch(Branch $branch, string $what): string
    {
        return $this->text(['ar' => $branch->{$what === 'name' ? 'name' : $what.'_ar'}, 'en' => $branch->{$what.'_en'}]);
    }

    /** «350 د.أ» or «ابتداءً من 350 د.أ» from «السعر المعروض»; null for «إخفاء» (or no price yet). */
    public function price(Model $item): ?string
    {
        if ($item->price_display === 'hide' || $item->display_price_fils === null) {
            return null;
        }
        $price = Money::number($item->display_price_fils).' '.$this->t('currency');

        return $item->price_display === 'from' ? $this->t('from', ['price' => $price]) : $price;
    }

    /* ---------- addresses ---------- */

    /** A page of the menu; inside «معاينة الموقع» it stays in the preview. */
    public function url(string $screen, array $query = [], ?string $lang = null): string
    {
        $lang ??= $this->lang;

        return $this->token
            ? route('set12preview', ['token' => $this->token, 'page' => $screen, 'lang' => $lang] + $query)
            : route(self::MENU[$screen], ['lang' => $lang] + $query);
    }

    public function itemUrl(string $kind, Model $item, ?string $lang = null): string
    {
        return route('web06', ['lang' => $lang ?? $this->lang, 'section' => self::KINDS[$kind][1], 'item' => $item->getKey()]);
    }

    /** This page's own public address in a language: the one search engines keep; on WEB-10 the address that was asked for. */
    public function address(?string $lang = null): string
    {
        $lang ??= $this->lang;

        return match (true) {
            $this->item !== null => $this->itemUrl($this->kind, $this->item, $lang),
            isset(self::MENU[$this->screen]) => route(self::MENU[$this->screen], ['lang' => $lang]),
            default => url($lang, $this->path),
        };
    }

    /** «English» or «عربي»: the same page in the other language. */
    public function inOtherLanguage(): string
    {
        $other = $this->lang === 'ar' ? 'en' : 'ar';

        return isset(self::MENU[$this->screen]) ? $this->url($this->screen, $this->query, $other) : $this->address($other);
    }

    /** The menu entry of this page: an item's page belongs to its list. */
    public function menuScreen(): string
    {
        return $this->kind ? self::KINDS[$this->kind][0] : $this->screen;
    }

    /* ---------- the frame: brand, branches, links ---------- */

    public function brand(): string
    {
        return $this->lang === 'en' ? $this->t('brand') : (string) Settings::get('business_name');
    }

    /** @return Collection<int, Branch> the active branches in «الترتيب» order */
    public function branches(): Collection
    {
        return $this->branches ??= Branch::choices();
    }

    /** @return Collection<int, Branch> the branches a visitor can choose on WEB-06: those with a WhatsApp number to open */
    public function chatBranches(): Collection
    {
        return $this->branches()->filter(fn (Branch $b) => (bool) $b->whatsapp)->values();
    }

    /** The branch a chat opens with when none is chosen: SET-12's, or the first active branch that has a number. */
    public function chatBranch(): ?Branch
    {
        if ($this->ask === false) {
            $this->ask = collect([WebsiteContent::whatsappBranch($this->preview)])->merge($this->branches())
                ->first(fn (?Branch $b) => (bool) $b?->whatsapp);
        }

        return $this->ask;
    }

    /** The WhatsApp link with the ready message, to a branch or to chatBranch(); null when there is no number to open. */
    public function whatsapp(?Branch $branch = null): ?string
    {
        return $this->chat($branch, $this->t('ask_general'));
    }

    /** The same on an item's page (WEB-06): the message has the item's name and the link of this page. */
    public function order(?Branch $branch = null): ?string
    {
        return $this->chat($branch, $this->t('ask_item', ['item' => $this->name($this->item), 'link' => $this->address()]));
    }

    private function chat(?Branch $branch, string $message): ?string
    {
        $branch ??= $this->chatBranch();

        return $branch?->whatsapp ? Phone::whatsappHref($branch->whatsapp).'?text='.rawurlencode($message) : null;
    }

    /** @return array<string, string> the social accounts filled in SET-12: key => address */
    public function social(): array
    {
        $contact = $this->content('contact');

        return array_filter(array_map(fn (string $key) => $contact[$key] ?? null, array_combine(self::SOCIAL, self::SOCIAL)));
    }

    /* ---------- search engines and shared links (NFR-17) ---------- */

    /** SET-12's title of the page; an item's page is named after the item. */
    public function title(): string
    {
        if ($this->item) {
            return $this->name($this->item).' | '.$this->brand();
        }

        return $this->text($this->seo()['title'] ?? null) ?: $this->brand().' | '.$this->t('pages.'.$this->screen);
    }

    /** SET-12's description of the page, or the item's; when empty, the sentence under the title of WEB-01. */
    public function metaDescription(): string
    {
        $own = $this->item ? $this->description($this->item) : $this->text($this->seo()['desc'] ?? null);

        return Str::limit(Str::squish($own ?: $this->text($this->content('home')['sub'] ?? null)), 160);
    }

    /** The description the manager wrote for this page, shown under its title (WEB-02 to WEB-05). */
    public function lead(): string
    {
        return $this->text($this->seo()['desc'] ?? null);
    }

    /** The picture of a shared link: the item's first photo, or the first photo of WEB-01, or the logo. */
    public function image(): string
    {
        return $this->item?->photo_id
            ? WebsitePhotos::url($this->item->photo_id)
            : (WebsiteContent::photos('home')[0] ?? WebsitePhotos::logo(null));
    }

    private function seo(): array
    {
        return $this->content('seo')[$this->screen] ?? [];
    }
}
