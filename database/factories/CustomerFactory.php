<?php

namespace Database\Factories;

use App\Enums\CustomerStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'company_id' => fn (array $attributes) => Branch::find($attributes['branch_id'])->company_id,
            'region_id' => fn (array $attributes) => Branch::find($attributes['branch_id'])->region_id,
            'assigned_user_id' => null,
            'name' => fake()->name(),
            'id_number' => fake()->unique()->numerify('########'),
            'phone' => '07'.fake()->numerify('########'),
            'gender' => fake()->randomElement(['Female', 'Male']),
            'date_of_birth' => fake()->dateTimeBetween('-60 years', '-21 years')->format('Y-m-d'),
            'residence' => fake()->streetName(),
            'occupation' => fake()->jobTitle(),
            'status' => CustomerStatus::Pending,
        ];
    }

    public function inBranch(Branch $branch): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $branch->company_id,
            'region_id' => $branch->region_id,
            'branch_id' => $branch->id,
        ]);
    }

    public function registeredBy(User $user): static
    {
        return $this->state(fn (array $attributes) => ['assigned_user_id' => $user->id]);
    }

    public function approved(?User $reviewer = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CustomerStatus::Approved,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => now(),
        ]);
    }
}
