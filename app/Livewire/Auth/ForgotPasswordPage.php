<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\WithFormFeedback;
use App\Rules\PhoneNumber;
use App\Support\PasswordReset;
use App\Support\Phone;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * AUTH-02 · نسيت كلمة المرور (US-002), in two steps as in the prototype:
 * 1. the phone number and «إرسال الرمز»; 2. the 6-digit code, «تحقق» and «إعادة الإرسال» after 60 s.
 * The screen never tells whether the number is registered (S-951 either way).
 */
#[Title('نسيت كلمة المرور')]
class ForgotPasswordPage extends Component
{
    use WithFormFeedback;

    public int $step = 1;

    public string $phone = '';

    public string $code = '';

    /** The number the code was sent to (stored form), and when (Unix time). */
    #[Locked]
    public string $sentTo = '';

    #[Locked]
    public int $sentAt = 0;

    /** E-955, E-956 or E-957, shown above the fields as on AUTH-01. */
    public ?string $formError = null;

    /** AUTH-02 #1 «إرسال الرمز» */
    public function sendCode(): void
    {
        $this->formError = null;
        $this->validateForm(['phone' => ['required', new PhoneNumber]], ['phone.required' => msg('E-001')]);

        if ($this->send(Phone::parse($this->phone))) {
            $this->step = 2;
        }
    }

    /** AUTH-02 #3 «إعادة الإرسال»: enabled 60 s after the last send; the old code is cancelled. */
    public function resend(): void
    {
        if ($this->step !== 2 || $this->resendIn() > 0) {
            return;
        }

        $this->formError = null;
        $this->send($this->sentTo);
    }

    /** AUTH-02 #2 «تحقق» */
    public function verify()
    {
        $this->formError = null;
        if ($this->step !== 2) {
            return null;
        }

        $this->validateForm(['code' => ['required', 'regex:/^\d{6}$/']], [
            'code.required' => msg('E-001'),
            'code.regex' => msg('E-955'),
        ]);

        [$error, $user] = PasswordReset::verify($this->sentTo, $this->code);
        if ($error) {
            $this->formError = msg($error);
            $this->code = '';

            return null;
        }

        PasswordReset::signIn($user);

        return $this->redirectRoute('auth03');
    }

    public function resendIn(): int
    {
        return max(0, PasswordReset::RESEND_SECONDS - (now()->getTimestamp() - $this->sentAt));
    }

    private function send(string $phone): bool
    {
        try {
            $error = PasswordReset::send($phone);
        } catch (\Throwable $e) {
            report($e);
            $error = 'E-900';
        }

        if ($error) {
            $this->formError = msg($error);

            return false;
        }

        $this->sentTo = $phone;
        $this->sentAt = now()->getTimestamp();
        $this->code = '';
        $this->toast(msg('S-951'));

        return true;
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')->layout('components.layouts.app', ['bare' => true]);
    }
}
