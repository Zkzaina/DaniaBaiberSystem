<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\Media;
use App\Models\WebsiteContent as Row;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The website content of SET-12 (US-018), as the public pages WEB-01 to WEB-08 will read it (US-071 to US-075):
 * - section(): a tab's fields as saved («حفظ ونشر» publishes at once);
 * - text(): one text in a language: an empty English field gives the Arabic text (A-94);
 * - featured(): the chosen items still visible on the website (BR-170, AC-1), at most 8;
 * - whatsappBranch(): the branch of the public WhatsApp button (an active one);
 * - photos(): the hero photos (up to 5) or the «من نحن» photo, as public addresses; gallery(): the «المعرض» photos
 *   (up to 60) with their category and caption, in the chosen order;
 * - items(): the photos of «مشاهد الحكاية» or «أفكار الديكور» (the landing front of WEB-01, 30-12-2026), each with its
 *   caption and its size, in the chosen order; starter(): the photos delivered with the page, while the list was never saved;
 * - preview tokens: «معاينة الموقع» keeps the unsaved content for a short time under a token.
 */
final class WebsiteContent
{
    public const SECTIONS = ['home', 'about', 'gallery', 'landing', 'story', 'ideas', 'contact', 'seo'];

    /** The photos of a tab: the media collection (also the form's photo field) and the most it may hold. */
    public const PHOTOS = ['home' => ['hero', 5], 'about' => ['photo', 1], 'gallery' => ['gallery', 60], 'story' => ['story', 8], 'ideas' => ['ideas', 20]];

    /** The folder under public/ of the photos delivered with the landing page. */
    public const STARTER = 'landing';

    /** The widths of the lighter copies delivered beside such a photo: public/landing/<width>/<its name>.webp. */
    public const STARTER_WIDTHS = [480, 960];

    /** Gallery categories (prototype), Arabic and English for the public filter. */
    public const GALLERY_CATEGORIES = ['weddings' => ['أعراس', 'Weddings'], 'henna' => ['حنة', 'Henna'], 'kosha' => ['كوشات', 'Kosha'], 'other' => ['أخرى', 'Other']];

    public const CAPTION_MAX = 100;

    public const FEATURED_MAX = 8;

    public const PREVIEW_MINUTES = 30;

    public static function row(string $section): Row
    {
        return Row::query()->firstOrCreate(['section' => $section], ['content' => WebsiteDefaults::sections()[$section], 'version' => 1]);
    }

    public static function section(string $section, ?array $preview = null): array
    {
        return $preview[$section] ?? self::row($section)->content;
    }

    /** A text field {ar, en} in the site language: English falls back to Arabic when empty (A-94). */
    public static function text(?array $field, string $lang = 'ar'): string
    {
        $ar = (string) ($field['ar'] ?? '');
        $en = trim((string) ($field['en'] ?? ''));

        return $lang === 'en' && $en !== '' ? $en : $ar;
    }

    public static function featured(?array $preview = null): Collection
    {
        return WebsiteCatalogue::only((array) (self::section('home', $preview)['featured'] ?? []))->take(self::FEATURED_MAX);
    }

    /** The saved branch while it is active, otherwise the first active branch. */
    public static function whatsappBranch(?array $preview = null): ?Branch
    {
        $id = self::section('contact', $preview)['wa_branch_id'] ?? null;

        return Branch::query()->where('is_active', true)->whereKey($id)->first()
            ?? Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->first();
    }

    /** @return list<string> the public addresses of a tab's photos (hero or «من نحن»), in order */
    public static function photos(string $section, ?array $preview = null): array
    {
        if (isset($preview[$section]['photos'])) {
            return $preview[$section]['photos'];
        }

        return Media::of(self::row($section), self::PHOTOS[$section][0])->get()->map->url()->all();
    }

    /** @return Collection<int, array{url: ?string, cat: string, cap: array{ar: string, en: string}}> */
    public static function gallery(?array $preview = null): Collection
    {
        if (isset($preview['gallery'])) {
            return collect($preview['gallery']['items'] ?? []);
        }
        $media = Media::of(self::row('gallery'), 'gallery')->get();
        $items = GalleryImage::query()->whereIn('media_id', $media->modelKeys())->get()->keyBy('media_id');

        return $media->map(fn (Media $m) => [
            'url' => $m->url(),
            'cat' => $items[$m->id]->category ?? 'other',
            'cap' => ['ar' => $items[$m->id]->caption_ar ?? '', 'en' => $items[$m->id]->caption_en ?? ''],
        ])->values();
    }

