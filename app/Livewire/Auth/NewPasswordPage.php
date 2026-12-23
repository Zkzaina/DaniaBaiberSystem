<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\WithFormFeedback;
use App\Support\Accounts;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * AUTH-03 · تعيين كلمة مرور جديدة, in two of its modes (prototype: mode «first» and «change»):
 * - first (US-004): after signing in with a temporary password the user must choose a new one before any
 *   other screen (App\Http\Middleware\RequireNewPassword).
 * - change (US-003): opened from AUTH-04 «تغيير كلمة المرور» at route auth03change (mode «change»); it also asks for the
 *   current password (E-958) and has «إلغاء» back to AUTH-04 (review change, 22-12-2026).
 * The mode after AUTH-02 comes with US-002.
 */
class NewPasswordPage extends Component
{
    use WithFormFeedback;

    public const FIRST = 'first';

    public const CHANGE = 'change';

    #[Locked]
    public string $mode = self::FIRST;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** @param  ?string  $mode  «change» from the route auth03change; a temporary password always wins */
    public function mount(?string $mode = null)
    {
        $user = auth()->user();

        if ($user->must_change_password) {
            $this->mode = self::FIRST;
        } elseif ($mode === self::CHANGE) {
            $this->mode = self::CHANGE;
        } else {
            return $this->redirectRoute($user->homeRoute());
        }
    }

    public function save()
    {
        $user = auth()->user();
        $change = $this->mode === self::CHANGE;

        $this->validateForm(array_filter([
            'current_password' => $change ? ['required', 'string'] : null,
            'password' => ['required', 'string'],
            'password_confirmation' => ['required', 'string'],
        ]), [
            'current_password.required' => msg('E-001'),
            'password.required' => msg('E-001'),
            'password_confirmation.required' => msg('E-001'),
        ]);

        $errors = [];
        if ($change && ! Hash::check($this->current_password, $user->password)) {
            $errors['current_password'] = msg('E-958');
        }
        // 8 characters or more with a letter and a digit, and not the current or temporary password (E-953)
        if (! Accounts::strongEnough($this->password) || Hash::check($this->password, $user->password)) {
            $errors['password'] = msg('E-953');
        }
        if ($this->password_confirmation !== $this->password) {
            $errors['password_confirmation'] = msg('E-959');
        }
        if ($errors) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages($errors);
        }

        $user->password = $this->password;
        $user->must_change_password = false;
        $user->save();

        // «يحفظ وينهي الجلسات الأخرى»: this device stays signed in
        Accounts::endSessions($user, except: session()->getId());
        Audit::log('password', $user);

        session()->flash('toast', ['text' => msg('S-952'), 'kind' => 's']);

        return $this->redirectRoute($user->homeRoute());
    }

    public function render()
    {
        $title = $this->mode === self::CHANGE ? 'تغيير كلمة المرور' : 'تعيين كلمة مرور جديدة';

        return view('livewire.auth.new-password', ['title' => $title])
            ->layout('components.layouts.app', ['title' => $title, 'bare' => true]);
    }
}
