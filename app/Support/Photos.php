<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Photo rules and storage (FSD CMP-06, §7.2). The browser compresses JPG, PNG and WEBP to about
 * 1600 px before uploading; HEIC is uploaded as it is. Up to 10 photos per field, 10 MB each.
 */
final class Photos
{
    public const MAX_PER_FIELD = 10;

    public const MAX_KB = 10 * 1024;

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'heic', 'heif', 'webp'];

    /** Validation of one uploaded photo: E-010 for the type, E-011 for the size. */
    public static function rules(): array
    {
        return ['required', 'file', 'extensions:'.implode(',', self::EXTENSIONS), 'max:'.self::MAX_KB];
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
