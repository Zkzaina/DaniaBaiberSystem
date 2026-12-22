<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Test users. Phone numbers are made up (96279 then 7 digits), never real ones.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** The password every factory user has, for tests only. */
    public const PASSWORD = 'Dania2026';

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '96279'.fake()->unique()->numerify('#######'),
            'password' => static::$password ??= Hash::make(self::PASSWORD),
            'role' => Role::EM,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
