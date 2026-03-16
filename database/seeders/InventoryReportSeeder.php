<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ReportsCache;
use App\Models\Location;
use Carbon\Carbon;

class InventoryReportSeeder extends Seeder
{
    public function run(): void
    {
        $locations = Location::all();
        
        if ($locations->isEmpty()) {
            $this->command->warn('No locations found. Please run LocationSeeder first.');
            return;
        }

        foreach ($locations as $location) {
            // Inventory Valuation Report
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'inventory_valuation',
                    'location_id' => $location->id,
                    'date_from' => null,
                    'date_to' => null,
                ],
                [
                    'data' => [
                        'location_id' => $location->id,
                        'total_items' => rand(50, 150),
                        'total_value' => round(rand(50000, 200000), 2),
                        'items' => [
                            [
                                'item_id' => 1,
                                'item_name' => 'Chicken',
                                'sku' => 'ING-001',
                                'location_id' => $location->id,
                                'quantity' => rand(50, 200),
                                'unit_cost' => round(rand(200, 500), 2),
                                'total_value' => round(rand(10000, 100000), 2),
                            ],
                            [
                                'item_id' => 2,
                                'item_name' => 'Rice',
                                'sku' => 'ING-002',
                                'location_id' => $location->id,
                                'quantity' => rand(100, 500),
                                'unit_cost' => round(rand(50, 150), 2),
                                'total_value' => round(rand(5000, 75000), 2),
                            ],
                            [
                                'item_id' => 3,
                                'item_name' => 'Spices',
                                'sku' => 'ING-003',
                                'location_id' => $location->id,
                                'quantity' => rand(20, 100),
                                'unit_cost' => round(rand(100, 300), 2),
                                'total_value' => round(rand(2000, 30000), 2),
                            ],
                            [
                                'item_id' => 4,
                                'item_name' => 'Vegetables',
                                'sku' => 'ING-004',
                                'location_id' => $location->id,
                                'quantity' => rand(30, 150),
                                'unit_cost' => round(rand(30, 100), 2),
                                'total_value' => round(rand(900, 15000), 2),
                            ],
                        ],
                    ],
                    'generated_at' => now(),
                    'expires_at' => Carbon::now()->addHours(12),
                ]
            );

            // Low Stock Report
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'inventory_low_stock',
                    'location_id' => $location->id,
                    'date_from' => null,
                    'date_to' => null,
                ],
                [
                    'data' => [
                        'location_id' => $location->id,
                        'items' => [
                            [
                                'id' => 5,
                                'name' => 'Cooking Oil',
                                'sku' => 'ING-005',
                                'low_stock_threshold' => 20,
                                'quantities' => [
                                    [
                                        'location_id' => $location->id,
                                        'quantity' => rand(5, 18),
                                    ],
                                ],
                            ],
                            [
                                'id' => 6,
                                'name' => 'Flour',
                                'sku' => 'ING-006',
                                'low_stock_threshold' => 30,
                                'quantities' => [
                                    [
                                        'location_id' => $location->id,
                                        'quantity' => rand(10, 25),
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'generated_at' => now(),
                    'expires_at' => Carbon::now()->addHours(6),
                ]
            );

            // Stock Movement Report - Current Month
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'inventory_stock_movement',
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
                        'transactions' => [
                            [
                                'id' => 1,
                                'item_id' => 1,
                                'item' => ['name' => 'Chicken', 'sku' => 'ING-001'],
                                'type' => 'stock_in',
                                'quantity' => rand(50, 200),
                                'reference_type' => 'purchase_order',
                                'reference_id' => rand(1, 10),
                                'created_at' => Carbon::now()->subDays(rand(1, 30))->toDateTimeString(),
                            ],
                            [
                                'id' => 2,
                                'item_id' => 2,
                                'item' => ['name' => 'Rice', 'sku' => 'ING-002'],
                                'type' => 'stock_out',
                                'quantity' => rand(10, 50),
                                'reference_type' => 'sale',
                                'reference_id' => rand(1, 20),
                                'created_at' => Carbon::now()->subDays(rand(1, 30))->toDateTimeString(),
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




