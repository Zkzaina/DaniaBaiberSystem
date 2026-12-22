<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\WithFormFeedback;
use App\Rules\PhoneNumber;
use App\Support\Phone;
use App\Support\SignIn;
use Livewire\Attributes\Title;
use Livewire\Component;

/** AUTH-01 · تسجيل الدخول (US-001). */
#[Title('تسجيل الدخول')]
class SignInPage extends Component
{
    use WithFormFeedback;

    public string $phone = '';

    public string $password = '';

    /** Ticked by default on a phone, unticked on a computer (set in the browser, see the view). */
    public bool $remember = false;

    /** E-951, E-952 or E-954, shown above the fields. */
    public ?string $formError = null;

    public function login()
    {
        $this->formError = null;

        $this->validateForm([
            'phone' => ['required', new PhoneNumber],
            'password' => ['required', 'string'],
        ], [
            'phone.required' => msg('E-001'),
            'password.required' => msg('E-001'),
        ]);

        [$error, $vars] = SignIn::attempt(Phone::parse($this->phone), $this->password, $this->remember);

        if ($error) {
            $this->formError = msg($error, $vars);
            $this->password = '';

            return null;
        }

        // kept on this device only with «تذكرني» (the layout writes it to the browser's storage)
        session()->flash('last_phone', $this->remember ? Phone::format(Phone::parse($this->phone)) : '');

        $user = auth()->user();
        $home = $user->must_change_password ? route('auth03') : route($user->homeRoute());

        // AC-5: back to the screen the user was on when the session ended
        return $user->must_change_password ? $this->redirect($home) : $this->redirectIntended($home);
    }

    public function render()
    {
        return view('livewire.auth.sign-in')->layout('components.layouts.app', ['bare' => true]);
    }
}
