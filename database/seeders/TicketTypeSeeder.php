<?php

namespace Database\Seeders;

use App\Models\TicketType;
use Illuminate\Database\Seeder;

class TicketTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Incident',
                'color' => 'danger',
                'description' => 'An unplanned interruption or reduction in the quality of an IT service',
                'order' => 1,
            ],
            [
                'name' => 'Service Request',
                'color' => 'primary',
                'description' => 'A formal request from a user for something to be provided',
                'order' => 2,
            ],
        ];

        foreach ($types as $type) {
            TicketType::updateOrCreate(
                ['name' => $type['name']],
                $type
            );
        }
    }
}