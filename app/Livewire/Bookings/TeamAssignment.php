<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\CostumeColor;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\User;
use App\Support\ArabicSearch;
use App\Support\BookingTeam;
use App\Support\BookingTransport;
use App\Support\Money;
use App\Support\Refusal;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * BKG-09 · تعيين شخص في الفريق (US-037-a): a window to assign a freelancer or an internal user with a role, an amount,
 * a costume colour and a note (FSD BKG-09).
 * - From BKG-07 (a saved booking, the team tab): the row is saved at once by BookingTeam::save(); the page closes the window.
 * - From BKG-03 step 3 (a draft not saved yet): nothing is saved here; the checked row goes back to the form as
 *   «team-row-saved», and the form saves the whole team with the booking.
 * The checks are BookingTeam::check(), the same ones the save uses.
 */
class TeamAssignment extends Component
{
    use WithFormFeedback;

    /** BKG-07: the booking whose team this is; null in BKG-03, where the team is not saved yet. */
    #[Locked]
    public ?int $bookingId = null;

    /** BKG-07: the assignment being edited; null for «تعيين شخص». */
    #[Locked]
    public ?int $assignmentId = null;

    /** BKG-03: the index of the row being edited in the form's team, null for a new row. */
    #[Locked]
    public ?int $index = null;

    /**
     * US-037-c: BKG-07 «تعديل المواصلات» picked a driver («freelancer:12») who has no assignment yet. The role is
     * «سائق», and saving makes him the booking's driver (BookingTransport::set).
     */
    #[Locked]
    public ?string $driverKey = null;

    /** BKG-03: the other rows of the form's team, for E-113. */
    #[Locked]
    public array $others = [];

    /** BKG-03: the row being edited, as the form keeps it (id, kind, person_id, role, amount, color_id, note). */
    #[Locked]
    public array $prefill = [];

    /** Locked when the amount is paid (E-123). */
    #[Locked]
    public bool $amountLocked = false;

    public string $kind = PersonType::Freelancer->value;

    public ?int $personId = null;

    public string $role = '';

    public string $amount = '';

    public string $colorId = '';

    public string $note = '';

    public string $search = '';

    public function mount(): void
    {
        if ($this->bookingId && $this->assignmentId) {
            $a = BookingAssignment::with(['payable', 'role', 'freelancer', 'user', 'costumeColor'])->find($this->assignmentId);
            if ($a) {
                $this->kind = $a->person_type->value;
                $this->personId = (int) ($a->person_type === PersonType::Freelancer ? $a->freelancer_id : $a->user_id);
                $this->role = (string) $a->role?->name;
                $this->amount = Money::forInput((int) $a->amount_fils);
                $this->colorId = (string) $a->costume_color_id;
                $this->note = (string) $a->note;
                $this->amountLocked = $a->payable !== null && (int) $a->payable->paid_fils > 0;
            }

            return;
        }

        if ($this->driverKey !== null && $parsed = BookingTransport::parseKey($this->driverKey)) {
            $this->kind = $parsed['kind'];
            $this->personId = $parsed['person_id'];
            $this->role = BookingTransport::ROLE;
            $this->fillAmount();   // the usual fee of the driver role (BR-051)
            $this->amount = $this->amount === '' && $this->kind === PersonType::User->value ? '0' : $this->amount;

            return;
        }

        if ($this->prefill) {
            $this->kind = (string) $this->prefill['kind'];
            $this->personId = (int) $this->prefill['person_id'];
            $this->role = (string) $this->prefill['role'];
            $this->amount = (string) $this->prefill['amount'];
            $this->colorId = (string) ($this->prefill['color_id'] ?? '');
            $this->note = (string) ($this->prefill['note'] ?? '');
        }
    }

    /** The kind is chosen only for a new assignment (BKG-09 field 1). */
    public function setKind(string $kind): void
    {
        if ($this->assignmentId || $this->index !== null || $this->driverKey !== null || ! in_array($kind, [PersonType::Freelancer->value, PersonType::User->value], true)) {
            return;
        }
        $this->kind = $kind;
        $this->personId = null;
        $this->role = '';
        $this->amount = '';
    }

    /** A person is picked from the list (field 2): the first role of a freelancer is offered, and the usual fee fills in. */
    public function pick(int $id): void
    {
        $this->personId = $id;
        if ($this->kind === PersonType::Freelancer->value && $this->role === '') {
            $this->role = (string) $this->personRoles()->first()?->name;
        }
        $this->fillAmount();
    }

    /** The role was chosen or typed (field 3): the amount fills with the usual fee of the role (BR-051, AC-2). */
    public function fillAmount(): void
    {
        $role = trim($this->role);
        if ($this->kind === PersonType::Freelancer->value && $this->personId && $role !== '') {
            $folded = ArabicSearch::fold($role);
            $fee = Freelancer::query()->whereKey($this->personId)->first()?->roles()->get()
                ->first(fn (FreelancerRole $r) => ArabicSearch::fold($r->name) === $folded)?->pivot?->usual_fee_fils;
            if ($fee !== null) {
                $this->amount = Money::forInput((int) $fee);
            }

            return;
        }
        if ($this->kind === PersonType::User->value && $this->amount === '') {
            $this->amount = '0';   // a user's amount defaults to 0 (A-39)
        }
    }

