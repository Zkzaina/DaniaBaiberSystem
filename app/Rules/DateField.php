<?php

namespace App\Rules;

use App\Support\AmmanTime;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A date field typed as dd/mm/yyyy (CMP-09): E-005 when it is not a real date. */
final class DateField implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (AmmanTime::parseDate(is_scalar($value) ? (string) $value : null) === null) {
            $fail(msg('E-005'));
        }
    }
}
