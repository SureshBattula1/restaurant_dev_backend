<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Get all existing menu items and locations
        $menuItems = DB::table('menu_items')->pluck('id');
        $locations = DB::table('locations')->pluck('id');

        // Assign each menu item to all locations with is_active = true
        $assignments = [];
        foreach ($menuItems as $menuItemId) {
            foreach ($locations as $locationId) {
                $assignments[] = [
                    'menu_item_id' => $menuItemId,
                    'location_id' => $locationId,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insert in chunks to avoid memory issues
        if (!empty($assignments)) {
            foreach (array_chunk($assignments, 500) as $chunk) {
                DB::table('menu_item_locations')->insert($chunk);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove all assignments
        DB::table('menu_item_locations')->truncate();
    }
};
