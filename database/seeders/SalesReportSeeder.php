<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ReportsCache;
use App\Models\Location;
use Carbon\Carbon;

class SalesReportSeeder extends Seeder
{
    public function run(): void
    {
        $locations = Location::all();
        
        if ($locations->isEmpty()) {
            $this->command->warn('No locations found. Please run LocationSeeder first.');
            return;
        }

        foreach ($locations as $location) {
            // Daily Sales Report - Last 7 days
            for ($i = 0; $i < 7; $i++) {
                $date = Carbon::now()->subDays($i);
                
                ReportsCache::firstOrCreate(
                    [
                        'report_type' => 'sales_daily',
                        'location_id' => $location->id,
                        'date_from' => $date->toDateString(),
                        'date_to' => $date->toDateString(),
                    ],
                    [
                        'data' => [
                            'date' => $date->toDateString(),
                            'location_id' => $location->id,
                            'total_sales' => rand(15, 50),
                            'total_revenue' => round(rand(5000, 25000), 2),
                            'total_tax' => round(rand(500, 2500), 2),
                            'total_discount' => round(rand(100, 1000), 2),
                            'average_order_value' => round(rand(300, 800), 2),
                        ],
                        'generated_at' => now(),
                        'expires_at' => Carbon::now()->addDays(1),
                    ]
                );
            }

            // Item-wise Sales Report - Current Month
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'sales_item_wise',
                    'location_id' => $location->id,
                    'date_from' => $startDate->toDateString(),
                    'date_to' => $endDate->toDateString(),
                ],
                [
                    'data' => [
                        'period' => [
                            'from' => $startDate->toDateString(),
                            'to' => $endDate->toDateString(),
                        ],
                        'location_id' => $location->id,
                        'items' => [
                            [
                                'id' => 1,
                                'name' => 'Chicken Biryani',
                                'sku' => 'MENU-001',
                                'total_quantity' => rand(50, 200),
                                'total_revenue' => round(rand(5000, 20000), 2),
                                'times_sold' => rand(30, 150),
                            ],
                            [
                                'id' => 2,
                                'name' => 'Butter Chicken',
                                'sku' => 'MENU-002',
                                'total_quantity' => rand(40, 180),
                                'total_revenue' => round(rand(4000, 18000), 2),
                                'times_sold' => rand(25, 120),
                            ],
                            [
                                'id' => 3,
                                'name' => 'Paneer Tikka',
                                'sku' => 'MENU-003',
                                'total_quantity' => rand(30, 150),
                                'total_revenue' => round(rand(3000, 15000), 2),
                                'times_sold' => rand(20, 100),
                            ],
                        ],
                    ],
                    'generated_at' => now(),
                    'expires_at' => Carbon::now()->addHours(6),
                ]
            );

            // Category-wise Sales Report - Current Month
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'sales_category_wise',
                    'location_id' => $location->id,
                    'date_from' => $startDate->toDateString(),
                    'date_to' => $endDate->toDateString(),
                ],
                [
                    'data' => [
                        'period' => [
                            'from' => $startDate->toDateString(),
                            'to' => $endDate->toDateString(),
                        ],
                        'location_id' => $location->id,
                        'categories' => [
                            [
                                'id' => 1,
                                'name' => 'Main Course',
                                'total_quantity' => rand(200, 500),
                                'total_revenue' => round(rand(20000, 50000), 2),
                            ],
                            [
                                'id' => 2,
                                'name' => 'Appetizers',
                                'total_quantity' => rand(150, 400),
                                'total_revenue' => round(rand(15000, 40000), 2),
                            ],
                            [
                                'id' => 3,
                                'name' => 'Desserts',
                                'total_quantity' => rand(100, 300),
                                'total_revenue' => round(rand(10000, 30000), 2),
                            ],
                            [
                                'id' => 4,
                                'name' => 'Beverages',
                                'total_quantity' => rand(300, 600),
                                'total_revenue' => round(rand(12000, 35000), 2),
                            ],
                        ],
                    ],
                    'generated_at' => now(),
                    'expires_at' => Carbon::now()->addHours(6),
                ]
            );
        }
    }
}




