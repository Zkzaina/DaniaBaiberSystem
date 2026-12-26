<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The photos of the public website (US-071): who may open one without signing in (FSD §7.2), and the smaller copies the
 * pages load so that a phone does not download the full photo (6.16, NFR-03).
 */
final class WebsitePhotos
{
    /** The widths offered: the logo, a card on a phone, a card on a computer or a photo across a phone. */
    public const WIDTHS = [160, 480, 960];

    /** A larger photo is sent as it is: opening it would take too much memory. */
    private const MAX_PIXELS = 25_000_000;

    private const QUALITY = 80;

    /**
     * Open to everyone: SET-12's photos, the business logo, and the photos of a catalogue item while it shows on the
     * website. Every other photo (bookings, warehouse, a hidden item) needs a signed-in user.
     */
    public static function isOpen(Media $media): bool
    {
        if ($media->isWebsite()) {
            return true;
        }
        if ($media->owner_type === (new Setting)->getMorphClass()) {
            return $media->collection === Setting::LOGO;
        }
        foreach (WebsiteCatalogue::$sources as [, $class]) {
            if ($media->owner_type === (new $class)->getMorphClass() && $media->collection === 'photos') {
                return $class::query()->onWebsite()->whereKey($media->owner_id)->exists();
            }
        }

        return false;
    }

    /** The photos of a catalogue item in their order (WEB-06). @return list<string> */
    public static function of(Model $item): array
    {
        return Media::of($item, 'photos')->pluck('id')->map(fn (int $id) => self::url($id))->all();
    }

    public static function url(int $mediaId, ?int $width = null): string
    {
        return route('website.photo', array_filter(['media' => $mediaId, 'width' => $width]));
    }

    /** The address of one width; a photo not saved yet («معاينة الموقع») has only its own. */
    public static function sized(string $url, int $width): string
    {
        return preg_match('~/site-photos/\d+$~', $url) ? $url.'/'.$width : $url;
    }

    /** The widths for the browser to choose from (the srcset attribute), or null when there is only one. */
    public static function srcset(string $url): ?string
    {
        $sizes = array_map(fn (int $w) => self::sized($url, $w).' '.$w.'w', array_slice(self::WIDTHS, 1));

        return self::sized($url, 480) === $url ? null : implode(', ', $sizes);
    }

    /** The logo uploaded in SET-07 (its «WEB» use), or the delivered one. */
    public static function logo(?int $width = 160): string
    {
        $media = Media::query()->where('owner_type', (new Setting)->getMorphClass())->where('collection', Setting::LOGO)
            ->orderBy('sort')->orderBy('id')->first();

        return $media ? self::url($media->id, $width) : asset(Settings::DEFAULT_LOGO);
    }

    /**
     * The file to send for a width: the copy, made the first time it is asked for and kept beside the photo on its own
     * disk; the photo itself when it is not wider, or when it cannot be opened here (HEIC).
     */
    public static function path(Media $media, ?int $width): string
    {
        if (! $width) {
            return $media->path;
        }
        $disk = Storage::disk($media->disk());
        $copy = self::copyPath($media, $width);
        if ($disk->exists($copy)) {
            return $copy;
        }
        $small = self::shrink((string) $disk->get($media->path), $width);
        if ($small === null) {
            return $media->path;
        }
        // written under another name first: a second visitor never gets half a file
        $disk->put($part = $copy.'.'.Str::random(8), $small);
        $disk->move($part, $copy);

        return $copy;
    }

    /** The copies of a photo, to delete with it. @return list<string> */
    public static function copies(Media $media): array
    {
        return array_map(fn (int $w) => self::copyPath($media, $w), self::WIDTHS);
    }

    private static function copyPath(Media $media, int $width): string
    {
        return preg_replace('~\.[^./]+$~', '', $media->path)."_{$width}.webp";
    }

    /** The photo at this width as WEBP; null when it is not wider, or not a picture that can be made smaller here. */
    private static function shrink(string $bytes, int $width): ?string
    {
        $size = @getimagesizefromstring($bytes);
        if (! $size || $size[0] <= $width || $size[0] * $size[1] > self::MAX_PIXELS || self::isTurned($bytes) || ! ($photo = @imagecreatefromstring($bytes))) {
            return null;
        }
        $small = imagecreatetruecolor($width, max(1, (int) round($size[1] * $width / $size[0])));
        imagealphablending($small, false);
        imagesavealpha($small, true);   // a PNG logo keeps its clear background
        imagecopyresampled($small, $photo, 0, 0, 0, 0, $width, imagesy($small), $size[0], $size[1]);
        ob_start();
        imagewebp($small, null, self::QUALITY);

        return ob_get_clean() ?: null;
    }

    /** A JPEG straight from a camera may carry a note to turn it, which a copy would lose. */
    private static function isTurned(string $bytes): bool
    {
        return (@exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes))['Orientation'] ?? 1) > 1;
    }
}
