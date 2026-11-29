<?php

namespace Database\Factories;

use App\Models\Reservations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservations>
 */
class ReservationsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_number' => 'RES-'.$this->faker->unique()->numberBetween(10000, 99999),
            'check_in' => today(),
            'check_out' => today()->addDays(2),
            'status' => 'confirmed',
            'guests_count' => 1,
            'subtotal' => 240,
            'tax' => 19,
            'total' => 259,
        ];
    }
}
