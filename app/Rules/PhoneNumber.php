<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A phone field (CMP-08): E-002 when the number is not valid. An empty field is left to 'required'. */
final class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Phone::parse(is_scalar($value) ? (string) $value : null) === null) {
            $fail(msg('E-002'));
        }
    }
}
