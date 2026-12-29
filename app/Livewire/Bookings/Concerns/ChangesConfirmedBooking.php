<?php

namespace App\Livewire\Bookings\Concerns;

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Media;
use App\Models\WarehouseTask;
use App\Support\Audit;
use App\Support\BookingChanges;
use App\Support\BookingDifference;
use App\Support\BookingLineChanges;
use App\Support\BookingLines;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * US-087 for BKG-05 and BKG-06: «حفظ التعديلات» of a confirmed booking, by the same rules as BKG-03. The basics, the photos, the
 * lines and the final price change; the transport and the payments are read only. The form gives
 * validated values through changedValues() and holds the version (WithVersion) and the photos (WithPhotos).
 */
trait ChangesConfirmedBooking
{
    /** A confirmed, postponed, delivered or returned booking is open: only «حفظ التعديلات» saves. */
    public bool $editing = false;

    /** The columns of the form as they stand, or null when a field is wrong (its message is shown). */
    abstract protected function changedValues(): ?array;

    private static function isChangeable(Booking $b): bool
    {
        return in_array($b->status, [BookingStatus::Confirmed, BookingStatus::Postponed, BookingStatus::Delivered, BookingStatus::Returned], true);
    }

    /** Whether the form must keep a line of this kind (E-104, E-105): always, but for an older booking saved without any. */
    protected function hadLine(LineType $type): bool
    {
        return ! $this->editing || BookingItem::query()->where('booking_id', $this->bookingId)->where('line_type', $type->value)->exists();
    }

    /**
     * Before C-113: the checks, then the names that will get a message; an empty list saves at once, null means a wrong field.
     *
     * @return list<string>|null
     */
    public function checkChanges(): ?array
    {
        $b = Booking::query()->find($this->bookingId);
        $values = $this->editing && $b ? $this->changedValues() : null;
        if ($values === null) {
            return null;
        }

        return BookingChanges::names(BookingChanges::plan($b, $values, $this->lines));
    }

    /** After C-113: one transaction under the version check (E-905); the messages leave after the commit. Then BKG-07, S-103. */
    public function saveChanges()
    {
        $values = $this->editing ? $this->changedValues() : null;
        if ($values === null) {
            return null;
        }

        $opened = $this->version;
        try {
            $saved = DB::transaction(fn () => $this->writeChanges($values));
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1] ?? []), 'e', true);   // E-109: nothing was written

            return null;
        } catch (\Throwable $e) {
            $this->version = $opened;   // rolled back
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }
        if ($saved === null) {
            return null;   // E-905: the inputs stay
        }
        [$booking, $plan, $tasks] = $saved;
        if ($plan !== null) {
            BookingChanges::notify($booking, $plan, $tasks);
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-103', ['الرقم' => $booking->number]), 'kind' => 's']);

        return $this->redirectRoute('bkg07', ['booking' => $booking->id], navigate: false);
    }

    /** @return array{0: Booking, 1: ?array, 2: list<array{0: WarehouseTask, 1: string, 2: string}>}|null */
    private function writeChanges(array $values): ?array
    {
        $b = Booking::query()->lockForUpdate()->find($this->bookingId);
        if (! $b || ! self::isChangeable($b) || (int) $b->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $plan = BookingChanges::plan($b, $values, $this->lines);
        $stock = BookingLineChanges::reserve($b, $this->lines);
        $b->fill($values);
        $b->withAuditRows([...$this->photoRows($b), ...$plan['audit'], ...BookingDifference::rows($b)]);
        if (! $b->isDirty() && $b->extraAuditRows === []) {
            return [$b, null, []];   // nothing changed
        }
        if (! $this->saveVersioned($b)) {
            return null;
        }
        $this->savePhotos('photos', $b, Booking::PHOTOS);
        BookingDifference::move($b, auth()->user());   // paid above the new price: to her credit (BR-080)

        return [$b, $plan, BookingChanges::apply($b, $plan, $stock, auth()->user())];
    }

    /** «مراجعة التغييرات»: the rows the save would write, from fields that are already valid. */
    protected function changeRows(?array $values): array
    {
        $b = Booking::query()->find($this->bookingId);

        return $b && $values !== null
            ? [...$b->previewChanges($values), ...BookingLines::changes($b, $this->lines), ...$this->photoRows($b), ...BookingDifference::rows((clone $b)->fill($values))]
            : [];
    }

    private function photoRows(Booking $b): array
    {
        $before = Media::of($b, Booking::PHOTOS)->pluck('id')->all();
        $after = array_column($this->photos['photos'] ?? [], 'id');

        return $before === $after ? [] : [Audit::row('الصور', count($before).' صور', count($this->photos['photos'] ?? []).' صور')];
    }
}
