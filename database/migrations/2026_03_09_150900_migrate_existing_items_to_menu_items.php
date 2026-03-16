<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // This migration converts existing Items with type='product' to MenuItems
        // and keeps Items with type='ingredient' as Items (raw materials)
        
        // Only run if items table still has type column (before it's removed)
        if (Schema::hasColumn('items', 'type')) {
            // Get all product items
            $productItems = DB::table('items')
                ->where('type', 'product')
                ->get();

            foreach ($productItems as $item) {
                // Create menu item
                $menuItemId = DB::table('menu_items')->insertGetId([
                    'name' => $item->name,
                    'sku' => $item->sku . '-MI', // Add suffix to make unique
                    'barcode' => $item->barcode,
                    'category_id' => $item->category_id,
                    'selling_price' => $item->selling_price ?? 0,
                    'tax_rate' => $item->tax_rate ?? 0,
                    'description' => $item->description,
                    'status' => $item->status,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ]);

                // NOTE: recipes feature disabled – no recipe remapping

                // Update sales_items to point to menu_item_id
                DB::table('sales_items')
                    ->where('item_id', $item->id)
                    ->update(['menu_item_id' => $menuItemId]);

                // Update kitchen_order_items to point to menu_item_id
                DB::table('kitchen_order_items')
                    ->where('item_id', $item->id)
                    ->update(['menu_item_id' => $menuItemId]);
            }

            // Keep ingredient items as-is (they remain as Items for raw materials)
            // No action needed for type='ingredient' items
        }
    }

    public function down(): void
    {
        // Reverse migration - convert MenuItems back to Items
        // This is complex and may not be fully reversible
        // For safety, we'll just log a warning
        \Log::warning('Reversing menu_items migration is not fully supported. Manual intervention may be required.');
    }
};
