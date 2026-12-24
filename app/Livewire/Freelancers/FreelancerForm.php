<?php

namespace App\Livewire\Freelancers;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Rules\Amount;
use App\Rules\PhoneNumber;
use App\Support\ArabicSearch;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * FRL-02 · نموذج فري لانسر (US-021): a window in two modes (FSD FRL-02).
 * - full (from FRL-01 and later FRL-03): name, WhatsApp, roles with a usual fee each, notes, status;
 * - short (from BKG-09, linked by US-037-a): name, WhatsApp and one role.
 * Open it with the browser event «open-freelancer-form» {id?, short?, role?}.
 * A role that is not in SET-04 «أدوار الفري لانسرز» can be added by SA and AD in both modes, and by EM in the short
 * mode only (BR-054), checked on the server. It is created in the list when the form is saved («إضافة دور جديد»).
 * Changing a usual fee never changes the amounts of existing assignments (BR-051): they keep their own amount.
 */
class FreelancerForm extends Component
{
    use WithFormFeedback, WithVersion;

    /** Longest new role name (prototype; the list column holds 60). */
    public const ROLE_MAX = 50;

    #[Locked]
    public bool $open = false;

    #[Locked]
    public bool $short = false;

    /** The freelancer being edited; null for «فري لانسر جديد». */
    #[Locked]
    public ?int $freelancerId = null;

    public string $name = '';

    public string $whatsapp = '';

    /** The chosen roles, in the order chosen: a role id, or «n1», «n2»… for a role added in this form. */
    public array $picked = [];

    /** The roles added in this form: «n1» => name. */
    public array $newRoles = [];

    /** The usual fee typed for each chosen role, keyed like $picked (full mode). */
    public array $fees = [];

    /** The text typed in «دور غير موجود؟ اكتبيه هنا». */
    public string $newRole = '';

    public string $notes = '';

    public bool $is_active = true;

    /** Every request, Livewire's included: never for WH (FRL-02). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    #[On('open-freelancer-form')]
    public function openForm(?int $id = null, bool $short = false, string $role = ''): void
    {
        $this->resetErrorBag();
        $this->reset('name', 'whatsapp', 'picked', 'newRoles', 'fees', 'newRole', 'notes', 'is_active');
        $this->freelancerId = null;
        $this->short = $short;

        if ($id) {
            $f = Freelancer::with('roles')->find($id);
            if (! $f) {
                $this->toast(msg('E-904'), 'e');

                return;
            }
            $this->freelancerId = $f->id;
            $this->keepVersion($f);
            $this->name = $f->name;
            $this->whatsapp = Phone::format($f->whatsapp);
            $this->notes = (string) $f->notes;
            $this->is_active = $f->is_active;
            foreach ($f->feeMap() as $roleId => $fee) {
                $this->picked[] = (string) $roleId;
                $this->fees[(string) $roleId] = Money::forInput($fee);
            }
        } elseif (($role = trim($role)) !== '') {
            // from BKG-09: the role typed there (FRL-02 field 3)
            $this->newRole = mb_substr($role, 0, self::ROLE_MAX);
            if ($existing = $this->existingRole($this->newRole)) {
                $this->toggleRole($existing->id);
                $this->newRole = '';
            }
        }

        $this->open = true;
    }

    public function closeForm(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    /** Whether «إضافة «{الدور}» كدور جديد» is offered: SA and AD; EM in the short mode only (BR-054). */
    public function canAddRole(): bool
    {
        return $this->short || in_array(auth()->user()->role, [Role::SA, Role::AD], true);
    }

