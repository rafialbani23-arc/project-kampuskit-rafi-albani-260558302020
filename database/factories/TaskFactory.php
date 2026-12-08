<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Task> */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(5),
            'description' => fake()->optional()->paragraph(),
            'deadline' => fake()->optional()->date(),
            'priority' => 'medium',
            'status' => 'todo',
            'is_official' => 0,
            'assigned_by' => null,
        ];
    }
}
