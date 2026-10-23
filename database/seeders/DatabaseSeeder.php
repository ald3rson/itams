<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Peripheral;
use App\Models\Owner;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Other seeders...
            TicketingSystemSeeder::class,
            SlaPolicySeeder::class,
        ]);

    }
}
