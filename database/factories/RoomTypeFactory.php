<?php

namespace Database\Factories;

use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomType>
 */
class RoomTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word().' Room',
            'description' => $this->faker->sentence(),
            'capacity' => $this->faker->numberBetween(1, 4),
            'base_price' => $this->faker->numberBetween(90, 350),
        ];
    }
}
