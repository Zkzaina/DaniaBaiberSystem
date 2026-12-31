<?php

namespace App\Livewire\Settings;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Livewire\Concerns\WithVersion;
use App\Messaging\NoWhatsAppNumber;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\User;
use App\Rules\Amount;
use App\Rules\PhoneNumber;
use App\Support\Accounts;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Money;
use App\Support\Navigation;
use App\Support\Notices;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * SET-01 · المستخدمون and SET-02 · نموذج مستخدم (US-004), for SA and AD only (BR-001, BR-002).
 * SA accounts are not listed and cannot be opened here (A-01). No paging, no export.
 * «تعطيل» with its hand-over window: US-005.
 */
class UsersPage extends Component
{
    use WithList, WithVersion;

    /** The roles SET-02 offers, with the list's names (prototype). */
    public const ROLES = ['admin' => 'مديرة', 'employee' => 'موظفة', 'warehouse' => 'موظف مستودع'];

    #[Locked]
    public bool $formOpen = false;

    /** The user being edited; null for «مستخدم جديد». */
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $phone = '';

    public string $role = 'employee';

    public string $branch_id = '';

    public string $salary = '0';

    public bool $is_active = true;

    /** SET-01 #5: the user in the «تعطيل» window, her open bookings, and who takes them over. */
    #[Locked]
    public ?int $disablingId = null;

    #[Locked]
    public int $openCount = 0;

    /** Upcoming bookings she is assigned to (W-801). */
    public int $teamCount = 0;

    public string $handTo = '';

    /**
     * The sign-in details that no WhatsApp message carried, for the window that shows them once (see afterIssuing).
     * They live only while that window is open.
     *
     * @var ?array{name: string, phone: string, password: string}
     */
    #[Locked]
    public ?array $issued = null;

    /** Every request, including Livewire's: SA and AD only (NFR-08). */
    public function boot(): void
    {
        abort_unless(Gate::allows('manage-users'), 403);
    }

    public function mount(): void
    {
        // the status filter starts at «نشط» (SET-01), unless the screen kept other filters this session
        if (! session()->has($this->listSessionKey())) {
            $this->filters = ['st' => ['on']];
            $this->rememberList();
        }
    }

    /* ---------- SET-01 list ---------- */

    protected function listName(): string
    {
        return 'المستخدمون';
    }

    protected function listQuery(): Builder
    {
        return User::query()->where('role', '!=', Role::SA->value)->with('branch');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable(),
            Column::make('phone', 'رقم الهاتف')->phone(),
            Column::make('role', 'الدور')->value(fn (User $u) => self::ROLES[$u->role->value] ?? ''),
            Column::make('branch', 'الفرع التعريفي')->value(fn (User $u) => $u->branch?->name),
            Column::make('last_login_at', 'آخر دخول')->date()->sortable(),
            Column::make('is_active', 'الحالة'),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function listSearchColumns(): array
    {
        return ['name', 'phone'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('role', 'الدور', self::ROLES),
            Filter::multi('branch_id', 'الفرع', $this->branches()),
            Filter::multi('st', 'الحالة', ['on' => 'نشط', 'off' => 'معطّل'])
                ->using(fn (Builder $q, array $v) => $q->whereIn('is_active', array_map(fn ($s) => $s === 'on', $v))),
        ];
    }

    protected function listPaged(): bool
    {
        return false;
    }

    protected function canExport(): bool
    {
        return false;
    }

    /** @return array<int, string> the active branches, in their order */
    public function branches(): array
    {
        return Branch::where('is_active', true)->orderBy('sort')->pluck('name', 'id')->all();
    }

    /* ---------- SET-02 window ---------- */

    public function openForm(?int $id = null): void
    {
        $this->resetErrorBag();

        if ($id === null) {
            $this->editingId = null;
            $this->name = $this->phone = '';
            $this->role = Role::EM->value;
            $this->branch_id = (string) (auth()->user()->branch_id ?? '');
            $this->salary = '0';
            $this->is_active = true;
            $this->version = 0;
        } else {
            $user = $this->findUser($id);
            if (! $user) {
                return;
            }
            $this->editingId = $user->id;
            $this->name = $user->name;
            $this->phone = Phone::format($user->phone);
            $this->role = $user->role->value;
            $this->branch_id = (string) ($user->branch_id ?? '');
            $this->salary = Money::forInput($user->base_salary_fils);
            $this->is_active = $user->is_active;
            $this->keepVersion($user);
        }

        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        if (! $this->formOpen) {
            return;
        }

        $this->validateForm([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', new PhoneNumber],
            'role' => ['required', 'in:'.implode(',', array_keys(self::ROLES))],
            'branch_id' => [$this->role === Role::AD->value ? 'nullable' : 'required', 'in:'.implode(',', array_keys($this->branches()))],
            'salary' => $this->role === Role::EM->value ? [Amount::zeroOrMore()] : [],
        ], [
            'name.required' => msg('E-001'),
            'name.max' => msg('E-009', ['الحد' => 100]),
            'phone.required' => msg('E-001'),
            'role.required' => msg('E-001'),
            'role.in' => msg('E-001'),
            'branch_id.required' => msg('E-001'),
            'branch_id.in' => msg('E-001'),
        ]);

        $phone = Phone::parse($this->phone);
        if (User::where('phone', $phone)->when($this->editingId, fn ($q, $id) => $q->whereKeyNot($id))->exists()) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['phone' => msg('E-801')]);
        }

