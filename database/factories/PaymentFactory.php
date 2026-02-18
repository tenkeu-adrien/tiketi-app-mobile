<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Ticket;
use Illuminate\Support\Str;

class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'amount' => $this->faker->randomFloat(2, 1000, 5000),
            'method' => $this->faker->randomElement(['mobile_money', 'card']),
            'transaction_id' => Str::random(10),
            'status' => $this->faker->randomElement(['pending', 'success', 'failed']),
        ];
    }
}