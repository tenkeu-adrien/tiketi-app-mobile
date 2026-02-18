<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;

class MatcherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'matched_user_id' => User::factory(),
            'status' => $this->faker->randomElement(['pending', 'accepted', 'rejected']),
            'compatibility_score' => $this->faker->numberBetween(50, 100),
        ];
    }
}