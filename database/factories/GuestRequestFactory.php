<?php

namespace Database\Factories;

use App\Models\GuestRequest;
use App\Models\Guests;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestRequest>
 */
class GuestRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guest_id' => Guests::factory(),
            'reservation_id' => null,
            'room_id' => null,
            'category' => 'front_desk',
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => 'normal',
            'status' => 'open',
        ];
    }
}
