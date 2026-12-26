<?php

namespace App\Livewire\Warehouse\Concerns;

use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Media;
use App\Support\Photos;
use App\Support\Refusal;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The photos, the note and the confirmation of a warehouse job: one component for WH-02 and WH-03 (TaskPage, US-056 and
 * US-057) and WH-05 (US-059), with the view livewire/warehouse/partials/proof.
 *
 * - A photo is saved the moment it is uploaded, so «الرجوع» keeps it: up to 10, and «×» asks C-003 first.
 * - The note (255) is saved when he leaves the field.
 * - confirm(), after its own question, refuses without a photo (E-502) and when the row has changed since he opened it (E-905).
 *
 * Every write locks the row and looks at it again, because it may have been cancelled, held or confirmed meanwhile. A
 * refused write changes nothing and says why, and the page is drawn again with the row as it is now.
 */
trait ConfirmsWithPhotos
{
    use WithFormFeedback;
    use WithPhotos {
        WithPhotos::addPhoto as private takePhoto;
    }
    use WithVersion;

    private const NOTE_MAX = 255;

    public string $note = '';

    /** The task or the shipment, locked; null when it is gone. */
    abstract protected function lockedRecord(): ?Model;

    /** Why he cannot work on it any more (E-504 or E-905); null while he can. */
    abstract protected function closed(Model $record): ?string;

    /** The line in «السجل» for a photo added or deleted, with the number of photos before and after. */
    abstract protected function logPhoto(string $action, Model $record, int $before, int $after): void;

    /** What confirming writes. A check of the screen's own throws its Refusal here. */
    abstract protected function confirmed(Model $record): void;

    /** The success message and the list it goes back to. */
    abstract protected function leave(): void;

    /** The column of the note and the collection of the photos. */
    protected function noteColumn(): string
    {
        return 'note';
    }

    protected function photoCollection(): string
    {
        return 'photos';
    }

    protected function openProof(Model $record): void
    {
        $this->keepVersion($record);
        $this->note = (string) $record->{$this->noteColumn()};
    }

    /* ---------- the photos (CMP-06) ---------- */

    /** Called by the browser after each upload (public/js/dania-photos.js); the field is always this one. */
    public function addPhoto(string $field, int $max = Photos::MAX_PER_FIELD): void
    {
        $this->write(function (Model $record) use ($max) {
            $this->loadPhotos('photos', $record, $this->photoCollection());   // the limit counts what is saved now
            $before = count($this->photos['photos']);
            $this->takePhoto('photos', $max);   // E-010 to E-013
            if (count($this->photos['photos']) > $before) {
                $this->savePhotos('photos', $record, $this->photoCollection());
                $this->logPhoto('photo_add', $record, $before, $before + 1);
            }
        });
        $this->photoUpload = null;
    }

    /** «×» after C-003. The photo is the one he saw at that place, whatever was added or deleted since. */
    public function removePhoto(string $field, int $index): void
    {
        $id = $this->photos['photos'][$index]['id'] ?? null;
        $this->write(function (Model $record) use ($id) {
            $photos = Media::of($record, $this->photoCollection())->get();
            if ($photo = $photos->firstWhere('id', $id)) {
                $this->logPhoto('photo_delete', $record, $photos->count(), $photos->count() - 1);
                Photos::delete($photo);
            }
        });
    }

    /* ---------- the note ---------- */

    public function updatedNote(): void
    {
        $this->checkNote();
        $this->write(function (Model $record) {
            $seen = (int) $record->version === $this->version;
            $note = trim($this->note);
            $record->update([$this->noteColumn() => $note === '' ? null : $note]);
            if ($seen) {
                $this->keepVersion($record);   // his own change; one made by someone else still stops his confirmation
            }
        });
    }

    private function checkNote(): void
    {
        $this->validateForm(['note' => ['nullable', 'string', 'max:'.self::NOTE_MAX]], ['note.max' => msg('E-009', ['الحد' => self::NOTE_MAX])]);
    }

    /* ---------- the confirmation ---------- */

    public function confirm(): void
    {
        $this->checkNote();
        $done = $this->write(function (Model $record) {
            if ((int) $record->version !== $this->version) {
                throw new Refusal(['E-905', []]);
            }
            if (Media::of($record, $this->photoCollection())->doesntExist()) {
                throw new Refusal(['E-502', []]);
            }
            $this->confirmed($record);
        });
        if ($done) {
            $this->leave();
        }
    }

    /** One write on the locked row; false when it was refused, with nothing saved and the reason on the screen. */
    protected function write(Closure $change): bool
    {
        try {
            DB::transaction(function () use ($change) {
                $record = $this->lockedRecord() ?? throw new Refusal(['E-904', []]);
                if ($why = $this->closed($record)) {
                    throw new Refusal([$why, []]);
                }
                $change($record);
            });
        } catch (Refusal $e) {
            $this->toast(msg(...$e->refusal), 'e', $e->refusal[0] === 'E-905');

            return false;
        }

        return true;
    }
}
