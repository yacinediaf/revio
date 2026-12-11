<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\Business;
use App\Models\Customer;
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
            'business_id' => Business::factory(),
            'full_name' => fake()->name(),
            'phone' => '+2135'.fake()->unique()->numerify('########'),
            'locale' => Locale::French,
            'consented_at' => now(),
        ];
    }
}
