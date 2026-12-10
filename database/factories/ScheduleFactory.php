<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Schedule> */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_name' => fake()->words(3, true),
            'lecturer' => fake()->optional()->name(),
            'day_of_week' => fake()->numberBetween(1, 7),
            'start_time' => '09:00',
            'end_time' => '10:30',
            'room' => fake()->optional()->bothify('Ruang ??-##'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
