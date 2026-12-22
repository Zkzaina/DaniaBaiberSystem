<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\WithFormFeedback;
use App\Support\Accounts;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * AUTH-03 · تعيين كلمة مرور جديدة (US-004): after signing in with a temporary password the user must
 * choose a new one before any other screen (App\Http\Middleware\RequireNewPassword). The «change» mode
 * from AUTH-04 comes with US-003, and the mode after AUTH-02 with US-002.
 */
class NewPasswordPage extends Component
{
    use WithFormFeedback;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount()
    {
        if (! auth()->user()->must_change_password) {
            return $this->redirectRoute(auth()->user()->homeRoute());
        }
    }

    public function save()
    {
        $user = auth()->user();

        $this->validateForm([
            'password' => ['required', 'string'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'password.required' => msg('E-001'),
            'password_confirmation.required' => msg('E-001'),
        ]);

        $errors = [];
        // 8 characters or more with a letter and a digit, and not the temporary password (E-953)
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
        return view('livewire.auth.new-password')
            ->layout('components.layouts.app', ['title' => 'تعيين كلمة مرور جديدة', 'bare' => true]);
    }
}
