<?php

namespace Database\Factories;

use App\Models\Floor;
use App\Models\Rooms;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rooms>
 */
class RoomsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_number' => $this->faker->unique()->bothify('???-##'),
            'room_type_id' => RoomType::factory(),
            'floor_id' => Floor::factory(),
            'status' => 'available',
        ];
    }
}
