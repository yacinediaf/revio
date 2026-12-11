<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Enums\MembershipRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'logo_path' => null,
            'default_locale' => Locale::French,
        ];
    }

    /**
     * Indicate that the business is owned by the given user.
     */
    public function ownedBy(User $owner): static
    {
        return $this->hasAttached($owner, ['role' => MembershipRole::Owner], 'users');
    }
}
