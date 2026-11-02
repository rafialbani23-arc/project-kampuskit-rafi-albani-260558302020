<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\NoteRating;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NoteRating> */
class NoteRatingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'note_id' => Note::factory()->state(['visibility' => 'public']),
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(1, 5),
        ];
    }
}
