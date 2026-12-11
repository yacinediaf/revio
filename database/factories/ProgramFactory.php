<?php

namespace Database\Factories;

use App\Enums\ProgramType;
use App\Models\Business;
use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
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
            'type' => ProgramType::Stamps,
            'name' => ['fr' => 'Carte fidélité '.fake()->word()],
            'reward_text' => ['fr' => 'Un produit offert'],
            'background_color' => fake()->hexColor(),
            'logo_path' => null,
            'hero_image_path' => null,
            'stamps_required' => 10,
            'stamp_cooldown_minutes' => Program::DEFAULT_STAMP_COOLDOWN_MINUTES,
            'archived_at' => null,
        ];
    }

    /**
     * Indicate that the program has been archived and no longer accepts customers.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }
}
