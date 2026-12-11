<?php

namespace Database\Factories;

use App\Enums\LoyaltyEventType;
use App\Models\Enrollment;
use App\Models\LoyaltyEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoyaltyEvent>
 */
class LoyaltyEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'user_id' => User::factory(),
            'type' => LoyaltyEventType::Stamp,
            'delta' => 1,
        ];
    }
}
