<?php

namespace Database\Factories;

use App\Enums\MembershipRole;
use App\Models\Business;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'user_id' => User::factory(),
            'role' => MembershipRole::Owner,
        ];
    }

    /**
     * Indicate that the member is staff rather than the owner.
     */
    public function staff(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => MembershipRole::Staff,
        ]);
    }
}
