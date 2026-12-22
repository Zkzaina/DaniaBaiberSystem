<?php

namespace App\Casts;

use App\Support\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * The one cast for money columns (ERD T-02: integer fils). Reading gives an int of fils.
 * Writing accepts an int of fils, or the text of an amount field («1500.5» → 1500500).
 *     protected function casts(): array { return ['price_fils' => Fils::class]; }
 * Show it with money($model->price_fils) → «1,500.500 د.أ».
 */
class Fils implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        return $value === null ? null : (int) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null || is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            throw new InvalidArgumentException("{$key}: give money as int fils or as text, never as a float.");
        }

        return Money::parse((string) $value)
            ?? throw new InvalidArgumentException("{$key}: «{$value}» is not an amount.");
    }
}
