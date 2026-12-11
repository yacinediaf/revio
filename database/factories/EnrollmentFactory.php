<?php

namespace Database\Factories;

use App\Enums\Wallet;
use App\Models\Customer;
use App\Models\Enrollment;
use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Without an explicit customer, the customer belongs to the program's business.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'customer_id' => fn (array $attributes) => Customer::factory()->state([
                'business_id' => Program::query()->whereKey($attributes['program_id'])->firstOrFail()->business_id,
            ]),
            'stamps' => 0,
            'wallet' => Wallet::Google,
        ];
    }

    /**
     * Indicate that the customer has collected every stamp the card requires.
     */
    public function full(): static
    {
        return $this->state(fn (array $attributes) => [
            'stamps' => Program::query()->whereKey($attributes['program_id'])->firstOrFail()->stamps_required,
        ]);
    }

    /**
     * Indicate that the customer joined from a device without a supported wallet.
     */
    public function withoutWallet(): static
    {
        return $this->state(fn (array $attributes) => [
            'wallet' => Wallet::None,
        ]);
    }
}
