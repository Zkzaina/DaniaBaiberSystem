<?php

namespace App\Livewire\Bookings;

use App\Enums\AutoFill;
use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\OrganizationCategory;
use App\Support\Organisation;
use App\Support\Refusal;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * ORG-01 · التنظيمات (US-050): the arrangement details of an event booking, opened from BKG-07 («التنظيمات» and «فتح
 * التنظيمات»), from BKG-01 («⋮ التنظيمات») and from ORG-02. It is a page of its own that looks like a window; «إلغاء»
 * and «×» go back to the screen that opened it. The rules are in App\Support\Organisation.
 */
class OrganisationWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    /** Where «إلغاء» and «×» go: ORG-02 when the sheet opened this window, else BKG-07 (US-051). */
    #[Locked]
    public string $back = '';

    /** The version the form opened (0 when nothing is saved yet); a save checks it (E-905). */
    #[Locked]
    public int $opened = 0;

    /** «الوقت» (field 1): empty = the booking's time. */
    public string $time = '';

    /** The category lines in the order shown: uid (the row key), category_id, name, active, value. */
    public array $lines = [];

    public function mount(Booking $booking): void
    {
        abort_unless(Organisation::eligible($booking), 404);

        $this->bookingId = $booking->id;
        $back = request()->query('back');
        $this->back = is_string($back) && str_starts_with($back, '/organisation') ? $back : '';
        $this->load();
    }

    /** Checked on every request (BR-004: the warehouse has no access to arrangements). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    private function booking(): Booking
    {
        $b = Booking::query()->find($this->bookingId);
        abort_if($b === null, 404);

        return $b;
    }

    private function load(): void
    {
        $state = Organisation::state($this->booking());

        $this->opened = $state['version'];
        $this->time = $state['time'];
        $this->lines = array_map(fn (array $l) => $l + ['uid' => Str::random(8)], $state['lines']);
        $this->resetErrorBag();
    }

    /** «+ تصنيف»: adds a line for an active category not added yet; a venue category starts with the booking's venue. */
    public function addLine(int $categoryId): void
    {
        $b = $this->booking();
        if (Organisation::readOnly($b)) {
            return;
        }
        $this->resetErrorBag('pick');

        if (collect($this->lines)->contains('category_id', $categoryId)) {
            $this->addError('pick', msg('E-201'));
            $this->dispatch('dania-invalid');

            return;
        }

        $category = OrganizationCategory::query()->where('is_active', true)->find($categoryId);
        if ($category === null) {
            $this->toast(msg('E-904'), 'e');

            return;
        }

        $this->lines[] = [
            'uid' => Str::random(8),
            'category_id' => $category->id,
            'name' => $category->name,
            'active' => true,
            'auto' => $category->auto_fill === AutoFill::Venue,
            'value' => $category->auto_fill === AutoFill::Venue ? (string) ($b->venue ?? '') : '',
        ];
        $this->dispatch('organisation-line-added', uid: end($this->lines)['uid']);
    }

    /** «×» on a line: removed from the window; the save applies it. */
    public function removeLine(string $uid): void
    {
        $this->lines = array_values(array_filter($this->lines, fn (array $l) => $l['uid'] !== $uid));
    }

    /** «استعادة من الحجز» on the venue line, or on the time. */
    public function restoreVenue(string $uid): void
    {
        $venue = (string) ($this->booking()->venue ?? '');
        foreach ($this->lines as $i => $l) {
            if ($l['uid'] === $uid) {
                $this->lines[$i]['value'] = $venue;
            }
        }
    }

    public function restoreTime(): void
    {
        $this->time = Organisation::defaultTime($this->booking());
    }

    /** «حفظ»: checks the fields (E-001 under an empty line, E-009), then saves and shows S-201. */
    public function save(): void
    {
        $b = $this->booking();
        if (Organisation::readOnly($b)) {
            $this->toast(msg('E-118'), 'e');

            return;
        }

        $this->resetErrorBag();
        $ok = true;
        if (mb_strlen(trim($this->time)) > Organisation::MAX_TIME) {
            $this->addError('time', msg('E-009', ['الحد' => (string) Organisation::MAX_TIME]));
            $ok = false;
        }
        foreach ($this->lines as $l) {
            $value = trim($l['value']);
            if ($value === '') {
                $this->addError('lines.'.$l['uid'].'.value', msg('E-001'));
                $ok = false;
            } elseif (mb_strlen($value) > Organisation::MAX_VALUE) {
                $this->addError('lines.'.$l['uid'].'.value', msg('E-009', ['الحد' => (string) Organisation::MAX_VALUE]));
                $ok = false;
            }
        }
        if (! $ok) {
            $this->dispatch('dania-invalid');

            return;
        }

        try {
            Organisation::save(
                $b,
                $this->time,
                array_map(fn (array $l) => ['category_id' => (int) $l['category_id'], 'value' => $l['value']], $this->lines),
                $this->opened,
                auth()->user(),
            );
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e');

            return;
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e');

            return;
        }

        $this->load();
        $this->toast(msg('S-201'));
    }

    public function render()
    {
        $b = $this->booking();
        $readOnly = Organisation::readOnly($b);
        $usedIds = collect($this->lines)->pluck('category_id')->all();

        return view('livewire.bookings.organisation-window', [
            'booking' => $b,
            'readOnly' => $readOnly,
            'defaultTime' => Organisation::defaultTime($b),
            'venue' => (string) ($b->venue ?? ''),
            'team' => Organisation::team($b),
            'choices' => OrganizationCategory::query()->where('is_active', true)
                ->whereNotIn('id', $usedIds)->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            'hasCategories' => OrganizationCategory::query()->exists(),
            'closeUrl' => $this->back !== '' ? $this->back : route('bkg07', $b->id),
        ])->layout('components.layouts.app', ['title' => 'التنظيمات', 'screen' => 'ORG-01']);
    }
}
