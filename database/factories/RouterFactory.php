<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\BusCompany;

class RouterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => BusCompany::factory(),
            'from_location' => $this->faker->city(),
            'to_location' => $this->faker->city(),
            'price' => $this->faker->randomFloat(2, 1000, 5000),
        ];
    }
}