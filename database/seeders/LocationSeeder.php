<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Location;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        Location::firstOrCreate(
            ['code' => 'MAIN-001'],
            [
                'name' => 'Main Branch',
                'code' => 'MAIN-001',
                'address' => '123 Main Street, City, State',
                'phone' => '+1234567890',
                'email' => 'main@restaurant.com',
                'status' => 'active',
                'settings' => [
                    'currency' => 'INR',
                    'timezone' => 'Asia/Kolkata',
                ],
            ]
        );
    }
}