    /**
     * The photos of «مشاهد الحكاية» or «أفكار الديكور», in their order. A photo delivered with the page also names its
     * lighter copies («srcset»); a stored one gets its copies from WebsitePhotos, as every photo of the website.
     *
     * @return Collection<int, array{url: ?string, srcset?: ?string, cap: array{ar: string, en: string}, w: ?int, h: ?int}>
     */
    public static function items(string $section, ?array $preview = null): Collection
    {
        if (isset($preview[$section])) {
            return collect($preview[$section]['items'] ?? [])->map(fn (array $item) => ['url' => $item['url'] ?? null] + self::item($item))->values();
        }
        $row = self::row($section);
        if ($starter = self::starter($row)) {
            return collect($starter)->map(fn (array $item) => ['url' => asset(self::STARTER.'/'.$item['file']), 'srcset' => self::lighter($item)] + self::item($item));
        }
        $items = array_values((array) ($row->content['items'] ?? []));

        return Media::of($row, self::PHOTOS[$section][0])->get()->values()
            ->map(fn (Media $m, int $i) => ['url' => $m->url()] + self::item($items[$i] ?? []));
    }

    /**
     * The delivered photos of a list that was never saved from SET-12 (its items still name their «file»), those whose file
     * is there; empty once the manager has saved the list, also when she deleted every photo.
     *
     * @return list<array{file: string, cap: array, w: ?int, h: ?int}>
     */
    public static function starter(Row $row): array
    {
        $items = array_values((array) ($row->content['items'] ?? []));

        return isset($items[0]['file'])
            ? array_values(array_filter($items, fn (array $item) => is_file(public_path(self::STARTER.'/'.basename((string) ($item['file'] ?? ''))))))
            : [];
    }

    /**
     * The lighter copies of a delivered photo for the browser to choose from (the srcset attribute), so that a phone does
     * not load the photo in its full size: the copies narrower than the photo whose file is there, then the photo itself
     * when it is narrower than the widest copy. Null without a copy. The enlarged view always shows the photo itself.
     *
     * @param  array{file: string, w?: ?int}  $item
     */
    public static function lighter(array $item): ?string
    {
        $file = basename((string) $item['file']);
        $width = (int) ($item['w'] ?? 0);
        $choice = [];
        foreach (self::STARTER_WIDTHS as $w) {
            $copy = self::STARTER.'/'.$w.'/'.pathinfo($file, PATHINFO_FILENAME).'.webp';
            if ($w < $width && is_file(public_path($copy))) {
                $choice[] = asset($copy).' '.$w.'w';
            }
        }
        if ($choice !== [] && $width < max(self::STARTER_WIDTHS)) {
            $choice[] = asset(self::STARTER.'/'.$file).' '.$width.'w';
        }

        return $choice === [] ? null : implode(', ', $choice);
    }

    /** One photo of such a list as it is kept: the caption in both languages and the size of the picture. */
    public static function item(array $item = []): array
    {
        return [
            'cap' => ['ar' => (string) ($item['cap']['ar'] ?? ''), 'en' => (string) ($item['cap']['en'] ?? '')],
            'w' => isset($item['w']) ? (int) $item['w'] : null,
            'h' => isset($item['h']) ? (int) $item['h'] : null,
        ];
    }

    /** The size of a picture file, for the layout of «أفكار الديكور»; unknown for a file that is not a picture PHP can read (HEIC). @return array{w: ?int, h: ?int} */
    public static function size(?string $path): array
    {
        $size = $path !== null && is_file($path) ? @getimagesize($path) : false;

        return ['w' => $size ? $size[0] : null, 'h' => $size ? $size[1] : null];
    }

    public static function storePreview(array $sections): string
    {
        $token = Str::random(32);
        Cache::put('website-preview:'.$token, $sections, now()->addMinutes(self::PREVIEW_MINUTES));

        return $token;
    }

    public static function preview(string $token): ?array
    {
        return Cache::get('website-preview:'.$token);
    }
}
