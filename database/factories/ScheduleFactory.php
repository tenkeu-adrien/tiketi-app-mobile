<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Route;
use App\Models\Router;

class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'route_id' => Router::factory(),
            'date' => $this->faker->date(),
            'time' => $this->faker->time(),
            'available_seats' => $this->faker->numberBetween(1, 50),
        ];
    }
}