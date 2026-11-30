<?php

namespace Database\Factories;

use App\Models\MaintenanceRequest;
use App\Models\Rooms;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Rooms::factory(),
            'reported_by' => null,
            'assigned_to' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => 'normal',
            'status' => 'open',
            'estimated_cost' => null,
            'actual_cost' => null,
            'resolved_at' => null,
            'resolution_notes' => null,
        ];
    }
}
