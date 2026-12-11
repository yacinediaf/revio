<?php

namespace Database\Factories;

use App\Enums\MembershipRole;
use App\Models\Business;
use App\Models\Invitation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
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
            'email' => fake()->unique()->safeEmail(),
            'role' => MembershipRole::Staff,
            'expires_at' => now()->addDays(Invitation::LIFETIME_IN_DAYS),
        ];
    }

    /**
     * Indicate that the invitation can no longer be accepted because it is too old.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    /**
     * Indicate that the invitation has already been used.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'accepted_at' => now()->subHour(),
        ]);
    }
}
