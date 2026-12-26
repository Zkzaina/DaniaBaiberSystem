<?php

namespace Tests\Support;

use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\Media;
use App\Models\User;
use App\Support\WebsiteCatalogue;
use App\Support\WebsiteContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** What the public website shows, for its tests (US-071 and the website stories after it). Numbers are made up. */
final class Website
{
    /** «فرع السوق» with everything filled in, then «فرع المول» with only a name. @return array{0: Branch, 1: Branch} */
    public static function branches(): array
    {
        return [
            Branch::create(['name' => 'فرع السوق', 'name_en' => 'Souq branch', 'phone' => '962790000001', 'whatsapp' => '962790000002',
                'address_ar' => 'شارع الهاشمي', 'address_en' => 'Al-Hashmi Street', 'hours_ar' => 'يومياً 10 إلى 9', 'map_url' => 'https://maps.example.com/souq', 'sort' => 1]),
            Branch::create(['name' => 'فرع المول', 'sort' => 2]),
        ];
    }

    /** A row of the catalogue («service», «package», «kosha» or «product») on the website at «350 د.أ». */
    public static function item(string $kind, array $attributes = []): Model
    {
        return WebsiteCatalogue::$sources[$kind][1]::factory()->create($attributes + ['show_on_website' => true, 'price_display' => 'price', 'display_price_fils' => 350_000]);
    }

    /** SET-12 fields, saved as «حفظ ونشر» does. */
    public static function content(string $section, array $fields): void
    {
        $row = WebsiteContent::row($section);
        $row->update(['content' => array_replace_recursive($row->content, $fields)]);
    }

    /** A photo with a real picture of this size; Storage::fake() the disks first. */
    public static function photo(Model $owner, string $collection = 'photos', int $width = 60, int $height = 80, string $type = 'jpeg'): Media
    {
        $picture = imagecreatetruecolor($width, $height);
        imagefill($picture, 0, 0, imagecolorallocate($picture, 119, 29, 54));
        ob_start();
        ('image'.$type)($picture);
        Storage::disk(Media::diskFor($owner))->put($path = 'web/'.Str::uuid().'.'.$type, ob_get_clean());

        return Media::create(['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey(), 'collection' => $collection, 'path' => $path,
            'sort' => Media::of($owner, $collection)->count(), 'uploaded_by' => User::query()->value('id') ?? User::factory()->create()->id]);
    }

    /** A photo of «المعرض» with its caption, in a category of WebsiteContent::GALLERY_CATEGORIES. */
    public static function galleryPhoto(string $ar = '', string $en = '', string $category = 'other', int $width = 60, int $height = 80): Media
    {
        $media = self::photo(WebsiteContent::row('gallery'), 'gallery', $width, $height);
        GalleryImage::create(['media_id' => $media->id, 'category' => $category, 'caption_ar' => $ar, 'caption_en' => $en, 'sort' => $media->sort]);

        return $media;
    }

    /** The part of a page from one section to the next, to look inside it. */
    public static function section(string $html, string $name): string
    {
        return Str::before(Str::after($html, 'data-section="'.$name.'"'), '</section>');
    }
}
