<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
use Illuminate\Support\Str;

class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->company();
        
        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'legal_name' => $this->faker->company(),
            'registration_number' => 'RC' . $this->faker->unique()->numerify('########'),
            'tax_id' => $this->faker->unique()->numerify('TX#########'),
            'description' => $this->faker->paragraph(2),
            'logo_path' => null,
            'email' => $this->faker->unique()->companyEmail(),
            'phone' => $this->faker->unique()->phoneNumber(),
            'phone_secondary' => $this->faker->optional()->phoneNumber(),
            'address' => $this->faker->address(),
            'city' => $this->faker->city(),
            'country' => 'Côte d\'Ivoire',
            'postal_code' => $this->faker->postcode(),
            'website' => $this->faker->optional()->url(),
            'industry' => 'transport',
            'founded_year' => $this->faker->year(),
            
            // Configuration financière
            'currency' => 'FCFA',
            'default_ticket_price' => $this->faker->numberBetween(1000, 5000),
            'commission_rate' => $this->faker->numberBetween(5, 15),
            'payment_methods' => json_encode(['mobile', 'card', 'cash']),
            'bank_name' => $this->faker->optional()->company(),
            'bank_account' => $this->faker->optional()->bankAccountNumber(),
            'bank_account_holder' => $this->faker->optional()->name(),
            'balance' => $this->faker->numberBetween(0, 1000000),
            
            // Statut et contrôle
            'status' => $this->faker->randomElement(['active', 'inactive', 'pending']),
            'is_verified' => $this->faker->boolean(70), // 70% de chance d'être vérifié
            'verified_at' => $this->faker->optional()->dateTime(),
            'verification_data' => null,
            'settings' => null,
            'permissions' => null,
            
            // Métadonnées
            'created_by' => User::factory(),
            'verified_by' => $this->faker->optional()->randomElement(User::pluck('id')->toArray()),
        ];
    }

    /**
     * Indicate that the company is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'is_verified' => true,
            'verified_at' => now(),
        ]);
    }

    /**
     * Indicate that the company is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'is_verified' => false,
            'verified_at' => null,
        ]);
    }

    /**
     * Indicate that the company is suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
            'is_verified' => false,
        ]);
    }

    /**
     * Indicate that the company is verified.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => User::factory(),
        ]);
    }

    /**
     * Indicate that the company has specific payment methods.
     */
    public function withPaymentMethods(array $methods): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_methods' => json_encode($methods),
        ]);
    }

    /**
     * Indicate that the company has a specific balance.
     */
    public function withBalance(float $amount): static
    {
        return $this->state(fn (array $attributes) => [
            'balance' => $amount,
        ]);
    }

    /**
     * Indicate that the company was created by a specific user.
     */
    public function createdBy(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'created_by' => $user->id,
        ]);
    }

    /**
     * Indicate that the company has a logo.
     */
    public function withLogo(string $path = null): static
    {
        return $this->state(fn (array $attributes) => [
            'logo_path' => $path ?? 'company-logos/' . Str::random(10) . '.jpg',
        ]);
    }
}