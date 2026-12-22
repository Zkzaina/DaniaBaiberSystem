<?php

namespace App\Rules;

use App\Support\AmmanTime;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A time field («7:30 م» or «19:30», CMP-09): E-006 when it is not a time. */
final class TimeField implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (AmmanTime::parseTime(is_scalar($value) ? (string) $value : null) === null) {
            $fail(msg('E-006'));
        }
    }
}
