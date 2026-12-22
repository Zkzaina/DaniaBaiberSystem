<?php

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An amount field (CMP-07). Price fields accept zero (E-004); payment and cost fields do not (E-003).
 * An empty field is left to the 'required' rule (E-001).
 *     ['price' => ['required', Amount::zeroOrMore()], 'payment' => ['required', Amount::positive()]]
 */
final class Amount implements ValidationRule
{
    private function __construct(private readonly bool $allowZero) {}

    public static function positive(): self
    {
        return new self(false);
    }

    public static function zeroOrMore(): self
    {
        return new self(true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $fils = is_int($value) ? $value : Money::parse(is_scalar($value) ? (string) $value : null);

        if ($fils === null || $fils < 0 || ($fils === 0 && ! $this->allowZero)) {
            $fail(msg($this->allowZero ? 'E-004' : 'E-003'));
        }
    }
}
