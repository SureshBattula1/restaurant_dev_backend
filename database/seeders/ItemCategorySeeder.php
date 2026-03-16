<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ItemCategory;

class ItemCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Beverages', 'slug' => 'beverages', 'sort_order' => 1],
            ['name' => 'Appetizers', 'slug' => 'appetizers', 'sort_order' => 2],
            ['name' => 'Main Course', 'slug' => 'main-course', 'sort_order' => 3],
            ['name' => 'Desserts', 'slug' => 'desserts', 'sort_order' => 4],
            ['name' => 'Salads', 'slug' => 'salads', 'sort_order' => 5],
            ['name' => 'Soups', 'slug' => 'soups', 'sort_order' => 6],
            ['name' => 'Rice & Biryani', 'slug' => 'rice-biryani', 'sort_order' => 7],
            ['name' => 'Bread', 'slug' => 'bread', 'sort_order' => 8],
        ];

        foreach ($categories as $category) {
            ItemCategory::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}

