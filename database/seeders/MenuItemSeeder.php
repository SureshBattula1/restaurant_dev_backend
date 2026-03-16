<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MenuItem;
use App\Models\ItemCategory;
use App\Models\Location;

/**
 * Menu Item Seeder - creates basic menu items.
 * Note: image is optional (nullable) and used for menu card display; not set in seeders.
 */
class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        // Get or create categories for menu items
        $mainCourseCategory = ItemCategory::firstOrCreate(
            ['slug' => 'main-course'],
            ['name' => 'Main Course', 'description' => 'Main dishes']
        );

        $beverageCategory = ItemCategory::firstOrCreate(
            ['slug' => 'beverages'],
            ['name' => 'Beverages', 'description' => 'Drinks and beverages']
        );

        // Create menu items (dishes)
        $menuItems = [
            [
                'name' => 'Biryani',
                'sku' => 'MI-BIRYANI-001',
                'barcode' => '9876543210123',
                'category_id' => $mainCourseCategory->id,
                'selling_price' => 250.00,
                'tax_rate' => 5.00,
                'description' => 'Delicious biryani with rice and spices',
                'status' => 'active',
            ],
            [
                'name' => 'Curry',
                'sku' => 'MI-CURRY-001',
                'barcode' => '9876543210124',
                'category_id' => $mainCourseCategory->id,
                'selling_price' => 180.00,
                'tax_rate' => 5.00,
                'description' => 'Spicy curry dish',
                'status' => 'active',
            ],
            [
                'name' => 'Fried Rice',
                'sku' => 'MI-FRIEDRICE-001',
                'category_id' => $mainCourseCategory->id,
                'selling_price' => 150.00,
                'tax_rate' => 5.00,
                'description' => 'Vegetable fried rice',
                'status' => 'active',
            ],
            [
                'name' => 'Soft Drink',
                'sku' => 'MI-DRINK-001',
                'category_id' => $beverageCategory->id,
                'selling_price' => 30.00,
                'tax_rate' => 0.00,
                'description' => 'Cold soft drink',
                'status' => 'active',
            ],
        ];

        // Get all locations
        $locations = Location::all();
        
        foreach ($menuItems as $menuItemData) {
            $menuItem = MenuItem::firstOrCreate(
                ['sku' => $menuItemData['sku']],
                $menuItemData
            );
            
            // Assign menu item to all locations with is_active = true
            if ($locations->isNotEmpty()) {
                $syncData = [];
                foreach ($locations as $location) {
                    $syncData[$location->id] = ['is_active' => true];
                }
                $menuItem->locations()->sync($syncData);
            }
        }
    }
}




