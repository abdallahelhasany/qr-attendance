<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory()->teacher(),
            'name' => fake()->words(2, true),
            'subject' => fake()->randomElement(['Physics', 'Math', 'Chemistry', 'Biology', 'English']),
            'grace_minutes' => 10,
        ];
    }
}
