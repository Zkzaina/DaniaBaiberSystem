<?php

namespace App\Support;

use App\Models\Media;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Photo rules and storage (FSD CMP-06, §7.2). The browser compresses JPG, PNG and WEBP to about
 * 1600 px before uploading; HEIC is uploaded as it is. Up to 10 photos per field, 10 MB each.
 *
 * A name proves nothing about a file: what it is, is read from how it begins (typeOf). A file that is not one of
 * the pictures kept here is refused when it is uploaded, and one already stored is never shown in the browser.
 */
final class Photos
{
    public const MAX_PER_FIELD = 10;

    public const MAX_KB = 10 * 1024;

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'heic', 'heif', 'webp'];

    /** How a HEIC photo names its format in its first box; «mif1» and «msf1» are the general HEIF names. */
    private const HEIC = ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'hevm', 'hevs'];

    private const HEIF = ['mif1', 'msf1'];

    /** The bytes that are enough to tell the type of a picture. */
    private const START = 32;

    /** Validation of one uploaded photo: E-010 for the type, E-011 for the size. */
    public static function rules(): array
    {
        return ['required', 'file', 'extensions:'.implode(',', self::EXTENSIONS), 'max:'.self::MAX_KB, self::isPicture(...)];
    }

    /** The file must begin as a picture does, whatever its name says: a page or a drawing named «.jpg» is refused (E-010). */
    private static function isPicture(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || self::typeOf(self::start($value)) === null) {
            $fail(msg('E-010'));
        }
    }

    private static function start(UploadedFile $file): string
    {
        $stream = $file instanceof TemporaryUploadedFile ? $file->readStream() : @fopen((string) $file->getRealPath(), 'rb');
        if (! is_resource($stream)) {
            return '';
        }
        $start = (string) fread($stream, self::START);
        fclose($stream);

        return $start;
    }

    /**
     * The type of a picture from its first bytes: JPEG, PNG, WEBP, HEIC or HEIF. Null for anything else, a web page
     * and a drawing with script in it (SVG) included.
     */
    public static function typeOf(string $start): ?string
    {
        $format = substr($start, 4, 4) === 'ftyp' ? substr($start, 8, 4) : null;

        return match (true) {
            str_starts_with($start, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($start, "\x89PNG\r\n\x1A\n") => 'image/png',
            str_starts_with($start, 'RIFF') && substr($start, 8, 4) === 'WEBP' => 'image/webp',
            in_array($format, self::HEIC, true) => 'image/heic',
            in_array($format, self::HEIF, true) => 'image/heif',
            default => null,
        };
    }

    /**
     * A stored photo as the answer to the browser (FSD §7.2). It is shown only when its content is a picture, and
     * under that picture's type. Anything else, whatever its name, can only be saved as a file: a page never opens
     * on the system's own address, where it could act as the person looking at it.
     */
    public static function response(string $disk, string $path, array $headers = []): StreamedResponse
    {
        $storage = Storage::disk($disk);
        $stream = $storage->readStream($path);
        $type = self::typeOf(is_resource($stream) ? (string) fread($stream, self::START) : '');
        if (is_resource($stream)) {
            fclose($stream);
        }

        return $storage->response($path, null, $headers + [
            'Content-Type' => $type ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",   // even opened by itself, it runs nothing
        ], $type ? 'inline' : 'attachment');
    }

    public static function messages(string $field): array
    {
        return [
            "{$field}.extensions" => msg('E-010'),
            "{$field}.max" => msg('E-011'),
            "{$field}.required" => msg('E-013'),
            "{$field}.file" => msg('E-013'),
        ];
    }

    /** Stores one file for an owner and returns its media row. */
    public static function store(UploadedFile $file, Model $owner, string $collection, int $sort, int $userId): Media
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?? 'jpg'));
        $dir = Str::slug(class_basename($owner->getMorphClass())).'/'.$owner->getKey();
        $path = $file->storeAs($dir, Str::uuid().'.'.$ext, Media::diskFor($owner));

        return Media::create([
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
            'collection' => $collection,
            'path' => $path,
            'sort' => $sort,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Saves a photo field when its form is saved: removes the photos the user deleted (C-003),
     * stores the new uploads and keeps the order shown in the field.
     *
     * @param  list<array{id: ?int, tmp: ?string}>  $items  the field as it is now
     * @param  list<int>  $removedIds
     */
    public static function sync(Model $owner, string $collection, array $items, array $removedIds, int $userId): void
    {
        DB::transaction(function () use ($owner, $collection, $items, $removedIds, $userId) {
            Media::of($owner, $collection)->whereIn('id', $removedIds)->get()
                ->each(fn (Media $m) => self::delete($m));

            $existing = Media::of($owner, $collection)->get()->keyBy('id');

            foreach (array_values($items) as $sort => $item) {
                if (! empty($item['id'])) {
                    $existing->get($item['id'])?->update(['sort' => $sort]);
                } elseif (! empty($item['tmp'])) {
                    self::store(TemporaryUploadedFile::createFromLivewire($item['tmp']), $owner, $collection, $sort, $userId);
                }
            }
        });
    }

    /** A new file and media row for another owner, from an existing photo («نسخ» in the catalogue, US-023). */
    public static function copy(Media $media, Model $owner, string $collection, int $sort, int $userId): Media
    {
        $dir = Str::slug(class_basename($owner->getMorphClass())).'/'.$owner->getKey();
        $path = $dir.'/'.Str::uuid().'.'.pathinfo($media->path, PATHINFO_EXTENSION);
        Storage::disk(Media::diskFor($owner))->writeStream($path, Storage::disk($media->disk())->readStream($media->path));

        return Media::create([
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
            'collection' => $collection,
            'path' => $path,
            'sort' => $sort,
            'uploaded_by' => $userId,
        ]);
    }

    public static function delete(Media $media): void
    {
        Storage::disk($media->disk())->delete([$media->path, ...WebsitePhotos::copies($media)]);   // and its smaller copies (US-071)
        $media->delete();
    }
}
