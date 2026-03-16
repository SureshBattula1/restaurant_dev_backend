<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Item;
use App\Models\ItemCategory;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        // Get or create categories for raw materials
        $ingredientCategory = ItemCategory::firstOrCreate(
            ['slug' => 'raw-materials'],
            ['name' => 'Raw Materials', 'description' => 'Ingredients and raw materials']
        );

        // Create raw materials/ingredients (Items)
        $rawMaterials = [
            [
                'name' => 'Rice',
                'sku' => 'RM-RICE-001',
                'barcode' => '1234567890123',
                'category_id' => $ingredientCategory->id,
                'unit' => 'kg',
                'cost_price' => 50.00,
                'track_quantity' => true,
                'low_stock_threshold' => 10,
                'expiry_tracking' => false,
                'status' => 'active',
            ],
            [
                'name' => 'Tomato',
                'sku' => 'RM-TOMATO-001',
                'barcode' => '1234567890124',
                'category_id' => $ingredientCategory->id,
                'unit' => 'kg',
                'cost_price' => 40.00,
                'track_quantity' => true,
                'low_stock_threshold' => 5,
                'expiry_tracking' => true,
                'status' => 'active',
            ],
            [
                'name' => 'Onions',
                'sku' => 'RM-ONIONS-001',
                'barcode' => '1234567890125',
                'category_id' => $ingredientCategory->id,
                'unit' => 'kg',
                'cost_price' => 30.00,
                'track_quantity' => true,
                'low_stock_threshold' => 3,
                'expiry_tracking' => true,
                'status' => 'active',
            ],
            [
                'name' => 'Chilli',
                'sku' => 'RM-CHILLI-001',
                'barcode' => '1234567890126',
                'category_id' => $ingredientCategory->id,
                'unit' => 'kg',
                'cost_price' => 100.00,
                'track_quantity' => true,
                'low_stock_threshold' => 0.5,
                'expiry_tracking' => true,
                'status' => 'active',
            ],
            [
                'name' => 'Salt',
                'sku' => 'RM-SALT-001',
                'category_id' => $ingredientCategory->id,
                'unit' => 'kg',
                'cost_price' => 20.00,
                'track_quantity' => true,
                'low_stock_threshold' => 2,
                'expiry_tracking' => false,
                'status' => 'active',
            ],
            [
                'name' => 'Oil',
                'sku' => 'RM-OIL-001',
                'category_id' => $ingredientCategory->id,
                'unit' => 'liter',
                'cost_price' => 120.00,
                'track_quantity' => true,
                'low_stock_threshold' => 5,
                'expiry_tracking' => false,
                'status' => 'active',
            ],
        ];

        foreach ($rawMaterials as $material) {
            Item::firstOrCreate(
                ['sku' => $material['sku']],
                $material
            );
        }
    }
}




