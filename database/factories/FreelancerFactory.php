<?php

namespace Database\Factories;

use App\Models\Freelancer;
use App\Models\FreelancerRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active freelancer with a fake 962 77… number (never a real one). withRole() adds a role and its usual fee.
 *
 * @extends Factory<Freelancer>
 */
class FreelancerFactory extends Factory
{
    protected $model = Freelancer::class;

    private static int $seq = 0;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'whatsapp' => sprintf('96277%07d', ++self::$seq),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** With this role (made when a name is given) and its usual fee in fils (null: none). */
    public function withRole(FreelancerRole|string $role, ?int $feeFils = null): static
    {
        return $this->afterCreating(function (Freelancer $f) use ($role, $feeFils) {
            $role = is_string($role) ? (FreelancerRole::where('name', $role)->first() ?? FreelancerRole::factory()->create(['name' => $role])) : $role;
            $f->roles()->attach($role->id, ['usual_fee_fils' => $feeFils]);
        });
    }
}
