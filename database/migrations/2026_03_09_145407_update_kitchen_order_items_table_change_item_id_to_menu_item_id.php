<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kitchen_order_items', function (Blueprint $table) {
            // Drop the foreign key constraint
            $table->dropForeign(['item_id']);
            
            // Drop the item_id column
            $table->dropColumn('item_id');
            
            // Add menu_item_id column
            $table->foreignId('menu_item_id')->after('sale_item_id')->constrained('menu_items')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('kitchen_order_items', function (Blueprint $table) {
            // Drop the foreign key constraint
            $table->dropForeign(['menu_item_id']);
            
            // Drop the menu_item_id column
            $table->dropColumn('menu_item_id');
            
            // Restore item_id column
            $table->foreignId('item_id')->after('sale_item_id')->constrained('items')->onDelete('cascade');
        });
    }
};
