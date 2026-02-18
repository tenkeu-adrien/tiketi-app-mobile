<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Matcher;
use App\Models\User;

class MessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'match_id' => Matcher::factory(),
            'sender_id' => User::factory(),
            'content' => $this->faker->paragraph(),
        ];
    }
}