    /** The role chips: active roles in «الترتيب» order, the roles this person already has (even disabled), new ones last. */
    public function roleChips(): array
    {
        $ids = array_map('intval', array_filter($this->picked, 'is_numeric'));
        $chips = FreelancerRole::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $ids))
            ->ordered()->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all();
        foreach ($this->picked as $key) {
            if (isset($this->newRoles[$key])) {
                $chips[$key] = $this->newRoles[$key];
            }
        }

        return $chips;
    }

    /** The button text when the typed role is not in the list, else null (FRL-02 #1). */
    public function newRoleOffer(): ?string
    {
        $text = trim($this->newRole);
        if ($text === '' || ! $this->canAddRole() || $this->existingRole($text) || $this->pickedNew($text)) {
            return null;
        }

        return 'إضافة «'.$text.'» كدور جديد';
    }

    /** Whether a role with this name was already added in this form. */
    private function pickedNew(string $name): bool
    {
        $fold = ArabicSearch::fold($name);

        return collect($this->picked)->contains(fn ($k) => isset($this->newRoles[$k]) && ArabicSearch::fold($this->newRoles[$k]) === $fold);
    }

    /** A role of the list with this name, after the CMP-02 normalisation (A-58: disabled ones are not chosen again). */
    private function existingRole(string $name): ?FreelancerRole
    {
        return FreelancerRole::query()->whereRaw(ArabicSearch::sql('name').' = ?', [ArabicSearch::fold($name)])->orderBy('id')->first();
    }

    /** A role chip pressed: on or off; in the short mode the one role. */
    public function toggleRole(int|string $key): void
    {
        $key = (string) $key;
        if (! array_key_exists($key, $this->roleChips()) && ! (is_numeric($key) && FreelancerRole::whereKey((int) $key)->where('is_active', true)->exists())) {
            return;
        }
        $this->resetErrorBag('picked');

        if (in_array($key, $this->picked, true)) {
            $this->picked = array_values(array_diff($this->picked, [$key]));
            unset($this->fees[$key]);

            return;
        }

        if ($this->short) {
            $this->picked = [];
            $this->fees = [];
        }
        $this->picked[] = $key;
        $this->fees[$key] ??= '';
    }

    /** FRL-02 #1 «إضافة «{الدور}» كدور جديد»: a chip now, created in SET-04 when the form is saved. */
    public function addNewRole(): void
    {
        abort_unless($this->canAddRole(), 403);

        $text = trim($this->newRole);
        if ($text === '') {
            return;
        }
        if (mb_strlen($text) > self::ROLE_MAX) {
            throw ValidationException::withMessages(['newRole' => msg('E-009', ['الحد' => self::ROLE_MAX])]);
        }
        if ($existing = $this->existingRole($text)) {
            if ($existing->is_active && ! in_array((string) $existing->id, $this->picked, true)) {
                $this->toggleRole($existing->id);
            }
        } elseif (! $this->pickedNew($text)) {
            if ($this->short) {
                $this->picked = [];
                $this->fees = [];
            }
            $key = 'n'.(count($this->newRoles) + 1);
            $this->newRoles[$key] = $text;
            $this->picked[] = $key;
            $this->fees[$key] = '';
        }
        $this->newRole = '';
        $this->resetErrorBag(['newRole', 'picked']);
    }

    /** The other freelancer (not in the trash) with this number (A-62). */
    private function owner(string $whatsapp): ?Freelancer
    {
        return Freelancer::where('whatsapp', $whatsapp)->when($this->freelancerId, fn ($q, $id) => $q->whereKeyNot($id))->first();
    }

    /** FRL-02 #2 «حفظ». */
    public function save(): void
    {
        if (! $this->open) {
            return;
        }
        // a new role from EM in the full mode is refused on the server too (BR-054)
        abort_if(! $this->canAddRole() && collect($this->picked)->contains(fn ($k) => ! is_numeric($k)), 403);

        // only roles that may be chosen: active ones, the ones this person already has, and the new ones of this form
        $allowed = FreelancerRole::where('is_active', true)->pluck('id')
            ->merge($this->freelancerId ? DB::table('freelancer_role_fees')->where('freelancer_id', $this->freelancerId)->pluck('role_id') : [])
            ->map(fn ($id) => (string) $id)->all();
        $this->picked = array_values(array_filter($this->picked, fn ($k) => in_array($k, $allowed, true)
            || (isset($this->newRoles[$k]) && mb_strlen(trim($this->newRoles[$k])) <= self::ROLE_MAX && trim($this->newRoles[$k]) !== '')));

        $this->name = trim($this->name);
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', new PhoneNumber],
            'picked' => ['required', 'array', 'min:1'],
        ];
        $messages = [
            'name.required' => msg('E-001'), 'name.max' => msg('E-009', ['الحد' => 100]),
            'whatsapp.required' => msg('E-001'),
            'picked.required' => msg('E-353'), 'picked.min' => msg('E-353'),
        ];
        if (! $this->short) {
            $rules['notes'] = ['nullable', 'string', 'max:1000'];
            $messages['notes.max'] = msg('E-009', ['الحد' => 1000]);
            foreach ($this->picked as $key) {
                $rules["fees.{$key}"] = ['nullable', Amount::zeroOrMore()];
            }
        }
        $this->validateForm($rules, $messages);

        $whatsapp = Phone::parse($this->whatsapp);
        if ($other = $this->owner($whatsapp)) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['whatsapp' => msg('E-352', ['الاسم' => $other->name])]);
        }

        try {
            $freelancer = DB::transaction(fn () => $this->freelancerId ? $this->update($whatsapp) : $this->create($whatsapp));
        } catch (UniqueConstraintViolationException) {
            // saved by someone else between the check and the save
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['whatsapp' => msg('E-352', ['الاسم' => $this->owner($whatsapp)?->name ?? ''])]);
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if (! $freelancer) {
            return; // E-904 or E-905: the inputs stay in the window
        }

        $this->formSaved();
        $this->open = false;
        $this->toast(msg('S-351'));
        $this->dispatch('freelancer-saved', id: $freelancer->id);
    }

    private function create(string $whatsapp): Freelancer
    {
        $f = Freelancer::create($this->values($whatsapp));
        $f->roles()->sync($this->roleFees());

        return $f;
    }

    private function update(string $whatsapp): ?Freelancer
    {
        $f = Freelancer::with('roles')->lockForUpdate()->find($this->freelancerId);
        if (! $f) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }

        if ((int) $f->version !== $this->version) {
            $this->toast(msg('E-905'), 'e', true); // before any new role is made

            return null;
        }

        $before = $f->feeMap();
        $after = $this->roleFees();
        $f->fill($this->values($whatsapp));

        $after = array_map(fn ($p) => $p['usual_fee_fils'], $after);
        if ($this->sameFees($before, $after) && ! $f->isDirty()) {
            return $f; // nothing changed
        }

        if (! $this->sameFees($before, $after)) {
            $f->rolesChanged(Audit::row('الأدوار والأجور', Freelancer::rolesText($before), Freelancer::rolesText($after)));
        }

        if (! $this->saveVersioned($f)) {
            return null;
        }
        $f->roles()->sync(array_map(fn ($fee) => ['usual_fee_fils' => $fee], $after));

        return $f;
    }

    private function sameFees(array $a, array $b): bool
    {
        ksort($a);
        ksort($b);

        return $a === $b;
    }

    /** role id => ['usual_fee_fils' => …], creating the new roles in SET-04 first (audited «إضافة دور جديد»). */
    private function roleFees(): array
    {
        $out = [];
        foreach ($this->picked as $key) {
            $fee = $this->short ? null : Money::parse((string) ($this->fees[$key] ?? ''));
            $out[$this->roleId($key)] = ['usual_fee_fils' => $fee];
        }

        return $out;
    }

    private function roleId(string $key): int
    {
        if (is_numeric($key)) {
            return (int) $key;
        }

        $name = trim((string) $this->newRoles[$key]);
        if ($existing = $this->existingRole($name)) {
            return $existing->id; // added meanwhile by someone else
        }

        $role = Model::withoutEvents(fn () => FreelancerRole::create(['name' => $name, 'sort' => FreelancerRole::nextSort(), 'is_active' => true]));
        Audit::log('add_role', $role, [Audit::row('الدور', null, $name)]);

        return $role->id;
    }

    private function values(string $whatsapp): array
    {
        $values = ['name' => $this->name, 'whatsapp' => $whatsapp];
        if ($this->short) {
            return $values;
        }

        return $values + [
            'notes' => trim($this->notes) !== '' ? trim($this->notes) : null,
            'is_active' => $this->is_active,
        ];
    }

    public function render()
    {
        return view('livewire.freelancers.freelancer-form');
    }
}
