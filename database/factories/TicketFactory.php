<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
use App\Models\Schedule;
use Illuminate\Support\Str;

class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'schedule_id' => Schedule::factory(),
            'reference' => 'A' . Str::random(6),
            'qr_code_url' => 'https://example.com/qr/' . Str::random(10), // CHANGÉ : qr_code → qr_code_url
            'status' => $this->faker->randomElement(['pending', 'confirmed', 'cancelled']),
            
            // Ajouter les autres champs requis par votre migration
            'company_name' => $this->faker->company(),
            'from_city' => $this->faker->city(),
            'to_city' => $this->faker->city(),
            'travel_date' => $this->faker->dateTimeBetween('now', '+1 month'),
            'departure_time' => $this->faker->time(),
            'quantity' => $this->faker->numberBetween(1, 5),
            'ticket_type' => $this->faker->randomElement(['standard', 'comfort', 'vip']),
            'base_price' => $this->faker->randomFloat(2, 10, 100),
            'price_per_ticket' => $this->faker->randomFloat(2, 10, 100),
            'subtotal' => $this->faker->randomFloat(2, 10, 500),
            'total_amount' => $this->faker->randomFloat(2, 10, 500),
            'payment_method' => $this->faker->randomElement(['mobile', 'card', 'qr']),
            'payment_status' => 'pending',
        ];
    }
}