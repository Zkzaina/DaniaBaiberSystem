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
 * - preview tokens: «معاينة الموقع» keeps the unsaved content for a short time under a token.
 */
final class WebsiteContent
{
    public const SECTIONS = ['home', 'about', 'gallery', 'contact', 'seo'];

    /** The photos of a tab: the media collection (also the form's photo field) and the most it may hold. */
    public const PHOTOS = ['home' => ['hero', 5], 'about' => ['photo', 1], 'gallery' => ['gallery', 60]];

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
