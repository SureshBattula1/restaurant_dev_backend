<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LocationSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            ItemCategorySeeder::class,
            RestaurantDataSeeder::class, // 100+ food items and 100+ raw materials
            UserSeeder::class,
            SalesReportSeeder::class,
            InventoryReportSeeder::class,
            AccountingReportSeeder::class,
        ]);
    }
}