        $this->editingId ? $this->update($phone) : $this->create($phone);
    }

    private function create(string $phone): void
    {
        try {
            [$user, $password] = DB::transaction(function () use ($phone) {
                $user = new User($this->formValues($phone));
                $user->password = Str::random(40); // replaced by the temporary password just below
                $user->is_active = $this->is_active;
                $user->must_change_password = true;
                $user->save();

                return [$user, Accounts::issueTemporaryPassword($user)];
            });
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->formSaved();
        $this->closeForm();
        $this->afterIssuing($user, $password, 'S-801');
    }

    /**
     * N-30 went to WhatsApp: its toast. When no message carries the temporary password (WhatsApp is not connected, or N-30
     * is switched off), the manager sees it once in a window instead and passes it on herself (Zeina, 31-12-2026).
     */
    private function afterIssuing(User $user, ?string $password, string $sent): void
    {
        if ($password === null) {
            $this->toast(msg($sent));

            return;
        }

        $this->issued = ['name' => $user->name, 'phone' => Phone::format($user->phone), 'password' => $password];
    }

    /** «تم» or «×» in that window: the password is forgotten here. */
    public function closeIssued(): void
    {
        $this->issued = null;
    }

    private function update(string $phone): void
    {
        $user = $this->findUser($this->editingId);
        if (! $user) {
            return;
        }

        $user->fill($this->formValues($phone, $user));

        if (! $user->isDirty()) { // «حفظ» with nothing changed just closes the window
            $this->formSaved();
            $this->closeForm();

            return;
        }

        $roleChanged = $user->isDirty('role');

        if (! $this->saveVersioned($user)) {
            return; // E-905: the inputs stay in the window
        }

        // §7.1 and BR-001: a new role takes effect at the next sign-in
        if ($roleChanged) {
            Accounts::endSessions($user);
        }

        $this->closeForm();
        $this->toast(msg('S-001'));
    }

    /** The saved values; the salary belongs to staff members (EM) only. */
    private function formValues(string $phone, ?User $user = null): array
    {
        return [
            'name' => trim($this->name),
            'phone' => $phone,
            'role' => $this->role,
            'branch_id' => $this->branch_id !== '' ? (int) $this->branch_id : ($user?->branch_id ?? auth()->user()->branch_id),
            'base_salary_fils' => $this->role === Role::EM->value ? Money::parse($this->salary) : ($user?->base_salary_fils ?? 0),
        ];
    }

    /* ---------- row actions ---------- */

    /** SET-01 #4 «إعادة إرسال بيانات الدخول» (after C-801). */
    public function resend(int $id): void
    {
        $user = $this->findUser($id);
        if (! $user || ! $user->is_active || ! $this->once('resend', ['user' => $id])) {
            return;
        }

        try {
            $password = Accounts::issueTemporaryPassword($user);
        } catch (NoWhatsAppNumber) {
            $this->toast(msg('E-722'), 'e', true);

            return;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        Accounts::endSessions($user);
        Audit::log('resend_login', $user, [Audit::row('كلمة المرور', Audit::NONE, 'مؤقتة جديدة')]);
        $this->afterIssuing($user, $password, 'S-802');
    }

    /** SET-01 #6 «تفعيل» (after C-802): the password stays as it was. */
    public function activate(int $id): void
    {
        $user = $this->findUser($id);
        if (! $user || $user->is_active || ! $this->once('activate', ['user' => $id])) {
            return;
        }

        $user->is_active = true;
        $user->save();
        Audit::log('activate', $user, [Audit::row('الحالة', 'معطّل', 'نشط')]);
        $this->toast(msg('S-804'));
    }

    /** SET-01 #5 «⋮» then «تعطيل»: E-803 for yourself, E-804 for the last active manager, else the window. */
    public function openDisable(int $id): void
    {
        $user = $this->findUser($id);
        if (! $user || ! $user->is_active || ($error = $this->cannotDisable($user))) {
            if (isset($error)) {
                $this->toast(msg($error), 'e');
            }

            return;
        }

        $this->resetValidation();
        $this->disablingId = $user->id;
        $this->openCount = Booking::open()->where('responsible_user_id', $user->id)->count();
        // W-801 (US-005 AC-5): the bookings still ahead whose team she is in
        $this->teamCount = Booking::query()->whereNotIn('status', [BookingStatus::Completed->value, BookingStatus::Cancelled->value])
            ->where(fn ($q) => $q->whereNull('list_at')->orWhere('list_at', '>=', CarbonImmutable::today(AmmanTime::ZONE)))
            ->whereHas('assignments', fn ($a) => $a->where('user_id', $user->id))->count();
        $this->handTo = '';
    }

    public function closeDisable(): void
    {
        $this->disablingId = null;
        $this->openCount = 0;
        $this->teamCount = 0;
        $this->handTo = '';
        $this->resetValidation();
    }

    /** Who may take the follow-up over: active managers and staff, other than her (BR-005). */
    public function handOverUsers(): array
    {
        return User::where('is_active', true)
            ->whereIn('role', [Role::AD->value, Role::EM->value])
            ->whereKeyNot($this->disablingId)
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** «تعطيل ونقل المتابعة»: disabled, sessions ended, open bookings to the new follower with N-23 (BR-005). */
    public function disable(): void
    {
        $user = $this->disablingId ? $this->findUser($this->disablingId) : null;
        if (! $user || ! $user->is_active) {
            $this->closeDisable();

            return;
        }
        if ($error = $this->cannotDisable($user)) {
            $this->toast(msg($error), 'e');

            return;
        }

        $open = Booking::open()->where('responsible_user_id', $user->id)->get();
        $to = $this->handTo !== '' && array_key_exists((int) $this->handTo, $this->handOverUsers()) ? User::find((int) $this->handTo) : null;
        if ($open->isNotEmpty() && ! $to) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['handTo' => msg('E-805')]);
        }
        if (! $this->once('disable', ['user' => $user->id])) {
            return;
        }

        try {
            DB::transaction(function () use ($user, $open, $to) {
                foreach ($open as $booking) {
                    // the follow-up moves; the creator (commission owner) stays (BR-039, BR-150)
                    $booking->responsible_user_id = $to->id;
                    $booking->save();
                    Audit::log('handover', $booking, [Audit::row('المسؤولة', $user->name, $to->name)]);
                }

                $user->is_active = false;
                $user->save();
                Accounts::endSessions($user);
                Audit::log('disable', $user, [Audit::row('الحالة', 'نشط', 'معطّل'.($to ? ' — نُقلت '.$open->count().' حجوزات إلى '.$to->name : ''))]);

                if ($open->isNotEmpty()) {
                    Notices::send($to, 'N-23', ['العدد' => $open->count()], Navigation::SCREENS['BKG-01'][1].'?filter=mine');
                }
            });
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->closeDisable();
        $this->toast(msg('S-803', ['العدد' => $open->count()]));
    }

    /** E-803: not yourself; E-804: not the last active manager. */
    private function cannotDisable(User $user): ?string
    {
        if ($user->is($this->currentUser())) {
            return 'E-803';
        }

        if ($user->role === Role::AD && User::where('role', Role::AD->value)->where('is_active', true)->count() <= 1) {
            return 'E-804';
        }

        return null;
    }

    private function currentUser(): User
    {
        return auth()->user();
    }

    /** A user this screen may open: never an SA account (A-01). E-904 otherwise. */
    private function findUser(?int $id): ?User
    {
        $user = $id ? User::where('role', '!=', Role::SA->value)->find($id) : null;

        if (! $user) {
            $this->toast(msg('E-904'), 'e');
        }

        return $user;
    }

    public function render()
    {
        return view('livewire.settings.users')
            ->layout('components.layouts.app', ['title' => 'المستخدمون', 'screen' => 'SET-01']);
    }
}
