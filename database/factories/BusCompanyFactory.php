<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BusCompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'logo' => $this->faker->imageUrl(),
            'description' => $this->faker->paragraph(),
            'contact_email' => $this->faker->companyEmail(),
            'contact_phone' => $this->faker->phoneNumber(),
        ];
    }
}