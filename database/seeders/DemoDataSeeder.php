<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Company;
use App\Models\BusCompany;
use App\Models\Ticket;
use App\Models\Schedule;
use App\Models\Router;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Créer un admin
        $admin = User::firstOrCreate(
            ['email' => 'devagencyweb@gmail.com'],
            [
                'name' => 'Admin Test',
                'password' => Hash::make('12345678'),
                'role' => 'admin',
                'phone' => '+221771234567',
            ]
        );

        // Créer des utilisateurs
        $users = [];
        for ($i = 0; $i < 10; $i++) {
            $users[] = User::create([
                'name' => 'User ' . ($i + 1),
                'email' => 'user' . ($i + 1) . '@example.com',
                'password' => Hash::make('password'),
                'role' => 'user',
                'phone' => '+22177' . str_pad($i, 7, '0', STR_PAD_LEFT),
            ]);
        }

        // Créer des compagnies de bus (pour les routes)
        $busCompanies = [];
        $companyNames = [
            'Transport Express',
            'Dakar Dem Dikk',
            'Ndiaga Ndiaye Transport',
            'Alhamdoulilah Transport',
            'Mouride Transport'
        ];

        foreach ($companyNames as $index => $name) {
            $busCompanies[] = \App\Models\BusCompany::create([
                'name' => $name,
                'contact_email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
                'contact_phone' => '+22133' . str_pad($index, 7, '0', STR_PAD_LEFT),
                'description' => 'Compagnie de transport ' . $name,
            ]);
        }

        // Créer des compagnies (pour le dashboard)
        $companies = [];
        foreach ($companyNames as $index => $name) {
            $companies[] = Company::create([
                'name' => $name,
                'slug' => \Str::slug($name),
                'email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
                'phone' => '+22133' . str_pad($index, 7, '0', STR_PAD_LEFT),
                'address' => 'Dakar, Sénégal',
                'city' => 'Dakar',
                'country' => 'Sénégal',
                'status' => 'active',
                'created_by' => $admin->id,
                'is_verified' => true,
                'verified_at' => now(),
                'default_ticket_price' => rand(1500, 5000),
                'commission_rate' => rand(5, 15),
                'balance' => rand(10000, 100000),
            ]);
        }

        // Créer des routes
        $routes = [];
        $routeData = [
            ['Dakar', 'Thiès', 70],
            ['Dakar', 'Saint-Louis', 270],
            ['Dakar', 'Kaolack', 190],
            ['Thiès', 'Kaolack', 120],
            ['Dakar', 'Mbour', 80],
        ];

        foreach ($routeData as $index => $data) {
            $busCompany = $busCompanies[rand(0, count($busCompanies) - 1)];
            $routes[] = Router::create([
                'company_id' => $busCompany->id,
                'from_location' => $data[0],
                'to_location' => $data[1],
                'price' => $data[2] * 30, // 30 FCFA par km
            ]);
        }

        // Créer des schedules
        $schedules = [];
        foreach ($routes as $route) {
            for ($day = 0; $day < 7; $day++) {
                $schedules[] = Schedule::create([
                    'route_id' => $route->id,
                    'date' => now()->addDays($day)->format('Y-m-d'),
                    'time' => ['06:00', '09:00', '12:00', '15:00', '18:00'][rand(0, 4)],
                    'available_seats' => rand(20, 50),
                ]);
            }
        }

        // Créer des tickets (30 derniers jours)
        $ticketTypes = ['standard', 'comfort', 'vip'];
        $cities = ['Dakar', 'Thiès', 'Saint-Louis', 'Kaolack', 'Mbour'];
        
        for ($i = 0; $i < 50; $i++) {
            $days = rand(0, 29);
            $ticketType = $ticketTypes[rand(0, 2)];
            $basePrice = rand(1500, 5000);
            $typePrice = $ticketType === 'vip' ? 1000 : ($ticketType === 'comfort' ? 500 : 0);
            $quantity = rand(1, 4);
            $company = $companies[rand(0, count($companies) - 1)];
            $user = $users[rand(0, count($users) - 1)];
            
            Ticket::create([
                'user_id' => $user->id,
                'company_id' => $company->id,
                'schedule_id' => $schedules[rand(0, count($schedules) - 1)]->id ?? null,
                'reference' => 'TKT' . date('Ymd') . strtoupper(substr(uniqid(), -5)),
                'company_name' => $company->name,
                'from_city' => $cities[rand(0, count($cities) - 1)],
                'to_city' => $cities[rand(0, count($cities) - 1)],
                'travel_date' => now()->subDays($days),
                'departure_time' => ['06:00', '09:00', '12:00', '15:00', '18:00'][rand(0, 4)],
                'quantity' => $quantity,
                'ticket_type' => $ticketType,
                'base_price' => $basePrice,
                'ticket_type_price' => $typePrice,
                'price_per_ticket' => $basePrice + $typePrice,
                'subtotal' => ($basePrice + $typePrice) * $quantity,
                'discount' => 0,
                'total_amount' => ($basePrice + $typePrice) * $quantity,
                'payment_method' => ['mobile', 'card', 'qr'][rand(0, 2)],
                'payment_status' => 'completed',
                'status' => ['confirmed', 'confirmed', 'confirmed', 'used'][rand(0, 3)],
                'created_at' => now()->subDays($days),
                'updated_at' => now()->subDays($days),
            ]);
        }

        $this->command->info('✅ Données de démonstration créées avec succès!');
        $this->command->info('📊 Résumé:');
        $this->command->info('   - 1 Admin');
        $this->command->info('   - 10 Utilisateurs');
        $this->command->info('   - ' . count($companies) . ' Compagnies');
        $this->command->info('   - ' . count($routes) . ' Routes');
        $this->command->info('   - ' . count($schedules) . ' Horaires');
        $this->command->info('   - 50 Tickets');
    }
}
