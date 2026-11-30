<?php

namespace Database\Factories;

use App\Models\HousekeepingTask;
use App\Models\Rooms;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HousekeepingTask>
 */
class HousekeepingTaskFactory extends Factory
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
            'assigned_to' => null,
            'task_type' => 'regular_cleaning',
            'status' => 'pending',
            'priority' => 'normal',
            'notes' => null,
            'started_at' => null,
            'completed_at' => null,
        ];
    }
}
