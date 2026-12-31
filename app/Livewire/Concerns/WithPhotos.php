<?php

namespace App\Livewire\Concerns;

use App\Models\Media;
use App\Support\Photos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Photo fields in a Livewire form (FSD CMP-06). The browser uploads one photo at a time into
 * $photoUpload and then calls addPhoto(); nothing is stored for the owner until the form is saved.
 *
 *     use WithFormFeedback, WithPhotos;
 *     public function mount(Booking $b) { $this->loadPhotos('photos', $b, 'booking'); }
 *     // view:  <x-photos field="photos" label="الصور" :items="$this->photoItems('photos')" />
 *     // save:  $this->savePhotos('photos', $booking, 'booking');
 */
trait WithPhotos
{
    use WithFileUploads;

    /** The photo being uploaded right now (one at a time, see public/js/dania-photos.js). */
    public $photoUpload = null;

    /**
     * Each field's photos in display order: a saved one has its media id, a new one its upload.
     * Locked: the browser cannot point it at another file or another owner's photo.
     *
     * @var array<string, list<array{id: ?int, tmp: ?string}>>
     */
    #[Locked]
    public array $photos = [];

    /** Saved photos the user deleted; they are removed when the form is saved. */
    #[Locked]
    public array $removedPhotos = [];

    public function loadPhotos(string $field, Model $owner, string $collection): void
    {
        $this->photos[$field] = Media::of($owner, $collection)->pluck('id')
            ->map(fn ($id) => ['id' => $id, 'tmp' => null])->all();
    }

    /** Called by the browser after each upload: checks the photo (E-010, E-011, E-012) and adds it. */
    public function addPhoto(string $field, int $max = Photos::MAX_PER_FIELD): void
    {
        $max = min($max, $this->photoLimit($field));
        $file = $this->photoUpload;
        $this->photoUpload = null;

        if (count($this->photos[$field] ?? []) >= $max) {
            $this->toast(msg('E-012', ['الحد' => $max]), 'e');

            return;
        }

        $v = Validator::make(['photo' => $file], ['photo' => Photos::rules()], Photos::messages('photo'));
        if ($v->fails() || ! $file instanceof TemporaryUploadedFile) {
            $this->toast($v->errors()->first('photo') ?: msg('E-013'), 'e');

            return;
        }

        $this->photos[$field][] = ['id' => null, 'tmp' => $file->getFilename()];
    }

    /** The most photos a field may hold: 10 (CMP-06) unless the screen allows more, as SET-12's gallery (60). */
    protected function photoLimit(string $field): int
    {
        return Photos::MAX_PER_FIELD;
    }

    /** «×» on a photo, after C-003 in the browser. */
    public function removePhoto(string $field, int $index): void
    {
        $item = $this->photos[$field][$index] ?? null;
        if (! $item) {
            return;
        }

        if ($item['id']) {
            $this->removedPhotos[] = $item['id'];
        }

        array_splice($this->photos[$field], $index, 1);
    }

    /** Call it in the form's save, after the owner is saved. */
    protected function savePhotos(string $field, Model $owner, string $collection): void
    {
        Photos::sync($owner, $collection, $this->photos[$field] ?? [], $this->removedPhotos, (int) auth()->id());
        $this->removedPhotos = [];
        $this->loadPhotos($field, $owner, $collection);
    }

    /**
     * The thumbnails of a field for <x-photos>.
     *
     * @return list<array{url: ?string, label: string}>
     */
    public function photoItems(string $field): array
    {
        $media = Media::whereIn('id', array_filter(array_column($this->photos[$field] ?? [], 'id')))->get()->keyBy('id');

        return array_map(fn (array $item) => $this->photoItem($item, $media), $this->photos[$field] ?? []);
    }

    /**
     * One thumbnail: a saved photo from its media row, a new one from its upload. A screen that holds photos of another
     * kind (SET-12: the photos delivered with the landing page) draws them here.
     *
     * @param  Collection<int, Media>  $media  the saved photos of the field, by id
     * @return array{url: ?string, label: string}
     */
    protected function photoItem(array $item, Collection $media): array
    {
        if ($item['id']) {
            $m = $media->get($item['id']);

            return ['url' => $m?->url(), 'label' => strtoupper(pathinfo((string) $m?->path, PATHINFO_EXTENSION))];
        }

        $file = TemporaryUploadedFile::createFromLivewire($item['tmp']);

        return [
            'url' => $file->isPreviewable() ? $file->temporaryUrl() : null,
            'label' => strtoupper($file->getClientOriginalExtension()),
        ];
    }
}
