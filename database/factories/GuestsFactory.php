<?php

namespace Database\Factories;

use App\Models\Guests;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guests>
 */
class GuestsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
        ];
    }
}