    /** «تعيين» or «حفظ» (#1, #2): checked here; saved (BKG-07) or handed back to the form (BKG-03). */
    public function save(): void
    {
        $this->resetErrorBag();
        $raw = [
            'kind' => $this->kind,
            'person_id' => $this->personId,
            'role' => $this->driverKey !== null ? BookingTransport::ROLE : $this->role,
            'amount' => $this->amount,
            'color_id' => $this->colorId,
            'note' => $this->note,
        ];

        try {
            if ($this->bookingId === null) {
                $row = BookingTeam::check($raw, null, $this->others);
                $this->dispatch('team-row-saved', row: ['id' => $this->prefill['id'] ?? null, 'kind' => $this->kind, 'person_id' => $this->personId, 'role' => trim($this->role), 'amount' => $this->amount, 'color_id' => $this->colorId, 'note' => $this->note], index: $this->index);

                return;
            }

            $b = Booking::query()->findOrFail($this->bookingId);
            $current = $this->assignmentId ? BookingAssignment::query()->find($this->assignmentId) : null;
            if ($this->assignmentId && $current === null) {
                throw new Refusal(['E-905', []]);   // removed on another device: «حفظ» must not add the person again
            }
            $isNew = $current === null;
            BookingTeam::save($b, $current, $raw, auth()->user());
            if ($this->driverKey !== null) {
                BookingTransport::set($b, TransportType::Driver, $this->driverKey, auth()->user());
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
            $this->dispatch('dania-invalid');

            return;
        } catch (Refusal $e) {
            // cancelled or completed on another device since the window opened: the page shows its new status
            $this->toast(msg($e->refusal[0]), 'e');
            $this->dispatch('team-closed');

            return;
        }

        $announced = in_array($b->status, [BookingStatus::Confirmed, BookingStatus::Postponed], true);
        $this->toast(match (true) {
            $isNew && $announced => msg('S-106', ['الاسم' => $this->personName()]),
            $isNew => msg('S-107'),
            default => msg('S-001'),
        });
        $this->dispatch('team-closed');
    }

    /** «إلغاء التعيين» (#3) after C-105: removes the assignment (BKG-07) or the row (BKG-03). */
    public function remove(): void
    {
        if ($this->bookingId === null) {
            $this->dispatch('team-row-removed', index: $this->index);

            return;
        }
        $a = $this->assignmentId ? BookingAssignment::query()->with('booking')->find($this->assignmentId) : null;
        if ($a) {
            try {
                BookingTeam::remove($a->booking, $a, auth()->user());
                $this->toast(msg('S-108'));
            } catch (Refusal $e) {
                $this->toast(msg($e->refusal[0]), 'e');
            }
        }
        $this->dispatch('team-closed');
    }

    /** The window closed («إلغاء», «×»). */
    public function close(): void
    {
        $this->dispatch('team-closed');
    }

    /** The freelancer just saved in FRL-02 (short): he is picked, with the role that was asked for. */
    #[On('freelancer-saved')]
    public function freelancerSaved(int $id): void
    {
        $this->kind = PersonType::Freelancer->value;
        $this->pick($id);
    }

    private function personRoles()
    {
        if ($this->kind !== PersonType::Freelancer->value || ! $this->personId) {
            return collect();
        }

        return Freelancer::query()->whereKey($this->personId)->first()?->roles()->get() ?? collect();
    }

    private function personName(): string
    {
        if ($this->kind === PersonType::Freelancer->value) {
            return (string) Freelancer::query()->whereKey($this->personId)->value('name');
        }

        return (string) User::query()->whereKey($this->personId)->value('name');
    }

    public function render()
    {
        $isFreelancer = $this->kind === PersonType::Freelancer->value;
        $search = trim($this->search);

        $people = $isFreelancer
            ? Freelancer::assignable()
                ->when($search !== '', fn ($q) => $q->where('name_search', 'like', '%'.ArabicSearch::fold($search).'%'))
                ->limit(50)->get()
            : User::query()->where('is_active', true)->whereIn('role', [Role::AD, Role::EM])
                ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
                ->orderBy('name')->limit(50)->get();

        $own = $this->personRoles();
        $roleNames = $own->pluck('name')
            ->merge(FreelancerRole::choices()->pluck('name'))
            ->unique()->values();

        $person = $this->personId ? ($isFreelancer
            ? Freelancer::query()->find($this->personId)
            : User::query()->find($this->personId)) : null;

        return view('livewire.bookings.team-assignment', [
            'isFreelancer' => $isFreelancer,
            'people' => $people,
            'roleNames' => $roleNames,
            'colors' => CostumeColor::choices($this->colorId !== '' ? (int) $this->colorId : null),
            'person' => $person,
            'editing' => $this->assignmentId !== null || $this->index !== null,
            'newRole' => trim($this->role) !== '' && ! $roleNames->contains(trim($this->role)),
        ]);
    }
}
