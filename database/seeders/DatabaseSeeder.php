<?php

namespace Database\Seeders;

use App\Models\BusCompany;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TravelStyle;
use App\Models\User;
use App\Models\Schedule ;
use App\Models\Router ;
use App\Models\Company ;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Appeler le seeder de démonstration
        $this->call([
            DemoDataSeeder::class,
        ]);
        
        // Ancien code commenté (utilisait des factories non configurées)
        // BusCompany::factory(10)->create();
        // User::factory(10)->create();
        // Router::factory(10)->create() ;
        // Schedule::factory(10)->create() ;
        // Ticket::factory(10)->create();
        // Company::factory(10)->create() ;
        // TravelStyle::factory(10)->create();
        // Ticket::factory(10)->create();
        // Payment::factory(10)->create();
    }
}
